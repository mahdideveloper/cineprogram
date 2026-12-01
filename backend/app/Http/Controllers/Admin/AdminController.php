<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Web\BackupController;
use App\Models\Coupon;
use App\Models\Export;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\Project;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Backup\RestoreService;
use App\Services\Billing\BillingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Super admin panel: workspaces, plans and prices, coupons, payments, backups and restore. */
class AdminController extends Controller
{
    public function dashboard(): Response
    {
        $paid = Invoice::withoutGlobalScopes()->where('status', 'paid');

        return Inertia::render('Admin/Dashboard', [
            'stats' => [
                'tenants' => Tenant::count(),
                'active' => Subscription::withoutGlobalScopes()->whereIn('status', ['active', 'trial'])->distinct('tenant_id')->count('tenant_id'),
                'users' => User::count(),
                'projects' => Project::withoutGlobalScopes()->count(),
                'revenue_month' => (int) (clone $paid)->where('paid_at', '>=', now()->startOfMonth())->sum('total'),
                'revenue_total' => (int) $paid->sum('total'),
            ],
            'recentPayments' => Payment::withoutGlobalScopes()->with(['invoice' => fn ($q) => $q->withoutGlobalScopes()])->latest()->limit(10)->get()
                ->map(fn ($p) => $p->only('id', 'gateway', 'amount', 'status', 'ref_number', 'created_at') + ['tenant' => Tenant::find($p->tenant_id)?->name, 'invoice' => $p->invoice?->number]),
            'endingContracts' => Tenant::whereNotNull('contract_ends_at')->whereDate('contract_ends_at', '<=', now()->addDays(30))->orderBy('contract_ends_at')->get(['id', 'name', 'contract_ends_at', 'status']),
        ]);
    }

    public function tenants(): Response
    {
        return Inertia::render('Admin/Tenants', [
            'tenants' => Tenant::with('owner:id,name')->withCount(['projects' => fn ($q) => $q->withoutGlobalScopes(), 'users'])->latest()->get()->map(fn ($t) => $t->only('id', 'name', 'slug', 'status', 'custom_domain', 'projects_count', 'users_count', 'created_at') + [
                'owner' => $t->owner?->name, 'contract_starts_at' => $t->contract_starts_at?->toDateString(), 'contract_ends_at' => $t->contract_ends_at?->toDateString(),
                'subscription' => Subscription::withoutGlobalScopes()->with('plan:id,title')->where('tenant_id', $t->id)->latest('id')->first()?->only('status', 'ends_at', 'plan', 'cycle'),
            ]),
            'plans' => Plan::orderBy('sort')->get(['id', 'title']),
        ]);
    }

    public function updateTenant(Request $request, Tenant $tenant, BillingService $billing): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['sometimes', 'in:active,read_only,archived'],
            'contract_starts_at' => ['nullable', 'date'], 'contract_ends_at' => ['nullable', 'date'],
            'custom_domain' => ['nullable', 'string', 'max:120'],
            'grant_plan_id' => ['nullable', 'exists:plans,id'], 'grant_cycle' => ['nullable', 'in:monthly,yearly'],
        ]);
        $tenant->update(collect($data)->except('grant_plan_id', 'grant_cycle')->all());
        if (! empty($data['grant_plan_id'])) {
            // Manual activation (contract signed offline / bank transfer).
            $invoice = Invoice::withoutGlobalScopes()->create(['tenant_id' => $tenant->id, 'plan_id' => $data['grant_plan_id'], 'number' => 'CP-M-'.now()->format('ymdHis'), 'cycle' => $data['grant_cycle'] ?? 'yearly', 'kind' => 'new', 'subtotal' => 0, 'total' => 0]);
            $billing->markPaid($invoice, null);
        }

        return back()->with('success', 'فضای کاری به‌روز شد.');
    }

    public function plans(): Response
    {
        return Inertia::render('Admin/Plans', ['plans' => Plan::orderBy('sort')->get(), 'coupons' => Coupon::latest()->get(),
            'moduleKeys' => ['gantt', 'kanban', 'stripboard', 'call_sheet', 'call_time', 'budget', 'mobile', 'custom_domain', 'unit_modules', 'backups']]);
    }

    public function savePlan(Request $request, ?Plan $plan = null): RedirectResponse
    {
        $data = $request->validate([
            'key' => ['required', 'alpha_dash', 'unique:plans,key,'.($plan?->id ?? 'NULL')], 'title' => ['required', 'string', 'max:60'], 'tagline' => ['nullable', 'string', 'max:160'],
            'price_monthly' => ['required', 'integer', 'min:0'], 'price_yearly' => ['required', 'integer', 'min:0'], 'trial_days' => ['required', 'integer', 'min:0', 'max:90'],
            'limits' => ['array'], 'limits.*' => ['nullable', 'integer', 'min:0'], 'modules' => ['array'], 'features' => ['array'], 'features.*' => ['string', 'max:120'],
            'is_public' => ['boolean'], 'is_highlighted' => ['boolean'], 'sort' => ['integer'],
        ]);
        $plan ? $plan->update($data) : Plan::create($data);

        return back()->with('success', 'پلن ذخیره شد.');
    }

    public function saveCoupon(Request $request): RedirectResponse
    {
        $data = $request->validate(['code' => ['required', 'alpha_dash', 'unique:coupons,code'], 'percent' => ['nullable', 'integer', 'min:1', 'max:100'], 'amount' => ['nullable', 'integer', 'min:1'], 'max_uses' => ['nullable', 'integer', 'min:1'], 'expires_on' => ['nullable', 'date']]);
        Coupon::create($data + ['is_active' => true]);

        return back()->with('success', 'کد تخفیف ساخته شد.');
    }

    public function toggleCoupon(Coupon $coupon): RedirectResponse
    {
        $coupon->update(['is_active' => ! $coupon->is_active]);

        return back();
    }

    public function backups(): Response
    {
        return Inertia::render('Admin/Backups', [
            'exports' => Export::with('tenant:id,name')->latest()->limit(100)->get()->map(fn ($e) => $e->only('id', 'kind', 'status', 'size', 'created_at', 'expires_at', 'error') + ['tenant' => $e->tenant?->name, 'url' => $e->status === 'ready' ? route('exports.download', $e->download_token) : null]),
            'tenants' => Tenant::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function runBackup(Request $request): RedirectResponse
    {
        $data = $request->validate(['tenant_id' => ['nullable', 'exists:tenants,id']]);
        $export = Export::create(['tenant_id' => $data['tenant_id'] ?? null, 'requested_by' => $request->user()->id, 'kind' => empty($data['tenant_id']) ? 'system_backup' : 'tenant']);
        BackupController::dispatchExport($export);

        return back()->with('success', 'پشتیبان‌گیری شروع شد.');
    }

    public function restore(Request $request, RestoreService $restore): RedirectResponse
    {
        $request->validate(['file' => ['required', 'file', 'mimes:zip', 'max:2097152']]);
        $counts = $restore->restore($request->file('file')->getRealPath(), config('cineprogram.media_disk'));

        return back()->with('success', 'بازیابی انجام شد: '.array_sum($counts).' ردیف.');
    }
}
