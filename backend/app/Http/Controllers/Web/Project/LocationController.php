<?php

namespace App\Http\Controllers\Web\Project;

use App\Models\Linkable;
use App\Models\Location;
use App\Models\Project;
use App\Models\Report;
use App\Models\RequestType;
use App\Services\Media\MediaService;
use App\Services\Projects\ApprovalService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Response;

/** Location bank: scouts log visits (GPS pin, photos, notes); the director comments and approves. */
class LocationController extends ProjectScopedController
{
    public function index(Request $request, Project $project): Response
    {
        $this->view($project);
        $locations = Location::with(['media', 'creator.user', 'approval.steps.approver.user'])->withCount('comments')->where('project_id', $project->id)->latest()->get();

        return $this->render($project, 'Locations/Index', [
            'locations' => $locations->map(fn ($l) => [
                'id' => $l->id, 'title' => $l->title, 'address' => $l->address, 'lat' => $l->lat, 'lng' => $l->lng, 'notes' => $l->notes,
                'permit_status' => $l->permit_status, 'rent_cost' => $this->gate()->canSeeFinance($request->user(), $project) ? $l->rent_cost : null,
                'status' => $l->status, 'created_at' => $l->created_at, 'creator' => $l->creator?->card(), 'comments_count' => $l->comments_count,
                'media' => $l->media->map(fn ($m) => MediaService::card($m)),
                'approval' => $l->approval ? ApprovalController::card($l->approval) : null,
            ]),
        ]);
    }

    public function show(Request $request, Project $project, Location $location): Response
    {
        abort_unless($location->project_id === $project->id, 404);
        $this->view($project);
        $location->load(['media', 'creator.user', 'comments.author.user', 'approval.steps.approver.user', 'scenes:id,location_id,number,heading']);
        $linked = Linkable::where('target_type', 'location')->where('target_id', $location->id)->where('source_type', 'report')->pluck('source_id');
        $visible = $this->gate()->visibleUnitIds($request->user(), $project);

        return $this->render($project, 'Locations/Show', [
            'location' => $location->only('id', 'title', 'address', 'lat', 'lng', 'notes', 'permit_status', 'status', 'created_at') + [
                'rent_cost' => $this->gate()->canSeeFinance($request->user(), $project) ? $location->rent_cost : null,
                'creator' => $location->creator?->card(),
                'media' => $location->media->map(fn ($m) => MediaService::card($m)),
                'approval' => $location->approval ? ApprovalController::card($location->approval) : null,
                'scenes' => $location->scenes,
            ],
            'comments' => CommentController::cards($location->comments),
            'reports' => Report::with('author.user')->whereIn('id', $linked)->whereIn('unit_id', $visible)->latest()->get()->map(fn ($r) => ReportController::card($r)),
            'members' => $project->members()->with('user')->get()->map->card()->unique('user_id')->values(),
        ]);
    }

    public function store(Request $request, Project $project, MediaService $media, ApprovalService $approvals): RedirectResponse
    {
        $this->view($project);
        $this->writable();
        $data = $this->validated($request) + $request->validate(['files' => ['nullable', 'array', 'max:30'], 'files.*' => MediaService::RULE, 'for_approval' => ['boolean']]);
        $locUnit = $project->units()->whereIn('key', ['locations', 'production_management', 'art'])->pluck('id')->all();
        $me = $this->gate()->memberships($request->user(), $project)->first(fn ($m) => in_array($m->unit_id, $locUnit, true)) ?? $this->me($project);

        $location = Location::create(collect($data)->only('title', 'address', 'lat', 'lng', 'notes', 'permit_status', 'rent_cost')->all() + [
            'tenant_id' => $project->tenant_id, 'project_id' => $project->id, 'created_by' => $me->id, 'status' => 'scouted',
        ]);
        foreach ($request->file('files') ?? [] as $file) {
            $m = $media->store($file, $project, $me, $location, $me->unit_id);
            if (! $location->lat && isset($m->meta['lat'])) {
                $location->update(['lat' => $m->meta['lat'], 'lng' => $m->meta['lng']]);
            }
        }
        if (! empty($data['for_approval'])) {
            $approvals->submit($location, $me, 'لوکیشن: '.$location->title, RequestType::where('project_id', $project->id)->where('key', 'location')->first());
            $location->update(['status' => 'scouted']);
        }

        return redirect()->route('locations.show', [$project, $location])->with('success', 'بازدید لوکیشن ثبت شد.');
    }

    public function update(Request $request, Project $project, Location $location, MediaService $media): RedirectResponse
    {
        abort_unless($location->project_id === $project->id, 404);
        $this->view($project);
        $data = $this->validated($request, true) + $request->validate(['status' => ['sometimes', 'in:scouted,approved,backup,rejected'], 'files' => ['nullable', 'array'], 'files.*' => MediaService::RULE]);
        if (isset($data['status'])) {
            abort_unless($this->gate()->hasRole($request->user(), $project, ['producer', 'director', 'production_manager']), 403);
        }
        $location->update(collect($data)->except('files')->all());
        $me = $this->me($project);
        foreach ($request->file('files') ?? [] as $file) {
            $media->store($file, $project, $me, $location, $me->unit_id);
        }

        return back()->with('success', 'لوکیشن به‌روز شد.');
    }

    private function validated(Request $request, bool $partial = false): array
    {
        $req = $partial ? 'sometimes' : 'required';

        return $request->validate([
            'title' => [$req, 'string', 'max:150'],
            'address' => ['nullable', 'string', 'max:300'],
            'lat' => ['nullable', 'numeric', 'between:-90,90'],
            'lng' => ['nullable', 'numeric', 'between:-180,180'],
            'notes' => ['nullable', 'string', 'max:10000'],
            'permit_status' => ['nullable', 'in:none,requested,granted,denied'],
            'rent_cost' => ['nullable', 'integer', 'min:0'],
        ]);
    }
}
