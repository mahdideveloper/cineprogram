<?php

namespace App\Http\Controllers\Web\Project;

use App\Models\Approval;
use App\Models\ApprovalStep;
use App\Models\Project;
use App\Services\Projects\ApprovalService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Response;

class ApprovalController extends ProjectScopedController
{
    public const SUBJECT_ROUTES = ['report' => 'reports.show', 'location' => 'locations.index', 'expense' => 'budget.index', 'module_record' => null];

    public static function card(Approval $a): array
    {
        return [
            'id' => $a->id, 'title' => $a->title, 'status' => $a->status, 'urgent' => $a->urgent, 'created_at' => $a->created_at, 'resolved_at' => $a->resolved_at,
            'type' => $a->requestType?->title, 'subject_type' => $a->approvable_type, 'subject_id' => $a->approvable_id,
            'requester' => $a->requester?->card(),
            'steps' => $a->steps->map(fn (ApprovalStep $s) => [
                'id' => $s->id, 'sequence' => $s->sequence, 'label' => $s->label, 'status' => $s->status, 'reason' => $s->reason, 'acted_at' => $s->acted_at,
                'approver' => $s->approver?->card(),
            ]),
        ];
    }

    public function index(Request $request, Project $project): Response
    {
        $this->view($project);
        $ids = $this->gate()->memberships($request->user(), $project)->pluck('id');
        $with = ['steps.approver.user', 'requester.user', 'requestType'];
        $manage = $this->gate()->canManage($request->user(), $project);

        return $this->render($project, 'Approvals/Index', [
            'inbox' => Approval::with($with)->where('project_id', $project->id)->where('status', 'pending')
                ->whereHas('steps', fn ($s) => $s->where('status', 'pending')->when(! $this->gate()->hasRole($request->user(), $project, ['producer']), fn ($q) => $q->whereIn('approver_id', $ids)))
                ->latest()->get()->map(fn ($a) => self::card($a)),
            'mine' => Approval::with($with)->where('project_id', $project->id)->whereIn('requester_id', $ids)->latest()->limit(50)->get()->map(fn ($a) => self::card($a)),
            'all' => $manage ? Approval::with($with)->where('project_id', $project->id)->latest()->limit(80)->get()->map(fn ($a) => self::card($a)) : [],
        ]);
    }

    public function act(Request $request, Project $project, Approval $approval, ApprovalService $service): RedirectResponse
    {
        abort_unless($approval->project_id === $project->id, 404);
        $data = $request->validate(['action' => ['required', 'in:approve,reject,return'], 'reason' => ['nullable', 'string', 'max:2000']]);
        $step = $approval->currentStep();
        $me = $this->gate()->memberships($request->user(), $project)->firstWhere('id', $step?->approver_id) ?? $this->me($project);
        $service->act($approval, $me, $data['action'], $data['reason'] ?? null);

        return back()->with('success', ['approve' => 'تأیید شد.', 'reject' => 'رد شد.', 'return' => 'برای اصلاح برگشت داده شد.'][$data['action']]);
    }

    public function resubmit(Request $request, Project $project, Approval $approval, ApprovalService $service): RedirectResponse
    {
        abort_unless($approval->project_id === $project->id, 404);
        abort_unless($this->gate()->memberships($request->user(), $project)->contains('id', $approval->requester_id), 403);
        $service->resubmit($approval);

        return back()->with('success', 'دوباره برای تأیید ارسال شد.');
    }
}
