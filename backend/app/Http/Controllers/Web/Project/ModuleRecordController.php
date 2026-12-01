<?php

namespace App\Http\Controllers\Web\Project;

use App\Models\ModuleRecord;
use App\Models\Project;
use App\Models\Unit;
use App\Services\Media\MediaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Response;

/** Generic CRUD for config-driven unit modules (config/unit_modules.php). */
class ModuleRecordController extends ProjectScopedController
{
    public static function card(ModuleRecord $r): array
    {
        return ['id' => $r->id, 'module' => $r->module, 'title' => $r->title, 'status' => $r->status, 'data' => $r->data ?? [], 'created_at' => $r->created_at,
            'author' => $r->author?->card(), 'comments_count' => $r->comments_count ?? 0,
            'media' => $r->relationLoaded('media') ? $r->media->map(fn ($m) => MediaService::card($m)) : []];
    }

    private function rules(string $module): array
    {
        $def = config("unit_modules.modules.$module");
        abort_unless($def, 404);
        $rules = ['title' => ['required', 'string', 'max:200'], 'status' => ['nullable', 'in:'.implode(',', array_keys(config('unit_modules.statuses')))], 'files' => ['nullable', 'array'], 'files.*' => MediaService::RULE];
        foreach ($def['fields'] as $key => $f) {
            $rules["data.$key"] = match ($f['type']) {
                'number', 'scene', 'member' => ['nullable', 'integer'],
                'rating' => ['nullable', 'integer', 'min:0', 'max:5'],
                'date' => ['nullable', 'date'],
                'bool' => ['nullable', 'boolean'],
                'select' => ['nullable', 'in:'.implode(',', $f['options'])],
                default => ['nullable', 'string', 'max:10000'],
            };
        }

        return $rules;
    }

    public function store(Request $request, Project $project, Unit $unit, string $module, MediaService $media): RedirectResponse
    {
        abort_unless($unit->project_id === $project->id && $unit->hasModule($module), 404);
        $this->viewUnit($unit);
        $this->writable();
        $data = $request->validate($this->rules($module));
        $me = $this->me($project, $unit->id);
        $record = ModuleRecord::create(['tenant_id' => $project->tenant_id, 'project_id' => $project->id, 'unit_id' => $unit->id, 'module' => $module, 'type' => $module,
            'title' => $data['title'], 'status' => $data['status'] ?? 'open', 'data' => $data['data'] ?? [], 'created_by' => $me->id]);
        $media->storeMany($request->file('files'), $project, $me, $record, $unit->id);

        return back()->with('success', 'ثبت شد.');
    }

    public function show(Request $request, Project $project, ModuleRecord $record): Response
    {
        abort_unless($record->project_id === $project->id, 404);
        $this->viewUnit($record->unit);
        $record->load('media', 'author.user', 'comments.author.user', 'unit:id,title,color');

        return $this->render($project, 'Modules/Show', [
            'record' => self::card($record) + ['unit' => $record->unit],
            'def' => config("unit_modules.modules.{$record->module}"),
            'comments' => CommentController::cards($record->comments->sortBy('timecode_ms')),
            'scenes' => $project->scenes()->get(['id', 'number', 'heading']),
            'members' => $project->members()->with('user')->get()->map->card()->unique('user_id')->values(),
        ]);
    }

    public function update(Request $request, Project $project, ModuleRecord $record, MediaService $media): RedirectResponse
    {
        abort_unless($record->project_id === $project->id, 404);
        $this->viewUnit($record->unit);
        $data = $request->validate($this->rules($record->module));
        $record->update(['title' => $data['title'], 'status' => $data['status'] ?? $record->status, 'data' => array_replace($record->data ?? [], $data['data'] ?? [])]);
        $media->storeMany($request->file('files'), $project, $this->me($project, $record->unit_id), $record, $record->unit_id);

        return back()->with('success', 'به‌روز شد.');
    }

    public function destroy(Request $request, Project $project, ModuleRecord $record): RedirectResponse
    {
        abort_unless($record->project_id === $project->id, 404);
        abort_unless($record->created_by === $this->me($project, $record->unit_id)->id || $this->gate()->canManageUnit($request->user(), $record->unit), 403);
        $record->delete();

        return back()->with('success', 'حذف شد.');
    }
}
