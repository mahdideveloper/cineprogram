<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\Plan;
use App\Models\Tenant;
use App\Services\Billing\BillingService;
use App\Services\Billing\FeatureGate;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class BillingController extends Controller
{
    private function owner(Request $request, TenantContext $ctx): Tenant
    {
        $tenant = $ctx->get();
        abort_unless(in_array($request->user()->tenantRole($tenant), ['owner', 'admin'], true) || $request->user()->is_super_admin, 403, 'فقط مالک فضای کاری.');

        return $tenant;
    }

    public function index(Request $request, TenantContext $ctx, FeatureGate $features): Response
    {
        $tenant = $this->owner($request, $ctx);
        $sub = $features->subscription($tenant);

        return Inertia::render('Billing/Index', [
            'subscription' => $sub ? $sub->only('id', 'cycle', 'status', 'starts_at', 'ends_at', 'grace_ends_at') + ['plan' => $sub->plan?->only('id', 'key', 'title', 'limits', 'modules')] : null,
            'usage' => $features->usage($tenant),
            'plans' => Plan::where('is_public', true)->orderBy('sort')->get(),
            'invoices' => Invoice::with('payments')->latest()->limit(30)->get()->map(fn ($i) => $i->only('id', 'number', 'kind', 'cycle', 'subtotal', 'discount', 'credit', 'total', 'status', 'paid_at', 'created_at') + ['ref' => $i->payments->firstWhere('status', 'paid')?->ref_number]),
            'contract' => ['starts' => $tenant->contract_starts_at?->toDateString(), 'ends' => $tenant->contract_ends_at?->toDateString()],
        ]);
    }

    public function quote(Request $request, TenantContext $ctx, BillingService $billing)
    {
        $tenant = $this->owner($request, $ctx);
        $data = $request->validate(['plan_id' => ['required', 'exists:plans,id'], 'cycle' => ['required', 'in:monthly,yearly'], 'coupon' => ['nullable', 'string']]);
        $q = $billing->quote($tenant, Plan::findOrFail($data['plan_id']), $data['cycle'], $data['coupon'] ?? null);
        unset($q['coupon']);

        return response()->json($q);
    }

    public function checkout(Request $request, TenantContext $ctx, BillingService $billing)
    {
        $tenant = $this->owner($request, $ctx);
        $data = $request->validate(['plan_id' => ['required', 'exists:plans,id'], 'cycle' => ['required', 'in:monthly,yearly'], 'coupon' => ['nullable', 'string']]);
        $result = $billing->checkout($tenant, Plan::findOrFail($data['plan_id']), $data['cycle'], $data['coupon'] ?? null, route('billing.callback'), $request->user()->phone);

        return $result['redirect'] ? Inertia::location($result['redirect']) : redirect()->route('billing.index')->with('success', 'اشتراک فعال شد.');
    }

    public function callback(Request $request, BillingService $billing): RedirectResponse
    {
        $payment = $request->filled('trackId') ? $billing->verify((string) $request->query('trackId')) : null;
        if ($payment && $payment->status === 'paid') {
            return redirect()->route('billing.index')->with('success', 'پرداخت موفق بود. کد پیگیری: '.$payment->ref_number);
        }

        return redirect()->route('billing.index')->with('error', 'پرداخت انجام نشد یا لغو شد.');
    }
}
