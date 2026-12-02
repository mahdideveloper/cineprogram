<?php

namespace App\Http\Controllers\Web\Project;

use App\Models\Project;
use App\Models\Sprint;
use App\Models\Task;
use App\Support\ProjectAccess;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Inertia\Response;

/** Hybrid planning: overall Gantt (phases, tasks, milestones, dependencies, critical path) + Scrum sprints for pre-production. */
class ScheduleController extends ProjectScopedController
{
    private function planner(Request $request, Project $project): void
    {
        abort_unless($request->user()->is_super_admin || $this->gate()->hasRole($request->user(), $project, [ProjectAccess::PRODUCER, ProjectAccess::PRODUCTION_MANAGER, ProjectAccess::PLANNER, ProjectAccess::DIRECTOR]), 403, 'فقط برنامه‌ریز، مدیر تولید، کارگردان یا تهیه‌کننده.');
    }

    public function index(Request $request, Project $project): Response
    {
        $this->view($project);
        $this->planner($request, $project);
        $tasks = $project->tasks()->with(['unit:id,title,color', 'assignee.user', 'dependsOn:id'])
            ->where(fn ($q) => $q->where('on_gantt', true)->orWhereNotNull('sprint_id')->orWhere(fn ($w) => $w->whereNotNull('starts_on')->whereNotNull('due_on')))
            ->orderBy('starts_on')->orderBy('sort')->get();
        $gantt = $tasks->filter(fn ($t) => $t->starts_on && $t->due_on);
        $critical = $this->criticalPath($gantt);
        $sprints = $project->sprints()->orderBy('starts_on')->get();

        return $this->render($project, 'Schedule/Gantt', [
            'phases' => $project->phases()->get()->map(fn ($p) => $p->only('id', 'key', 'title', 'sort') + ['starts_on' => $p->starts_on?->toDateString(), 'ends_on' => $p->ends_on?->toDateString()]),
            'tasks' => $gantt->values()->map(fn (Task $t) => $this->card($t) + ['critical' => in_array($t->id, $critical, true)]),
            'shootDays' => $project->shootDays()->get(['id', 'date', 'day_number', 'status'])->map(fn ($d) => ['id' => $d->id, 'date' => $d->date->toDateString(), 'day_number' => $d->day_number, 'status' => $d->status]),
            'sprints' => $sprints->map(fn (Sprint $s) => $s->only('id', 'title', 'goal', 'status') + [
                'starts_on' => $s->starts_on->toDateString(), 'ends_on' => $s->ends_on->toDateString(),
                'tasks' => $tasks->where('sprint_id', $s->id)->values()->map(fn ($t) => $this->card($t)),
                'burndown' => $this->burndown($s, $tasks->where('sprint_id', $s->id)),
            ]),
            'backlog' => $project->tasks()->with('unit:id,title,color', 'assignee.user')->whereNull('sprint_id')->whereNull('completed_at')->where('on_gantt', false)->latest()->limit(60)->get()->map(fn ($t) => $this->card($t)),
            'units' => $project->units()->where('is_active', true)->get(['id', 'title', 'color']),
            'members' => $project->members()->with('user', 'unit', 'role')->get()->map->card()->values(),
            'project_dates' => ['starts_on' => $project->starts_on?->toDateString(), 'ends_on' => $project->ends_on?->toDateString()],
        ]);
    }

    private function card(Task $t): array
    {
        return $t->only('id', 'title', 'progress', 'points', 'is_milestone', 'priority', 'phase_id', 'unit_id', 'sprint_id', 'assignee_id') + [
            'starts_on' => $t->starts_on?->toDateString(), 'due_on' => $t->due_on?->toDateString(), 'done' => (bool) $t->completed_at,
            'unit' => $t->unit?->only('title', 'color'), 'assignee' => $t->assignee?->card(),
            'depends_on' => $t->relationLoaded('dependsOn') ? $t->dependsOn->pluck('id')->values() : [],
        ];
    }

    /**
     * Critical path: the longest chain (in days) through the dependency graph, ending at the
     * latest finish. A task is critical when it lies on that chain.
     *
     * @return int[]
     */
    public function criticalPath(Collection $tasks): array
    {
        $byId = $tasks->keyBy('id');
        $memo = [];
        $best = function (Task $t, array $stack = []) use (&$best, &$memo, $byId) {
            if (isset($memo[$t->id])) {
                return $memo[$t->id];
            }
            $dur = max(1, $t->starts_on->diffInDays($t->due_on) + 1);
            $chain = [[$t->id], $dur];
            foreach ($t->dependsOn as $dep) {
                if (! $byId->has($dep->id) || in_array($dep->id, $stack, true)) {
                    continue; // outside the chart or a cycle
                }
                [$ids, $len] = $best($byId[$dep->id], [...$stack, $t->id]);
                if ($len + $dur > $chain[1]) {
                    $chain = [[...$ids, $t->id], $len + $dur];
                }
            }

            return $memo[$t->id] = $chain;
        };
        $winner = [[], 0];
        foreach ($tasks as $t) {
            $c = $best($t);
            if ($c[1] > $winner[1] || ($c[1] === $winner[1] && count($c[0]) > count($winner[0]))) {
                $winner = $c;
            }
        }

        return count($winner[0]) > 1 ? $winner[0] : [];
    }

    /** Ideal vs. actual remaining points per day. */
    private function burndown(Sprint $s, Collection $tasks): array
    {
        $total = (int) $tasks->sum(fn ($t) => $t->points ?: 1);
        $days = max(1, $s->starts_on->diffInDays($s->ends_on));
        $out = [];
        for ($i = 0; $i <= $days; $i++) {
            $d = $s->starts_on->copy()->addDays($i);
            $done = $tasks->filter(fn ($t) => $t->completed_at && $t->completed_at->lte($d->copy()->endOfDay()))->sum(fn ($t) => $t->points ?: 1);
            $out[] = ['date' => $d->toDateString(), 'ideal' => round($total - $total * $i / $days, 1), 'actual' => $d->isAfter(now()) ? null : $total - $done];
        }

        return $out;
    }

    public function saveTask(Request $request, Project $project, ?Task $task = null): RedirectResponse
    {
        $this->planner($request, $project);
        abort_if($task && $task->project_id !== $project->id, 404);
        $data = $request->validate([
            'title' => [$task ? 'sometimes' : 'required', 'string', 'max:200'], 'phase_id' => ['nullable', 'integer'], 'unit_id' => ['nullable', 'integer'], 'assignee_id' => ['nullable', 'integer'], 'sprint_id' => ['nullable', 'integer'],
            'starts_on' => ['nullable', 'date'], 'due_on' => ['nullable', 'date', 'after_or_equal:starts_on'], 'progress' => ['sometimes', 'integer', 'min:0', 'max:100'], 'points' => ['nullable', 'integer', 'min:0', 'max:100'],
            'is_milestone' => ['sometimes', 'boolean'], 'on_gantt' => ['sometimes', 'boolean'], 'done' => ['sometimes', 'boolean'], 'depends_on' => ['sometimes', 'array'], 'depends_on.*' => ['integer'],
        ]);
        foreach (['phase_id' => 'phases', 'unit_id' => 'units', 'assignee_id' => 'members', 'sprint_id' => 'sprints'] as $k => $rel) {
            if (array_key_exists($k, $data)) {
                $data[$k] = $project->{$rel}()->find($data[$k])?->id;
            }
        }
        if (! empty($data['is_milestone']) && ! empty($data['starts_on'])) {
            $data['due_on'] = $data['starts_on'];
        }
        if (array_key_exists('done', $data)) {
            $data['completed_at'] = $data['done'] ? ($task?->completed_at ?? now()) : null;
            $data['progress'] = $data['done'] ? 100 : min($data['progress'] ?? $task?->progress ?? 0, 99);
        }
        $attrs = collect($data)->except('depends_on', 'done')->all();
        if (! $task) {
            $task = Task::create($attrs + ['tenant_id' => $project->tenant_id, 'project_id' => $project->id, 'created_by' => $this->me($project)->id, 'on_gantt' => $data['on_gantt'] ?? empty($data['sprint_id'])]);
        } else {
            $task->update($attrs);
        }
        if (array_key_exists('depends_on', $data)) {
            $deps = $project->tasks()->whereIn('id', $data['depends_on'])->where('id', '!=', $task->id)->pluck('id')->all();
            $task->dependsOn()->sync($deps);
        }

        return back()->with('success', 'برنامه ذخیره شد.');
    }

    /** Drag on the chart: shift a task (and, optionally, everything that depends on it) by N days. */
    public function shiftTask(Request $request, Project $project, Task $task): RedirectResponse
    {
        $this->planner($request, $project);
        abort_unless($task->project_id === $project->id && $task->starts_on, 404);
        $data = $request->validate(['days' => ['required', 'integer', 'between:-365,365'], 'resize' => ['boolean'], 'cascade' => ['boolean']]);
        if (! empty($data['resize'])) {
            $due = $task->due_on->copy()->addDays($data['days']);
            $task->update(['due_on' => $due->lt($task->starts_on) ? $task->starts_on : $due]);
        } else {
            $task->update(['starts_on' => $task->starts_on->copy()->addDays($data['days']), 'due_on' => $task->due_on?->copy()->addDays($data['days'])]);
        }
        if (! empty($data['cascade'])) {
            $this->pushDependents($project, $task, []);
        }

        return back();
    }

    /** Move dependents forward so none starts before its predecessor ends. */
    private function pushDependents(Project $project, Task $task, array $seen): void
    {
        $dependents = Task::whereIn('id', \DB::table('task_dependencies')->where('depends_on_id', $task->id)->pluck('task_id'))->get();
        foreach ($dependents as $d) {
            if (in_array($d->id, $seen, true) || ! $d->starts_on) {
                continue;
            }
            $gap = (int) $d->starts_on->diffInDays($task->due_on, false) + 1;
            if ($gap > 0) {
                $d->update(['starts_on' => $d->starts_on->copy()->addDays($gap), 'due_on' => $d->due_on?->copy()->addDays($gap)]);
                $this->pushDependents($project, $d, [...$seen, $task->id]);
            }
        }
    }

    public function destroyTask(Request $request, Project $project, Task $task): RedirectResponse
    {
        $this->planner($request, $project);
        abort_unless($task->project_id === $project->id, 404);
        $task->delete();

        return back();
    }

    public function savePhase(Request $request, Project $project, int $phase): RedirectResponse
    {
        $this->planner($request, $project);
        $p = $project->phases()->findOrFail($phase);
        $p->update($request->validate(['starts_on' => ['nullable', 'date'], 'ends_on' => ['nullable', 'date', 'after_or_equal:starts_on'], 'title' => ['sometimes', 'string', 'max:60']]));

        return back();
    }

    public function saveSprint(Request $request, Project $project, ?Sprint $sprint = null): RedirectResponse
    {
        $this->planner($request, $project);
        abort_if($sprint && $sprint->project_id !== $project->id, 404);
        $data = $request->validate(['title' => ['required', 'string', 'max:100'], 'goal' => ['nullable', 'string', 'max:255'], 'starts_on' => ['required', 'date'], 'ends_on' => ['required', 'date', 'after:starts_on'], 'status' => ['sometimes', 'in:planned,active,closed']]);
        if (($data['status'] ?? null) === 'active') {
            $project->sprints()->where('status', 'active')->when($sprint, fn ($q) => $q->where('id', '!=', $sprint->id))->update(['status' => 'closed']);
        }
        $sprint ? $sprint->update($data) : $project->sprints()->create($data + ['tenant_id' => $project->tenant_id]);

        return back()->with('success', 'اسپرینت ذخیره شد.');
    }

    public function destroySprint(Request $request, Project $project, Sprint $sprint): RedirectResponse
    {
        $this->planner($request, $project);
        abort_unless($sprint->project_id === $project->id, 404);
        $sprint->delete();

        return back();
    }
}
