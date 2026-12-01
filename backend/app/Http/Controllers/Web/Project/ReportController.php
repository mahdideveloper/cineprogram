<?php

namespace App\Http\Controllers\Web\Project;

use App\Models\Project;
use App\Models\Report;
use App\Models\RequestType;
use App\Models\Unit;
use App\Services\Media\MediaService;
use App\Services\Projects\ApprovalService;
use App\Support\LinkResolver;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Response;

class ReportController extends ProjectScopedController
{
    public static function card(Report $r): array
    {
        return [
            'id' => $r->id, 'kind' => $r->kind, 'title' => $r->title, 'body' => $r->body, 'progress' => $r->progress, 'urgent' => $r->urgent,
            'status' => $r->status, 'created_at' => $r->created_at, 'author' => $r->author?->card(), 'comments_count' => $r->comments_count ?? 0,
            'media' => $r->relationLoaded('media') ? $r->media->map(fn ($m) => MediaService::card($m)) : [],
            'approval' => $r->relationLoaded('approval') && $r->approval ? ApprovalController::card($r->approval) : null,
        ];
    }

    public function store(Request $request, Project $project, Unit $unit, MediaService $media, ApprovalService $approvals): RedirectResponse
    {
        abort_unless($unit->project_id === $project->id, 404);
        $this->viewUnit($unit);
        $this->writable();
        $data = $request->validate([
            'kind' => ['required', 'in:daily,progress,issue,request,location_scout'],
            'title' => ['required', 'string', 'max:160'],
            'body' => ['nullable', 'string', 'max:20000'],
            'progress' => ['nullable', 'integer', 'min:0', 'max:100'],
            'urgent' => ['boolean'],
            'for_approval' => ['boolean'],
            'request_type_id' => ['nullable', 'integer'],
            'files' => ['nullable', 'array', 'max:20'],
            'files.*' => MediaService::RULE,
            'links' => ['nullable', 'array'],
            'links.*.type' => ['required', 'in:location,scene,cast,shoot_day'],
            'links.*.id' => ['required', 'integer'],
        ]);

        $me = $this->me($project, $unit->id);
        $report = Report::create([
            'tenant_id' => $project->tenant_id, 'project_id' => $project->id, 'unit_id' => $unit->id, 'author_id' => $me->id,
            'kind' => $data['kind'], 'title' => $data['title'], 'body' => $data['body'] ?? null, 'progress' => $data['progress'] ?? null,
            'urgent' => $data['urgent'] ?? false, 'status' => ! empty($data['for_approval']) ? 'pending' : 'submitted',
        ]);
        $media->storeMany($request->file('files'), $project, $me, $report, $unit->id);
        $report->syncLinks(LinkResolver::valid($project, $data['links'] ?? []));

        if (! empty($data['for_approval'])) {
            $type = RequestType::where('project_id', $project->id)->find($data['request_type_id'] ?? null) ?? RequestType::where('project_id', $project->id)->where('key', 'report')->first();
            $approvals->submit($report, $me, $report->title, $type, $report->urgent);
        }

        return back()->with('success', 'گزارش ثبت شد.');
    }

    public function show(Request $request, Project $project, Report $report): Response
    {
        abort_unless($report->project_id === $project->id, 404);
        $this->viewUnit($report->unit);
        $report->load(['author.user', 'media', 'unit:id,title,color', 'approval.steps.approver.user', 'approval.requestType', 'comments.author.user', 'links']);

        return $this->render($project, 'Reports/Show', [
            'report' => self::card($report) + ['unit' => $report->unit, 'links' => LinkResolver::describe($report->links)],
            'comments' => CommentController::cards($report->comments),
            'canAct' => $report->approval && $report->approval->currentStep()?->approver?->user_id === $request->user()->id,
        ]);
    }

    public function destroy(Request $request, Project $project, Report $report): RedirectResponse
    {
        abort_unless($report->project_id === $project->id, 404);
        $me = $this->me($project, $report->unit_id);
        abort_unless($report->author_id === $me->id || $this->gate()->canManageUnit($request->user(), $report->unit), 403);
        $report->delete();

        return redirect()->route('units.show', [$project, $report->unit_id])->with('success', 'گزارش حذف شد.');
    }
}
