<?php

namespace App\Http\Controllers\Web\Project;

use App\Models\BreakdownElement;
use App\Models\Project;
use App\Models\Scene;
use App\Models\ScriptVersion;
use App\Services\Media\MediaService;
use App\Services\Scheduling\ScriptParser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Response;

/** Script versions (revision colours), scene list and breakdown sheets. */
class ScriptController extends ProjectScopedController
{
    public const CATEGORIES = ['props' => 'اکسسوار', 'costume' => 'لباس', 'makeup' => 'گریم', 'sfx' => 'جلوه‌ی میدانی', 'vfx' => 'جلوه‌ی بصری', 'vehicle' => 'خودرو', 'animal' => 'حیوان', 'extras' => 'سیاهی‌لشکر', 'set_dressing' => 'دکور', 'sound' => 'صدا', 'camera' => 'تجهیزات دوربین', 'stunt' => 'بدلکاری'];

    private function canEdit(Request $request, Project $project): bool
    {
        return $request->user()->is_super_admin || $this->gate()->hasRole($request->user(), $project, ['producer', 'director', 'production_manager', 'planner'])
            || $this->gate()->memberships($request->user(), $project)->contains(fn ($m) => in_array($m->unit?->key, ['writing', 'directing', 'production_management'], true));
    }

    public function index(Request $request, Project $project): Response
    {
        $this->view($project);

        return $this->render($project, 'Script/Index', [
            'versions' => $project->scriptVersions()->with('author.user', 'file')->get()->map(fn ($v) => $v->only('id', 'label', 'revision_color', 'change_notes', 'is_locked', 'created_at') + ['author' => $v->author?->card(), 'file' => $v->file ? MediaService::card($v->file) : null, 'has_content' => (bool) $v->content]),
            'scenes' => $project->scenes()->with(['location:id,title', 'cast:id,name,character_name', 'elements.unit:id,title,color'])->get()->map(fn (Scene $s) => $s->only('id', 'number', 'heading', 'int_ext', 'day_night', 'location_id', 'pages', 'synopsis', 'status', 'sort') + [
                'location' => $s->location?->title, 'cast' => $s->cast->map->only('id', 'name', 'character_name'), 'cast_ids' => $s->cast->pluck('id'),
                'elements' => $s->elements->map(fn ($e) => $e->only('id', 'category', 'name', 'quantity', 'status', 'notes', 'unit_id') + ['unit' => $e->unit?->only('title', 'color')]),
            ]),
            'locations' => $project->locations()->get(['id', 'title']),
            'cast' => $project->castMembers()->get(['id', 'name', 'character_name', 'category', 'status']),
            'units' => $project->units()->where('is_active', true)->get(['id', 'title', 'color']),
            'categories' => self::CATEGORIES,
            'canEdit' => $this->canEdit($request, $project),
        ]);
    }

    public function version(Request $request, Project $project, ScriptVersion $version): Response
    {
        abort_unless($version->project_id === $project->id, 404);
        $this->view($project);
        $version->load('comments.author.user');

        return $this->render($project, 'Script/Version', [
            'version' => $version->only('id', 'label', 'revision_color', 'content', 'change_notes', 'created_at'),
            'comments' => CommentController::cards($version->comments),
            'members' => $project->members()->with('user')->get()->map->card()->unique('user_id')->values(),
        ]);
    }

    public function storeVersion(Request $request, Project $project, MediaService $media, ScriptParser $parser): RedirectResponse
    {
        abort_unless($this->canEdit($request, $project), 403);
        $data = $request->validate([
            'label' => ['required', 'string', 'max:80'], 'revision_color' => ['required', 'in:white,blue,pink,yellow,green,goldenrod,buff,salmon,cherry'],
            'content' => ['nullable', 'string'], 'change_notes' => ['nullable', 'string', 'max:5000'], 'file' => ['nullable', 'file', 'max:51200', 'mimes:pdf,doc,docx,fdx,txt,fountain'],
            'extract_scenes' => ['boolean'],
        ]);
        $me = $this->me($project);
        $v = ScriptVersion::create(['tenant_id' => $project->tenant_id, 'project_id' => $project->id, 'label' => $data['label'], 'revision_color' => $data['revision_color'], 'content' => $data['content'] ?? null, 'change_notes' => $data['change_notes'] ?? null, 'created_by' => $me->id]);
        if ($request->hasFile('file')) {
            $v->update(['media_id' => $media->store($request->file('file'), $project, $me, $v, null, false)->id]);
            if (! $v->content && in_array(strtolower($request->file('file')->getClientOriginalExtension()), ['txt', 'fountain'], true)) {
                $v->update(['content' => file_get_contents($request->file('file')->getRealPath())]);
            }
        }
        $added = ! empty($data['extract_scenes']) && $v->content ? $parser->import($project, $v->content) : 0;

        return back()->with('success', 'نسخه‌ی فیلمنامه ثبت شد'.($added ? " و {$added} سکانس استخراج شد." : '.'));
    }

    public function saveScene(Request $request, Project $project, ?Scene $scene = null): RedirectResponse
    {
        abort_unless($this->canEdit($request, $project), 403);
        abort_if($scene && $scene->project_id !== $project->id, 404);
        $data = $request->validate([
            'number' => ['required', 'string', 'max:10'], 'heading' => ['nullable', 'string', 'max:200'], 'int_ext' => ['required', 'in:int,ext,int_ext'], 'day_night' => ['required', 'in:day,night,dawn,dusk'],
            'location_id' => ['nullable', 'integer'], 'pages' => ['nullable', 'numeric', 'min:0', 'max:50'], 'synopsis' => ['nullable', 'string', 'max:2000'], 'cast_ids' => ['array'], 'cast_ids.*' => ['integer'],
        ]);
        $data['location_id'] = $project->locations()->find($data['location_id'] ?? null)?->id;
        $attrs = collect($data)->except('cast_ids')->all();
        $scene = $scene ? tap($scene)->update($attrs) : Scene::create($attrs + ['tenant_id' => $project->tenant_id, 'project_id' => $project->id, 'sort' => (int) $project->scenes()->max('sort') + 1]);
        $scene->cast()->sync($project->castMembers()->whereIn('id', $data['cast_ids'] ?? [])->pluck('id'));

        return back()->with('success', 'سکانس ذخیره شد.');
    }

    public function destroyScene(Request $request, Project $project, Scene $scene): RedirectResponse
    {
        abort_unless($this->canEdit($request, $project) && $scene->project_id === $project->id, 403);
        $scene->delete();

        return back();
    }

    public function saveElement(Request $request, Project $project, Scene $scene, ?BreakdownElement $element = null): RedirectResponse
    {
        abort_unless($scene->project_id === $project->id, 404);
        $this->view($project);
        $data = $request->validate(['category' => ['required', 'in:'.implode(',', array_keys(self::CATEGORIES))], 'name' => ['required', 'string', 'max:150'], 'quantity' => ['nullable', 'integer', 'min:1'], 'unit_id' => ['nullable', 'integer'], 'status' => ['nullable', 'in:needed,sourcing,ready'], 'notes' => ['nullable', 'string', 'max:1000']]);
        $data['unit_id'] = $project->units()->find($data['unit_id'] ?? null)?->id;
        $element ? $element->update($data) : $scene->elements()->create($data + ['tenant_id' => $project->tenant_id]);

        return back();
    }

    public function destroyElement(Request $request, Project $project, BreakdownElement $element): RedirectResponse
    {
        abort_unless($element->scene?->project_id === $project->id, 404);
        $this->view($project);
        $element->delete();

        return back();
    }

    public function saveCast(Request $request, Project $project): RedirectResponse
    {
        abort_unless($this->canEdit($request, $project) || $this->gate()->memberships($request->user(), $project)->contains(fn ($m) => $m->unit?->key === 'casting'), 403);
        $data = $request->validate(['id' => ['nullable', 'integer'], 'name' => ['required', 'string', 'max:100'], 'character_name' => ['nullable', 'string', 'max:100'], 'category' => ['required', 'in:lead,supporting,child,double,extra'], 'status' => ['required', 'in:candidate,shortlisted,cast,rejected'], 'member_id' => ['nullable', 'integer']]);
        $project->castMembers()->updateOrCreate(['id' => $data['id'] ?? null], collect($data)->except('id')->all() + ['tenant_id' => $project->tenant_id]);

        return back()->with('success', 'بازیگر ذخیره شد.');
    }
}
