<?php

namespace App\Http\Controllers\Web\Project;

use App\Models\Media;
use App\Models\Project;
use App\Models\Unit;
use App\Services\Media\MediaService;
use App\Support\LinkResolver;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Response as InertiaResponse;
use Symfony\Component\HttpFoundation\Response;

class MediaController extends ProjectScopedController
{
    /** Streams a file after checking the viewer may see its unit (files are never public). */
    public function stream(Request $request, Media $media): Response
    {
        $project = $media->project;
        abort_unless($project && $this->gate()->isMember($request->user(), $project), 403);
        if ($media->unit_id && ! $request->user()->is_super_admin) {
            $visible = $this->gate()->visibleUnitIds($request->user(), $project);
            $linkedElsewhere = $media->mediable_type && in_array($media->mediable_type, ['location', 'scene', 'cast', 'shoot_day', 'message', 'script_version', 'call_time'], true);
            abort_unless(in_array($media->unit_id, $visible, true) || $linkedElsewhere, 403);
        }

        return $media->stream($request->boolean('thumb'));
    }

    public function show(Request $request, Project $project, Media $media): InertiaResponse
    {
        abort_unless($media->project_id === $project->id, 404);
        if ($media->unit) {
            $this->viewUnit($media->unit);
        }
        $media->load('comments.author.user', 'uploader.user', 'links');

        return $this->render($project, 'Media/Show', [
            'media' => MediaService::card($media) + ['uploader' => $media->uploader?->card(), 'links' => LinkResolver::describe($media->links), 'meta' => $media->meta, 'unit_id' => $media->unit_id],
            'comments' => CommentController::cards($media->comments->sortBy('timecode_ms')),
            'members' => $project->members()->with('user')->get()->map->card()->unique('user_id')->values(),
        ]);
    }

    public function store(Request $request, Project $project, Unit $unit, MediaService $service): RedirectResponse
    {
        abort_unless($unit->project_id === $project->id, 404);
        $this->viewUnit($unit);
        $this->writable();
        $data = $request->validate(['files' => ['required', 'array', 'max:30'], 'files.*' => MediaService::RULE, 'caption' => ['nullable', 'string', 'max:200']]);
        $me = $this->me($project, $unit->id);
        foreach ($request->file('files') as $file) {
            $service->store($file, $project, $me, null, $unit->id, true, $data['caption'] ?? null);
        }

        return back()->with('success', 'فایل‌ها به گالری اضافه شدند.');
    }

    public function destroy(Request $request, Project $project, Media $media): RedirectResponse
    {
        abort_unless($media->project_id === $project->id, 404);
        $me = $this->me($project, $media->unit_id);
        abort_unless($media->uploaded_by === $me->id || ($media->unit && $this->gate()->canManageUnit($request->user(), $media->unit)), 403);
        Storage::disk($media->disk)->delete(array_filter([$media->path, $media->thumb_path]));
        $media->delete();

        return back()->with('success', 'فایل حذف شد.');
    }

    public function linkTargets(Request $request, Project $project)
    {
        $this->view($project);

        return response()->json(LinkResolver::search($project, $request->query('q')));
    }
}
