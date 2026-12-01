<?php

namespace App\Http\Controllers\Web\Project;

use App\Models\Approval;
use App\Models\CallTime;
use App\Models\Project;
use App\Models\Report;
use App\Models\Ticket;
use App\Services\Billing\FeatureGate;
use App\Services\Projects\ProjectTemplateService;
use App\Support\ProjectAccess;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class ProjectController extends ProjectScopedController
{
    public function create(): Response
    {
        return Inertia::render('Projects/Create', ['units' => collect(config('film_units'))->map(fn ($u) => ['key' => $u['key'], 'title' => $u['title'], 'color' => $u['color'], 'stages' => $u['stages']])]);
    }

    public function store(Request $request, ProjectTemplateService $templates, TenantContext $context, FeatureGate $features): RedirectResponse
    {
        $tenant = $context->get();
        abort_unless(in_array($request->user()->tenantRole($tenant), ['owner', 'admin'], true) || $request->user()->is_super_admin, 403);
        $this->writable();
        $features->assertCanCreateProject($tenant);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'type' => ['required', 'in:feature,short,series,documentary,commercial'],
            'logline' => ['nullable', 'string', 'max:1000'],
            'starts_on' => ['nullable', 'date'],
            'ends_on' => ['nullable', 'date', 'after_or_equal:starts_on'],
            'units' => ['nullable', 'array'],
        ]);

        $project = $templates->create($tenant, $request->user(), $data);
        if (! empty($data['units'])) {
            $project->units()->whereNotIn('key', array_merge($data['units'], ['producing']))->update(['is_active' => false]);
        }

        return redirect()->route('projects.show', $project)->with('success', 'پروژه ساخته شد. واحدهای استاندارد فیلم آماده‌اند.');
    }

    public function show(Request $request, Project $project): Response
    {
        $this->view($project);
        $user = $request->user();
        $gate = $this->gate();
        $unitIds = $user->is_super_admin ? $project->units()->pluck('id')->all() : $gate->visibleUnitIds($user, $project);
        $myIds = $gate->memberships($user, $project)->pluck('id');
        $manager = $gate->canManage($user, $project);

        $units = $project->units()->where('is_active', true)->whereIn('id', $unitIds)
            ->withCount([
                'members',
                'tickets as open_tickets' => fn ($q) => $q->whereIn('status', ['open', 'in_progress']),
                'reports as week_reports' => fn ($q) => $q->where('created_at', '>=', now()->subWeek()),
            ])->get()
            ->map(fn ($u) => $u->only('id', 'key', 'title', 'color', 'icon', 'stages', 'creative', 'members_count', 'open_tickets', 'week_reports') + [
                'head' => $u->head()?->load('user')->card(),
                'progress' => (int) round(Report::where('unit_id', $u->id)->latest()->value('progress') ?? 0),
            ]);

        return $this->render($project, 'Projects/Show', [
            'overview' => [
                'logline' => $project->logline,
                'starts_on' => $project->starts_on?->toDateString(),
                'ends_on' => $project->ends_on?->toDateString(),
                'phases' => $project->phases()->get(['id', 'key', 'title', 'starts_on', 'ends_on']),
                'producer' => $project->producer?->only('id', 'name', 'avatar_url'),
            ],
            'stats' => [
                'members' => $project->members()->distinct('user_id')->count('user_id'),
                'open_tickets' => Ticket::where('project_id', $project->id)->whereIn('unit_id', $unitIds)->whereIn('status', ['open', 'in_progress'])->count(),
                'pending_approvals' => $manager ? Approval::where('project_id', $project->id)->where('status', 'pending')->count()
                    : Approval::where('project_id', $project->id)->where('status', 'pending')->whereHas('steps', fn ($s) => $s->where('status', 'pending')->whereIn('approver_id', $myIds))->count(),
                'shoot_days' => $project->shootDays()->count(),
                'shot_days' => $project->shootDays()->where('status', 'wrapped')->count(),
                'today_calls' => CallTime::whereHas('shootDay', fn ($q) => $q->where('project_id', $project->id)->whereDate('date', today()))->count(),
                'today_arrived' => CallTime::whereHas('shootDay', fn ($q) => $q->where('project_id', $project->id)->whereDate('date', today()))->whereNotNull('arrived_at')->count(),
                'budget' => $gate->canSeeFinance($user, $project) ? [
                    'planned' => (int) $project->budgetLines()->sum('planned'),
                    'spent' => (int) $project->expenses()->whereIn('status', ['approved', 'paid'])->sum('amount'),
                ] : null,
            ],
            'units' => $units,
            'upcoming' => $project->shootDays()->where('date', '>=', today())->with('location:id,title')->withCount('strips')->limit(5)->get(['id', 'date', 'day_number', 'location_id', 'general_call', 'status']),
            'feed' => Report::with(['author.user', 'unit:id,title,color'])->where('project_id', $project->id)->whereIn('unit_id', $unitIds)->latest()->limit(8)->get()
                ->map(fn ($r) => ['id' => $r->id, 'title' => $r->title, 'kind' => $r->kind, 'urgent' => $r->urgent, 'status' => $r->status, 'progress' => $r->progress, 'created_at' => $r->created_at, 'unit' => $r->unit, 'author' => $r->author?->card()]),
            'myApprovals' => Approval::with('requester.user', 'requestType:id,title')->where('project_id', $project->id)->where('status', 'pending')
                ->whereHas('steps', fn ($s) => $s->where('status', 'pending')->whereIn('approver_id', $myIds))->latest()->limit(6)->get()
                ->map(fn ($a) => ['id' => $a->id, 'title' => $a->title, 'urgent' => $a->urgent, 'type' => $a->requestType?->title, 'requester' => $a->requester?->card(), 'created_at' => $a->created_at]),
        ]);
    }

    public function settings(Request $request, Project $project): Response
    {
        $this->manage($project);

        return $this->render($project, 'Projects/Settings', [
            'details' => $project->only('title', 'type', 'logline', 'stage') + ['starts_on' => $project->starts_on?->toDateString(), 'ends_on' => $project->ends_on?->toDateString(), 'settings' => array_replace(config('cineprogram.project_defaults'), $project->settings ?? [])],
            'requestTypes' => $project->requestTypes()->get(['id', 'key', 'title', 'review_role', 'final_approver']),
            'allUnits' => $project->units()->get(['id', 'key', 'title', 'color', 'is_active', 'modules', 'stages']),
            'roles' => collect(ProjectAccess::LABELS)->map(fn ($l, $k) => ['key' => $k, 'label' => $l])->values(),
            'modules' => collect(config('unit_modules.modules'))->map(fn ($m, $k) => ['key' => $k, 'title' => $m['title']])->values(),
        ]);
    }

    public function update(Request $request, Project $project): RedirectResponse
    {
        $this->manage($project);
        $this->writable();
        $data = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'type' => ['required', 'in:feature,short,series,documentary,commercial'],
            'logline' => ['nullable', 'string', 'max:1000'],
            'stage' => ['required', 'in:pre,production,post,release,done'],
            'starts_on' => ['nullable', 'date'],
            'ends_on' => ['nullable', 'date'],
            'cover' => ['nullable', 'image', 'max:6144'],
            'settings' => ['nullable', 'array'],
            'settings.tracking_before_minutes' => ['nullable', 'integer', 'min:15', 'max:600'],
            'settings.tracking_after_minutes' => ['nullable', 'integer', 'min:15', 'max:600'],
            'settings.geofence_radius_m' => ['nullable', 'integer', 'min:30', 'max:5000'],
            'settings.reminder_offsets' => ['nullable', 'array'],
            'settings.reminder_offsets.*' => ['integer', 'min:5', 'max:10080'],
            'settings.reminder_channels' => ['nullable', 'array'],
            'settings.reminder_channels.*' => ['in:push,sms,in_app,chat'],
            'settings.confirm_deadline_minutes' => ['nullable', 'integer', 'min:5', 'max:1440'],
            'request_types' => ['nullable', 'array'],
            'request_types.*.id' => ['required', 'integer'],
            'request_types.*.review_role' => ['required', 'string'],
            'request_types.*.final_approver' => ['required', 'string'],
        ]);

        if ($request->hasFile('cover')) {
            $data['cover_path'] = $request->file('cover')->store('covers', config('cineprogram.avatar_disk'));
        }
        $data['settings'] = array_replace($project->settings ?? [], $data['settings'] ?? []);
        $project->update(collect($data)->except('cover', 'request_types')->all());

        foreach ($data['request_types'] ?? [] as $rt) {
            $project->requestTypes()->whereKey($rt['id'])->update(collect($rt)->only('review_role', 'final_approver')->all());
        }

        return back()->with('success', 'تنظیمات پروژه ذخیره شد.');
    }
}
