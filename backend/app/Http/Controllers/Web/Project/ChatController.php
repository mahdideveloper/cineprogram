<?php

namespace App\Http\Controllers\Web\Project;

use App\Events\MessagePosted;
use App\Models\Conversation;
use App\Models\ConversationMember;
use App\Models\Media;
use App\Models\Message;
use App\Models\Project;
use App\Models\Ticket;
use App\Services\Media\MediaService;
use App\Services\Messaging\ConversationService;
use App\Services\Notify\Notifier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Response;

class ChatController extends ProjectScopedController
{
    public function __construct(private ConversationService $chats) {}

    public static function card(Message $m): array
    {
        return [
            'id' => $m->id, 'kind' => $m->kind, 'body' => $m->trashed() ? null : $m->body, 'deleted' => $m->trashed(), 'pinned' => $m->pinned,
            'edited' => (bool) $m->edited_at, 'created_at' => $m->created_at, 'ticket_id' => $m->ticket_id, 'mentions' => $m->mentions ?? [],
            'sender' => $m->sender?->card(),
            'reply_to' => $m->replyTo ? ['id' => $m->replyTo->id, 'body' => mb_substr((string) $m->replyTo->body, 0, 90), 'sender' => $m->replyTo->sender?->user?->name] : null,
            'media' => $m->trashed() ? [] : $m->media->map(fn ($x) => MediaService::card($x)),
        ];
    }

    private function access(Request $request, Project $project, Conversation $c): ConversationMember
    {
        abort_unless($c->project_id === $project->id, 404);
        $seat = $this->chats->seat($request->user(), $c);
        abort_unless($seat, 403, 'عضو این گفتگو نیستید.');

        return $seat;
    }

    public function index(Request $request, Project $project, ?Conversation $conversation = null): Response
    {
        $this->view($project);
        // Make sure the viewer has seats in their project and unit groups.
        $this->gate()->memberships($request->user(), $project)->each(fn ($m) => $this->chats->syncMember($m));
        $list = $this->chats->listFor($request->user(), $project);
        $active = $conversation?->id ?? $request->integer('c') ?: ($list->first()['id'] ?? null);
        if ($active) {
            $this->access($request, $project, Conversation::findOrFail($active));
        }

        return $this->render($project, 'Chat/Index', [
            'conversations' => $list,
            'activeId' => $active,
            'directory' => $project->members()->with('user', 'unit', 'role')->get()->reject(fn ($m) => $m->user_id === $request->user()->id)->unique('user_id')->map->card()->values(),
        ]);
    }

    public function messages(Request $request, Project $project, Conversation $conversation): JsonResponse
    {
        $seat = $this->access($request, $project, $conversation);
        $q = $conversation->messages()->withTrashed()->with(['sender.user', 'sender.unit', 'sender.role', 'replyTo.sender.user', 'media'])->orderByDesc('id');
        if ($before = $request->integer('before')) {
            $q->where('id', '<', $before);
        }
        if ($after = $request->integer('after')) {
            $q->where('id', '>', $after);
        }
        $messages = $q->limit(50)->get()->reverse()->values();
        if ($messages->isNotEmpty() && $messages->last()->id > ($seat->last_read_message_id ?? 0)) {
            $seat->update(['last_read_message_id' => $messages->last()->id]);
        }

        return response()->json([
            'messages' => $messages->map(fn ($m) => self::card($m)),
            'pinned' => $conversation->messages()->where('pinned', true)->with('sender.user')->latest()->limit(5)->get()->map(fn ($m) => ['id' => $m->id, 'body' => mb_substr((string) $m->body, 0, 100), 'sender' => $m->sender?->user?->name]),
            'me' => $seat->member_id,
            'moderator' => $this->chats->isModerator($request->user(), $conversation),
            'muted_until' => $seat->muted_until?->isFuture() ? $seat->muted_until : null,
            'members' => $conversation->members()->with('member.user', 'member.unit', 'member.role')->get()->map(fn ($cm) => $cm->member?->card() + ['is_admin' => $cm->is_admin])->filter()->values(),
        ]);
    }

    public function send(Request $request, Project $project, Conversation $conversation, MediaService $media, Notifier $notifier): JsonResponse
    {
        $seat = $this->access($request, $project, $conversation);
        $this->writable();
        abort_if($seat->muted_until?->isFuture(), 423, 'ارسال پیام برای شما موقتاً بسته شده است.');
        $data = $request->validate([
            'body' => ['nullable', 'string', 'max:8000', 'required_without:files'],
            'reply_to_id' => ['nullable', 'integer'],
            'mentions' => ['nullable', 'array'],
            'mentions.*' => ['integer'],
            'files' => ['nullable', 'array', 'max:10'],
            'files.*' => MediaService::RULE,
            'voice' => ['nullable', 'boolean'],
        ]);
        $member = $seat->member;
        $files = $request->file('files') ?? [];
        $kind = 'text';
        if ($files) {
            $first = Media::kindFromMime($files[0]->getMimeType() ?? '');
            $kind = $request->boolean('voice') ? 'voice' : ($first === 'audio' ? 'voice' : $first);
        }

        $message = Message::create([
            'tenant_id' => $project->tenant_id, 'conversation_id' => $conversation->id, 'sender_id' => $member->id, 'kind' => $kind,
            'body' => $data['body'] ?? null, 'mentions' => $data['mentions'] ?? null,
            'reply_to_id' => isset($data['reply_to_id']) && $conversation->messages()->whereKey($data['reply_to_id'])->exists() ? $data['reply_to_id'] : null,
        ]);
        foreach ($files as $file) {
            $media->store($file, $project, $member, $message, $conversation->unit_id, false);
        }
        $conversation->update(['last_message_at' => now()]);
        $seat->update(['last_read_message_id' => $message->id]);

        $card = self::card($message->load(['sender.user', 'sender.unit', 'sender.role', 'replyTo.sender.user', 'media']));
        rescue(fn () => broadcast(new MessagePosted($conversation->id, $card))->toOthers(), report: false);

        // Push only where it matters: direct messages and @mentions.
        $title = $member->user->name.($conversation->type === 'direct' ? '' : ' در «'.$conversation->title.'»');
        $targets = $conversation->type === 'direct'
            ? $conversation->members()->where('member_id', '!=', $member->id)->with('member.user')->get()->pluck('member')
            : $project->members()->whereIn('id', $data['mentions'] ?? [])->with('user')->get();
        foreach ($targets->filter()->unique('user_id')->reject(fn ($m) => $m->user_id === $member->user_id) as $t) {
            $notifier->toMember($t, 'chat.message', $title, mb_substr((string) ($data['body'] ?? 'فایل'), 0, 120), ['conversation_id' => $conversation->id, 'project_id' => $project->id], ['push'], $message);
        }

        return response()->json(['message' => $card]);
    }

    public function update(Request $request, Project $project, Message $message): JsonResponse
    {
        $conversation = $message->conversation;
        $seat = $this->access($request, $project, $conversation);
        $moderator = $this->chats->isModerator($request->user(), $conversation);
        $data = $request->validate(['body' => ['sometimes', 'string', 'max:8000'], 'pinned' => ['sometimes', 'boolean']]);

        if (array_key_exists('body', $data)) {
            abort_unless($message->sender_id === $seat->member_id, 403);
            $message->update(['body' => $data['body'], 'edited_at' => now()]);
        }
        if (array_key_exists('pinned', $data)) {
            abort_unless($moderator, 403);
            $message->update(['pinned' => $data['pinned']]);
        }
        $card = self::card($message->fresh(['sender.user', 'sender.unit', 'sender.role', 'replyTo.sender.user', 'media']));
        rescue(fn () => broadcast(new MessagePosted($conversation->id, $card, 'updated'))->toOthers(), report: false);

        return response()->json(['message' => $card]);
    }

    public function destroy(Request $request, Project $project, Message $message): JsonResponse
    {
        $conversation = $message->conversation;
        $seat = $this->access($request, $project, $conversation);
        abort_unless($message->sender_id === $seat->member_id || $this->chats->isModerator($request->user(), $conversation), 403);
        $message->delete();
        $card = self::card($message->load(['sender.user', 'media']));
        rescue(fn () => broadcast(new MessagePosted($conversation->id, $card, 'deleted'))->toOthers(), report: false);

        return response()->json(['message' => $card]);
    }

    public function mute(Request $request, Project $project, Conversation $conversation): JsonResponse
    {
        $this->access($request, $project, $conversation);
        abort_unless($this->chats->isModerator($request->user(), $conversation), 403);
        $data = $request->validate(['member_id' => ['required', 'integer'], 'minutes' => ['required', 'integer', 'min:0', 'max:43200']]);
        $conversation->members()->where('member_id', $data['member_id'])->update(['muted_until' => $data['minutes'] ? now()->addMinutes($data['minutes']) : null]);

        return response()->json(['ok' => true]);
    }

    /** Turns a chat message into a ticket in one of the sender's units. */
    public function toTicket(Request $request, Project $project, Message $message): RedirectResponse
    {
        $seat = $this->access($request, $project, $message->conversation);
        $data = $request->validate(['title' => ['required', 'string', 'max:160'], 'target_unit_id' => ['nullable', 'integer'], 'priority' => ['required', 'in:low,normal,high,urgent']]);
        $me = $seat->member;
        $ticket = Ticket::create([
            'tenant_id' => $project->tenant_id, 'project_id' => $project->id, 'unit_id' => $message->conversation->unit_id ?? $me->unit_id,
            'target_unit_id' => $project->units()->find($data['target_unit_id'] ?? null)?->id, 'author_id' => $me->id,
            'title' => $data['title'], 'body' => $message->body, 'priority' => $data['priority'], 'status' => 'open',
        ]);
        $message->update(['ticket_id' => $ticket->id]);
        $message->media()->update(['mediable_type' => 'ticket', 'mediable_id' => $ticket->id]);

        return redirect()->route('tickets.show', [$project, $ticket])->with('success', 'پیام به تیکت تبدیل شد.');
    }

    public function direct(Request $request, Project $project, int $member): RedirectResponse
    {
        $this->view($project);
        $other = $project->members()->findOrFail($member);
        $c = $this->chats->direct($this->me($project), $other);

        return redirect()->route('chat.index', [$project, 'c' => $c->id]);
    }

    public function group(Request $request, Project $project): RedirectResponse
    {
        $this->view($project);
        $data = $request->validate(['title' => ['required', 'string', 'max:80'], 'member_ids' => ['required', 'array', 'min:1'], 'member_ids.*' => ['integer']]);
        $c = $this->chats->group($this->me($project), $data['title'], $project->members()->whereIn('id', $data['member_ids'])->get());

        return redirect()->route('chat.index', [$project, 'c' => $c->id]);
    }
}
