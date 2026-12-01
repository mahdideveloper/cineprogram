<?php

namespace App\Services\Billing;

use App\Models\Coupon;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Services\Payments\PaymentGateway;
use App\Support\Tenancy\TenantContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Invoices, proration, coupons and Zibal payments. Amounts in toman; the gateway takes rial (×10). */
class BillingService
{
    public const GRACE_DAYS = 7;

    public function __construct(private PaymentGateway $gateway, private FeatureGate $features) {}

    public function quote(Tenant $tenant, Plan $plan, string $cycle, ?string $couponCode = null): array
    {
        $subtotal = $plan->price($cycle);
        $current = $this->features->subscription($tenant);
        $credit = 0;
        $kind = 'new';
        if ($current && $current->status === 'active' && $current->ends_at->isFuture()) {
            $kind = $current->plan_id === $plan->id ? 'renew' : ($plan->price('monthly') >= $current->plan->price('monthly') ? 'upgrade' : 'downgrade');
            if (in_array($kind, ['upgrade', 'downgrade'], true)) {
                // Unused days of the current paid period are credited.
                $periodDays = max(1, $current->starts_at->diffInDays($current->ends_at));
                $left = max(0, now()->diffInDays($current->ends_at, false));
                $credit = (int) floor($current->plan->price($current->cycle) * $left / $periodDays);
            }
        }

        $coupon = null;
        $discount = 0;
        if ($couponCode) {
            $coupon = Coupon::where('code', $couponCode)->first();
            if (! $coupon || ! $coupon->isUsable()) {
                throw ValidationException::withMessages(['coupon' => 'کد تخفیف معتبر نیست.']);
            }
            $discount = $coupon->discountFor($subtotal);
        }
        $total = max(0, $subtotal - $discount - $credit);

        return compact('subtotal', 'discount', 'credit', 'total', 'kind', 'coupon');
    }

    /** Creates the invoice and returns where to send the user (the gateway, or straight back when free). */
    public function checkout(Tenant $tenant, Plan $plan, string $cycle, ?string $couponCode, string $callbackUrl, ?string $mobile): array
    {
        $q = $this->quote($tenant, $plan, $cycle, $couponCode);

        return app(TenantContext::class)->run($tenant, function () use ($tenant, $plan, $cycle, $q, $callbackUrl, $mobile) {
            $invoice = Invoice::create([
                'tenant_id' => $tenant->id, 'plan_id' => $plan->id, 'coupon_id' => $q['coupon']?->id,
                'number' => 'CP-'.now()->format('ymd').'-'.str_pad((string) (Invoice::withoutGlobalScopes()->count() + 1), 5, '0', STR_PAD_LEFT),
                'cycle' => $cycle, 'kind' => $q['kind'], 'subtotal' => $q['subtotal'], 'discount' => $q['discount'], 'credit' => $q['credit'], 'total' => $q['total'],
            ]);

            if ($invoice->total === 0) {
                $this->markPaid($invoice, null);

                return ['invoice' => $invoice, 'redirect' => null];
            }

            $start = $this->gateway->request($invoice->total * 10, $callbackUrl, $invoice->number, 'اشتراک '.$plan->title.' سینه‌پروگرام', $mobile);
            Payment::create(['tenant_id' => $tenant->id, 'invoice_id' => $invoice->id, 'gateway' => $this->gateway->name(), 'amount' => $invoice->total * 10, 'track_id' => $start['track_id']]);

            return ['invoice' => $invoice, 'redirect' => $start['redirect']];
        });
    }

    public function verify(string $trackId): ?Payment
    {
        $payment = Payment::withoutGlobalScopes()->where('track_id', $trackId)->with(['invoice' => fn ($q) => $q->withoutGlobalScopes()])->first();
        if (! $payment || $payment->status === 'paid') {
            return $payment;
        }
        $result = $this->gateway->verify($trackId);
        if (! $result['paid']) {
            $payment->update(['status' => 'failed', 'payload' => $result['raw']]);

            return $payment;
        }
        DB::transaction(function () use ($payment, $result) {
            $payment->update(['status' => 'paid', 'ref_number' => $result['ref_number'], 'card_number' => $result['card_number'], 'payload' => $result['raw']]);
            $this->markPaid($payment->invoice, $payment);
        });

        return $payment->fresh();
    }

    public function markPaid(Invoice $invoice, ?Payment $payment): Subscription
    {
        $invoice->update(['status' => 'paid', 'paid_at' => now()]);
        if ($invoice->coupon_id) {
            Coupon::whereKey($invoice->coupon_id)->increment('used');
        }
        $tenant = Tenant::find($invoice->tenant_id);
        $current = $this->features->subscription($tenant);
        $months = $invoice->cycle === 'yearly' ? 12 : 1;
        $start = $invoice->kind === 'renew' && $current && $current->ends_at->isFuture() ? $current->ends_at : now();

        $sub = app(TenantContext::class)->run($tenant, fn () => Subscription::create([
            'tenant_id' => $tenant->id, 'plan_id' => $invoice->plan_id, 'cycle' => $invoice->cycle, 'status' => 'active',
            'starts_at' => $start, 'ends_at' => $start->copy()->addMonthsNoOverflow($months),
        ]));
        if ($current && $current->id !== $sub->id && $invoice->kind !== 'renew') {
            $current->update(['status' => 'cancelled']);
        }
        if (in_array($tenant->status, ['read_only', 'expired'], true) && ! $tenant->contractEnded()) {
            $tenant->update(['status' => 'active']);
        }

        return $sub;
    }

    /** Daily: active → grace (read/write for GRACE_DAYS) → expired (workspace becomes read-only). */
    public function sweep(): array
    {
        $graced = 0;
        $expired = 0;
        Subscription::withoutGlobalScopes()->whereIn('status', ['active', 'trial'])->where('ends_at', '<', now())->each(function ($s) use (&$graced) {
            $s->update(['status' => 'grace', 'grace_ends_at' => now()->addDays(self::GRACE_DAYS)]);
            $graced++;
        });
        Subscription::withoutGlobalScopes()->where('status', 'grace')->where('grace_ends_at', '<', now())->each(function ($s) use (&$expired) {
            $s->update(['status' => 'expired']);
            $latest = Subscription::withoutGlobalScopes()->where('tenant_id', $s->tenant_id)->latest('id')->first();
            if ($latest->id === $s->id) {
                Tenant::whereKey($s->tenant_id)->update(['status' => 'read_only']);
            }
            $expired++;
        });

        return compact('graced', 'expired');
    }
}
