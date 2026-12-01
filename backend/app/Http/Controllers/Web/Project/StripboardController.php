<?php

namespace App\Http\Controllers\Web\Project;

use App\Models\CallTime;
use App\Models\DailyProductionReport;
use App\Models\Project;
use App\Models\Scene;
use App\Models\ShootDay;
use App\Models\Strip;
use App\Services\Billing\FeatureGate;
use App\Services\CallTimes\CallTimeService;
use App\Support\ProjectAccess;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Inertia\Response;

/** Stripboard (drag scenes onto shoot days), call sheets and daily production reports. */
class StripboardController extends ProjectScopedController
{
    private function planner(Request $request, Project $project): void
    {
        abort_unless($request->user()->is_super_admin || $this->gate()->hasRole($request->user(), $project, [ProjectAccess::PRODUCER, ProjectAccess::PRODUCTION_MANAGER, ProjectAccess::PLANNER, ProjectAccess::DIRECTOR]), 403, 'فقط برنامه‌ریز، مدیر تولید، کارگردان یا تهیه‌کننده.');
    }

    private function sceneCard(Scene $s): array
    {
        return $s->only('id', 'number', 'heading', 'int_ext', 'day_night', 'pages', 'synopsis') + ['location' => $s->location?->title, 'cast' => $s->cast->map(fn ($c) => $c->character_name ?: $c->name)->values()];
    }

    public function index(Request $request, Project $project, FeatureGate $features): Response
    {
        $this->view($project);
        $features->assertModule($project->tenant, 'stripboard');
        $days = $project->shootDays()->with(['location:id,title', 'strips.scene.location:id,title', 'strips.scene.cast'])->withCount('callTimes')->get();
        $scheduled = $days->flatMap(fn ($d) => $d->strips->pluck('scene_id'))->all();

        return $this->render($project, 'Schedule/Stripboard', [
            'days' => $days->map(fn (ShootDay $d) => $d->only('id', 'day_number', 'status', 'general_call', 'wrap_estimate', 'notes', 'location_id', 'call_times_count') + [
                'date' => $d->date->toDateString(), 'location' => $d->location?->title,
                'strips' => $d->strips->map(fn (Strip $s) => ['id' => $s->id, 'estimated_minutes' => $s->estimated_minutes, 'scene' => $this->sceneCard($s->scene)]),
            ]),
            'unscheduled' => $project->scenes()->with('location:id,title', 'cast')->whereNotIn('id', $scheduled)->get()->map(fn ($s) => $this->sceneCard($s)),
            'locations' => $project->locations()->whereIn('status', ['approved', 'backup', 'scouted'])->get(['id', 'title']),
        ]);
    }

    public function storeDay(Request $request, Project $project): RedirectResponse
    {
        $this->planner($request, $project);
        $data = $request->validate(['date' => ['required', 'date'], 'location_id' => ['nullable', 'integer'], 'general_call' => ['nullable', 'date_format:H:i'], 'wrap_estimate' => ['nullable', 'date_format:H:i'], 'notes' => ['nullable', 'string', 'max:2000']]);
        $project->shootDays()->create($data + ['tenant_id' => $project->tenant_id, 'day_number' => (int) $project->shootDays()->max('day_number') + 1, 'status' => 'planned']);
        $this->renumber($project);

        return back()->with('success', 'روز فیلمبرداری اضافه شد.');
    }

    public function updateDay(Request $request, Project $project, ShootDay $day, CallTimeService $calls): RedirectResponse
    {
        abort_unless($day->project_id === $project->id, 404);
        $this->planner($request, $project);
        $data = $request->validate(['date' => ['sometimes', 'date'], 'location_id' => ['nullable', 'integer'], 'general_call' => ['nullable', 'date_format:H:i'], 'wrap_estimate' => ['nullable', 'date_format:H:i'], 'notes' => ['nullable', 'string', 'max:2000'], 'status' => ['sometimes', 'in:planned,published,wrapped,cancelled']]);
        $old = $day->date->copy();
        $day->update($data);
        if (isset($data['date']) && ! $old->isSameDay($day->date)) {
            $calls->shiftDay($day, (int) $old->diffInDays($day->date, false));
            $this->renumber($project);
        }

        return back()->with('success', 'روز فیلمبرداری به‌روز شد.');
    }

    public function destroyDay(Request $request, Project $project, ShootDay $day): RedirectResponse
    {
        abort_unless($day->project_id === $project->id, 404);
        $this->planner($request, $project);
        $day->delete();
        $this->renumber($project);

        return back();
    }

    private function renumber(Project $project): void
    {
        $project->shootDays()->get()->values()->each(fn ($d, $i) => $d->day_number !== $i + 1 && $d->update(['day_number' => $i + 1]));
    }

    /** Drag & drop: put a scene on a day at a position, or back to the unscheduled pool. */
    public function move(Request $request, Project $project): RedirectResponse
    {
        $this->planner($request, $project);
        $data = $request->validate(['scene_id' => ['required', 'integer'], 'shoot_day_id' => ['nullable', 'integer'], 'sort' => ['nullable', 'integer', 'min:0']]);
        $scene = $project->scenes()->findOrFail($data['scene_id']);
        Strip::where('scene_id', $scene->id)->delete();
        if ($data['shoot_day_id']) {
            $day = $project->shootDays()->findOrFail($data['shoot_day_id']);
            $ids = $day->strips()->pluck('scene_id')->all();
            array_splice($ids, min($data['sort'] ?? count($ids), count($ids)), 0, [$scene->id]);
            foreach ($ids as $i => $sid) {
                Strip::updateOrCreate(['shoot_day_id' => $day->id, 'scene_id' => $sid], ['tenant_id' => $project->tenant_id, 'sort' => $i]);
            }
        }

        return back();
    }

    public function callSheet(Request $request, Project $project, ShootDay $day): Response
    {
        abort_unless($day->project_id === $project->id, 404);
        $this->view($project);
        $day->load(['location', 'strips.scene.cast', 'strips.scene.location', 'strips.scene.elements', 'report']);
        $calls = CallTime::with(['member.user', 'member.unit', 'member.role', 'location:id,title'])->where('shoot_day_id', $day->id)->orderBy('call_at')->get();

        return $this->render($project, 'Schedule/CallSheet', [
            'day' => $day->only('id', 'day_number', 'status', 'general_call', 'wrap_estimate', 'notes', 'published_at') + [
                'date' => $day->date->toDateString(), 'total_days' => $project->shootDays()->count(),
                'location' => $day->location?->only('id', 'title', 'address', 'lat', 'lng'),
                'scenes' => $day->strips->map(fn ($s) => $this->sceneCard($s->scene) + ['elements' => $s->scene->elements->map->only('category', 'name', 'quantity')]),
            ],
            'cast' => $calls->filter(fn ($c) => $c->member->access_role === ProjectAccess::ACTOR || $c->member->unit?->key === 'cast')->values()->map(fn ($c) => ['name' => $c->member->user->name, 'character' => $project->castMembers()->where('member_id', $c->member_id)->value('character_name'), 'call_at' => $c->call_at, 'status' => $c->status]),
            'crew' => $calls->reject(fn ($c) => $c->member->access_role === ProjectAccess::ACTOR || $c->member->unit?->key === 'cast')->groupBy(fn ($c) => $c->member->unit?->title ?? 'سایر')
                ->map(fn ($g, $unit) => ['unit' => $unit, 'people' => $g->map(fn ($c) => ['name' => $c->member->user->name, 'title' => $c->member->card()['title'], 'call_at' => $c->call_at, 'status' => $c->status])->values()])->values(),
            'producer' => $project->producer?->name,
            'director' => $project->members()->where('access_role', ProjectAccess::DIRECTOR)->with('user')->first()?->user?->name,
            'pm' => $project->members()->where('access_role', ProjectAccess::PRODUCTION_MANAGER)->with('user')->first()?->user?->name,
            'dpr' => $day->report,
            'canPlan' => $request->user()->is_super_admin || $this->gate()->hasRole($request->user(), $project, [ProjectAccess::PRODUCER, ProjectAccess::PRODUCTION_MANAGER, ProjectAccess::PLANNER, ProjectAccess::DIRECTOR]),
        ]);
    }

    public function publish(Request $request, Project $project, ShootDay $day, CallTimeService $calls): RedirectResponse
    {
        abort_unless($day->project_id === $project->id, 404);
        $this->planner($request, $project);
        $n = $calls->publish($day);

        return back()->with('success', "کال‌شیت منتشر شد و برای {$n} نفر آفیش ارسال شد.");
    }

    public function saveDpr(Request $request, Project $project, ShootDay $day): RedirectResponse
    {
        abort_unless($day->project_id === $project->id, 404);
        $this->planner($request, $project);
        $data = $request->validate(['first_shot_at' => ['nullable', 'date_format:H:i'], 'wrap_at' => ['nullable', 'date_format:H:i'], 'pages_shot' => ['nullable', 'numeric', 'min:0'], 'setups' => ['nullable', 'integer', 'min:0'],
            'scenes_completed' => ['array'], 'scenes_partial' => ['array'], 'delays' => ['nullable', 'string', 'max:5000'], 'incidents' => ['nullable', 'string', 'max:5000'], 'notes' => ['nullable', 'string', 'max:5000'], 'wrap_day' => ['boolean']]);
        DailyProductionReport::updateOrCreate(['shoot_day_id' => $day->id], collect($data)->except('wrap_day')->all() + ['tenant_id' => $project->tenant_id, 'submitted_by' => $this->me($project)->id]);
        $project->scenes()->whereIn('id', $data['scenes_completed'] ?? [])->update(['status' => 'shot']);
        if (! empty($data['wrap_day'])) {
            $day->update(['status' => 'wrapped']);
        }

        return back()->with('success', 'گزارش روزانه‌ی تولید ثبت شد.');
    }
}
