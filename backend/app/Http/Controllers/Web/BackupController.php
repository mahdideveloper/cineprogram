<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Jobs\RunExport;
use App\Models\Export;
use App\Models\Project;
use App\Services\Billing\FeatureGate;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Customer self-backups: full workspace or a single project, as a ZIP. */
class BackupController extends Controller
{
    public function index(Request $request, TenantContext $ctx): Response
    {
        $tenant = $ctx->get();
        $admin = in_array($request->user()->tenantRole($tenant), ['owner', 'admin'], true);
        $producerOf = Project::where('producer_id', $request->user()->id)->pluck('id');
        abort_unless($admin || $producerOf->isNotEmpty() || $request->user()->is_super_admin, 403);

        return Inertia::render('Backups/Index', [
            'projects' => Project::when(! $admin, fn ($q) => $q->whereIn('id', $producerOf))->get(['id', 'title']),
            'exports' => Export::where('tenant_id', $tenant->id)->when(! $admin, fn ($q) => $q->where('requested_by', $request->user()->id))->latest()->limit(40)->get()
                ->map(fn ($e) => $e->only('id', 'kind', 'status', 'size', 'created_at', 'expires_at', 'error') + ['project' => $e->project_id ? Project::find($e->project_id)?->title : null, 'url' => $e->status === 'ready' && $e->expires_at?->isFuture() ? route('exports.download', $e->download_token) : null]),
            'canWorkspace' => $admin,
            'contract' => ['ends' => $tenant->contract_ends_at?->toDateString()],
        ]);
    }

    public function store(Request $request, TenantContext $ctx, FeatureGate $features): RedirectResponse
    {
        $tenant = $ctx->get();
        $data = $request->validate(['project_id' => ['nullable', 'integer']]);
        $admin = in_array($request->user()->tenantRole($tenant), ['owner', 'admin'], true) || $request->user()->is_super_admin;
        if (! empty($data['project_id'])) {
            $project = Project::findOrFail($data['project_id']);
            abort_unless($admin || $project->producer_id === $request->user()->id, 403);
        } else {
            abort_unless($admin, 403);
        }
        $limit = $features->limit($tenant, 'backups_per_month');
        $used = Export::where('tenant_id', $tenant->id)->where('created_at', '>=', now()->startOfMonth())->whereIn('kind', ['tenant', 'project'])->count();
        abort_if($limit !== null && $used >= $limit, 422, "سقف پشتیبان‌گیری ماهانه‌ی پلن ({$limit}) پر شده است.");

        $export = Export::create(['tenant_id' => $tenant->id, 'project_id' => $data['project_id'] ?? null, 'requested_by' => $request->user()->id, 'kind' => empty($data['project_id']) ? 'tenant' : 'project']);
        self::dispatchExport($export);

        return back()->with('success', 'تهیه‌ی پشتیبان شروع شد. وقتی آماده شد اعلان می‌گیرید.');
    }

    /** Local XAMPP runs exports right after the response; servers use the queue worker. */
    public static function dispatchExport(Export $export): void
    {
        config('queue.default') === 'sync' || app()->isLocal() ? RunExport::dispatchAfterResponse($export->id) : RunExport::dispatch($export->id);
    }

    public function download(Request $request, string $token): StreamedResponse
    {
        $export = Export::where('download_token', $token)->where('status', 'ready')->firstOrFail();
        abort_if($export->expires_at?->isPast(), 410, 'مهلت دریافت این فایل تمام شده است.');
        $user = $request->user();
        abort_unless($user->is_super_admin || $export->requested_by === $user->id || in_array($user->tenantRole($export->tenant), ['owner', 'admin'], true), 403);

        return Storage::disk($export->disk)->download($export->path, basename($export->path));
    }
}
