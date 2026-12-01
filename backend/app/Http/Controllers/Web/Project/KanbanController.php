<?php

namespace App\Http\Controllers\Web\Project;

use App\Models\Board;
use App\Models\BoardColumn;
use App\Models\Project;
use App\Models\Task;
use App\Services\Notify\Notifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class KanbanController extends ProjectScopedController
{
    public const DEFAULT_COLUMNS = [['todo', 'انجام‌نشده'], ['doing', 'در حال انجام'], ['review', 'بازبینی'], ['done', 'انجام‌شده']];

    public static function boardData(Board $board): array
    {
        if (! $board->columns()->exists()) {
            foreach (self::DEFAULT_COLUMNS as $i => [$key, $title]) {
                $board->columns()->create(['tenant_id' => $board->tenant_id, 'key' => $key, 'title' => $title, 'sort' => $i]);
            }
        }
        $members = Project::find($board->project_id)->members()->when($board->unit_id, fn ($q) => $q->where('unit_id', $board->unit_id))->with('user')->get();

        return [
            'board' => $board->only('id', 'title', 'unit_id'),
            'columns' => $board->columns()->with(['tasks' => fn ($q) => $q->with('assignee.user')->withCount('comments')])->get()->map(fn (BoardColumn $c) => [
                'id' => $c->id, 'key' => $c->key, 'title' => $c->title,
                'tasks' => $c->tasks->map(fn (Task $t) => self::taskCard($t)),
            ]),
            'members' => $members->map->card()->unique('user_id')->values(),
        ];
    }

    public static function taskCard(Task $t): array
    {
        return $t->only('id', 'title', 'description', 'priority', 'progress', 'points', 'is_milestone', 'on_gantt', 'board_column_id', 'sort') + [
            'starts_on' => $t->starts_on?->toDateString(), 'due_on' => $t->due_on?->toDateString(), 'assignee' => $t->assignee?->card(),
            'comments_count' => $t->comments_count ?? 0, 'overdue' => $t->due_on && ! $t->completed_at && $t->due_on->isPast(),
        ];
    }

    private function boardAccess(Request $request, Board $board): Project
    {
        $project = Project::findOrFail($board->project_id);
        if ($board->unit_id) {
            $this->viewUnit($board->unit);
        } else {
            $this->view($project);
        }

        return $project;
    }

    public function storeTask(Request $request, Board $board, Notifier $notifier): RedirectResponse
    {
        $project = $this->boardAccess($request, $board);
        $this->writable();
        $data = $this->validated($request);
        $column = $board->columns()->find($data['board_column_id'] ?? null) ?? $board->columns()->first();
        $me = $this->me($project, $board->unit_id);
        $task = Task::create(collect($data)->except('board_column_id')->all() + [
            'tenant_id' => $project->tenant_id, 'project_id' => $project->id, 'unit_id' => $board->unit_id, 'board_column_id' => $column->id,
            'created_by' => $me->id, 'sort' => (int) $column->tasks()->max('sort') + 1,
        ]);
        if ($task->assignee && $task->assignee->user_id !== $me->user_id) {
            $notifier->toMember($task->assignee, 'task.assigned', 'کار تازه برای شما: '.$task->title, null, ['task_id' => $task->id, 'project_id' => $project->id], null, $task);
        }

        return back();
    }

    public function updateTask(Request $request, Task $task): RedirectResponse
    {
        $board = $task->column?->board;
        abort_unless($board, 404);
        $this->boardAccess($request, $board);
        $data = $this->validated($request, true) + $request->validate(['sort' => ['sometimes', 'integer', 'min:0']]);

        if (isset($data['board_column_id'])) {
            $column = $board->columns()->findOrFail($data['board_column_id']);
            $data['completed_at'] = $column->key === 'done' ? ($task->completed_at ?? now()) : null;
            if ($column->key === 'done') {
                $data['progress'] = 100;
            }
            // Re-number the target column so the dropped card lands at the requested position.
            $ids = $column->tasks()->where('id', '!=', $task->id)->pluck('id')->all();
            array_splice($ids, min($data['sort'] ?? count($ids), count($ids)), 0, [$task->id]);
            foreach ($ids as $i => $id) {
                Task::whereKey($id)->update(['sort' => $i, 'board_column_id' => $column->id]);
            }
            unset($data['sort']);
        }
        $task->update($data);

        return back();
    }

    public function destroyTask(Request $request, Task $task): RedirectResponse
    {
        $board = $task->column?->board;
        abort_unless($board, 404);
        $this->boardAccess($request, $board);
        $task->delete();

        return back();
    }

    private function validated(Request $request, bool $partial = false): array
    {
        return $request->validate([
            'title' => [$partial ? 'sometimes' : 'required', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:10000'],
            'priority' => ['sometimes', 'in:low,normal,high,urgent'],
            'assignee_id' => ['nullable', 'integer', 'exists:project_members,id'],
            'starts_on' => ['nullable', 'date'],
            'due_on' => ['nullable', 'date'],
            'progress' => ['sometimes', 'integer', 'min:0', 'max:100'],
            'points' => ['nullable', 'integer', 'min:0', 'max:100'],
            'is_milestone' => ['sometimes', 'boolean'],
            'on_gantt' => ['sometimes', 'boolean'],
            'sprint_id' => ['nullable', 'integer'],
            'phase_id' => ['nullable', 'integer'],
            'board_column_id' => ['sometimes', 'integer'],
        ]);
    }
}
