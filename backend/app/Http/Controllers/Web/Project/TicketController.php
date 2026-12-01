<?php

namespace App\Http\Controllers\Web\Project;

use App\Models\Media;
use App\Models\Project;
use App\Models\Ticket;
use App\Models\TicketMessage;
use App\Models\Unit;
use App\Services\Media\MediaService;
use App\Services\Notify\Notifier;
use App\Support\LinkResolver;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Response;

class TicketController extends ProjectScopedController
{
    public static function card(Ticket $t): array
    {
        return [
            'id' => $t->id, 'title' => $t->title, 'body' => $t->body, 'priority' => $t->priority, 'status' => $t->status, 'created_at' => $t->created_at,
            'unit' => $t->unit?->only('id', 'title', 'color'), 'target_unit' => $t->targetUnit?->only('id', 'title', 'color'),
            'author' => $t->author?->card(), 'assignee' => $t->assignee?->card(), 'messages_count' => $t->messages_count ?? 0,
        ];
    }

    private function canSee(Request $request, Ticket $t): void
    {
        $user = $request->user();
        $ids = $this->gate()->visibleUnitIds($user, $t->project);
        abort_unless($user->is_super_admin || in_array($t->unit_id, $ids, true) || in_array($t->target_unit_id, $ids, true), 403);
    }

    public function store(Request $request, Project $project, Unit $unit, MediaService $media, Notifier $notifier): RedirectResponse
    {
        abort_unless($unit->project_id === $project->id, 404);
        $this->viewUnit($unit);
        $this->writable();
        $data = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'body' => ['nullable', 'string', 'max:20000'],
            'priority' => ['required', 'in:low,normal,high,urgent'],
            'target_unit_id' => ['nullable', 'integer'],
            'assignee_id' => ['nullable', 'integer'],
            'files' => ['nullable', 'array', 'max:20'],
            'files.*' => MediaService::RULE,
            'links' => ['nullable', 'array'],
            'links.*.type' => ['required', 'in:location,scene,cast,shoot_day'],
            'links.*.id' => ['required', 'integer'],
        ]);
        $me = $this->me($project, $unit->id);
        $target = isset($data['target_unit_id']) ? $project->units()->find($data['target_unit_id']) : null;
        $assignee = isset($data['assignee_id']) ? $project->members()->find($data['assignee_id']) : null;

        $ticket = Ticket::create([
            'tenant_id' => $project->tenant_id, 'project_id' => $project->id, 'unit_id' => $unit->id, 'target_unit_id' => $target?->id,
            'author_id' => $me->id, 'assignee_id' => $assignee?->id, 'title' => $data['title'], 'body' => $data['body'] ?? null,
            'priority' => $data['priority'], 'status' => 'open',
        ]);
        $media->storeMany($request->file('files'), $project, $me, $ticket, $unit->id);
        $ticket->syncLinks(LinkResolver::valid($project, $data['links'] ?? []));

        $notify = collect([$assignee, $target?->head()])->filter()->unique('id');
        foreach ($notify as $m) {
            $notifier->toMember($m, 'ticket.new', ($data['priority'] === 'urgent' ? 'تیکت فوری: ' : 'تیکت جدید: ').$ticket->title, $unit->title, ['ticket_id' => $ticket->id, 'project_id' => $project->id], $data['priority'] === 'urgent' ? ['in_app', 'push', 'sms'] : null, $ticket);
        }

        return back()->with('success', 'تیکت ثبت شد.');
    }

    public function show(Request $request, Project $project, Ticket $ticket): Response
    {
        abort_unless($ticket->project_id === $project->id, 404);
        $this->canSee($request, $ticket);
        $ticket->load(['author.user', 'assignee.user', 'unit', 'targetUnit', 'messages.author.user', 'media', 'links']);

        return $this->render($project, 'Tickets/Show', [
            'ticket' => self::card($ticket) + [
                'media' => $ticket->media->map(fn (Media $m) => MediaService::card($m)),
                'links' => LinkResolver::describe($ticket->links),
                'messages' => $ticket->messages->map(fn (TicketMessage $m) => ['id' => $m->id, 'body' => $m->body, 'created_at' => $m->created_at, 'author' => $m->author?->card()]),
            ],
            'assignees' => $project->members()->whereIn('unit_id', array_filter([$ticket->unit_id, $ticket->target_unit_id]))->with('user')->get()->map->card(),
        ]);
    }

    public function reply(Request $request, Project $project, Ticket $ticket, Notifier $notifier): RedirectResponse
    {
        abort_unless($ticket->project_id === $project->id, 404);
        $this->canSee($request, $ticket);
        $data = $request->validate(['body' => ['required', 'string', 'max:10000']]);
        $me = $this->me($project, $ticket->target_unit_id ?? $ticket->unit_id);
        $ticket->messages()->create(['tenant_id' => $ticket->tenant_id, 'author_id' => $me->id, 'body' => $data['body']]);
        if ($ticket->status === 'open' && $me->id !== $ticket->author_id) {
            $ticket->update(['status' => 'in_progress']);
        }
        foreach (collect([$ticket->author, $ticket->assignee])->filter()->unique('id')->reject(fn ($m) => $m->user_id === $me->user_id) as $m) {
            $notifier->toMember($m, 'ticket.reply', 'پاسخ تازه در تیکت «'.$ticket->title.'»', mb_substr($data['body'], 0, 120), ['ticket_id' => $ticket->id, 'project_id' => $project->id], null, $ticket);
        }

        return back();
    }

    public function update(Request $request, Project $project, Ticket $ticket): RedirectResponse
    {
        abort_unless($ticket->project_id === $project->id, 404);
        $this->canSee($request, $ticket);
        $data = $request->validate(['status' => ['sometimes', 'in:open,in_progress,resolved,closed'], 'assignee_id' => ['sometimes', 'nullable', 'integer'], 'priority' => ['sometimes', 'in:low,normal,high,urgent']]);
        if (array_key_exists('assignee_id', $data) && $data['assignee_id']) {
            abort_unless($project->members()->whereKey($data['assignee_id'])->exists(), 422);
        }
        if (($data['status'] ?? null) === 'resolved') {
            $data['resolved_at'] = now();
        }
        $ticket->update($data);

        return back()->with('success', 'تیکت به‌روز شد.');
    }
}
