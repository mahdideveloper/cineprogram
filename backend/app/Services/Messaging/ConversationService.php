<?php

namespace App\Services\Messaging;

use App\Models\Conversation;
use App\Models\ConversationMember;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\Unit;
use App\Models\User;
use App\Support\ProjectAccess;
use Illuminate\Support\Collection;

/**
 * Telegram-like messenger: one open project group, a group per unit, cross-unit
 * groups and direct messages. Membership is tracked per project member so users
 * only ever see each other's name, avatar, role and unit.
 */
class ConversationService
{
    public function projectConversation(Project $project): Conversation
    {
        $c = Conversation::firstOrCreate(['project_id' => $project->id, 'type' => 'project'], ['tenant_id' => $project->tenant_id, 'title' => 'گروه همه‌ی عوامل «'.$project->title.'»']);
        if ($c->wasRecentlyCreated) {
            $project->members()->get()->each(fn ($m) => $this->join($c, $m, $m->is(...ProjectAccess::MANAGE)));
        }

        return $c;
    }

    public function unitConversation(Unit $unit): Conversation
    {
        $c = Conversation::firstOrCreate(['project_id' => $unit->project_id, 'unit_id' => $unit->id, 'type' => 'unit'], ['tenant_id' => $unit->tenant_id, 'title' => $unit->title]);
        if ($c->wasRecentlyCreated) {
            $unit->members()->get()->each(fn ($m) => $this->join($c, $m, $m->level === 1));
        }

        return $c;
    }

    public function syncMember(ProjectMember $member): void
    {
        $this->join($this->projectConversation($member->project), $member, $member->is(...ProjectAccess::MANAGE));
        if ($member->unit) {
            $this->join($this->unitConversation($member->unit), $member, $member->level === 1);
        }
    }

    public function join(Conversation $c, ProjectMember $member, bool $admin = false): void
    {
        // One seat per user in a conversation, whichever unit membership they joined with.
        $existing = ConversationMember::where('conversation_id', $c->id)->whereIn('member_id', ProjectMember::where('project_id', $c->project_id)->where('user_id', $member->user_id)->pluck('id'))->first();
        if (! $existing) {
            ConversationMember::create(['conversation_id' => $c->id, 'member_id' => $member->id, 'is_admin' => $admin]);
        } elseif ($admin && ! $existing->is_admin) {
            $existing->update(['is_admin' => true]);
        }
    }

    public function direct(ProjectMember $a, ProjectMember $b): Conversation
    {
        $aIds = $this->userMemberIds($a);
        $bIds = $this->userMemberIds($b);
        $existing = Conversation::where('project_id', $a->project_id)->where('type', 'direct')
            ->whereHas('members', fn ($q) => $q->whereIn('member_id', $aIds))
            ->whereHas('members', fn ($q) => $q->whereIn('member_id', $bIds))->first();
        if ($existing) {
            return $existing;
        }
        $c = Conversation::create(['tenant_id' => $a->tenant_id, 'project_id' => $a->project_id, 'type' => 'direct', 'created_by' => $a->id]);
        $this->join($c, $a);
        $this->join($c, $b);

        return $c;
    }

    public function group(ProjectMember $creator, string $title, Collection $members): Conversation
    {
        $c = Conversation::create(['tenant_id' => $creator->tenant_id, 'project_id' => $creator->project_id, 'type' => 'cross_unit', 'title' => $title, 'created_by' => $creator->id]);
        $this->join($c, $creator, true);
        $members->each(fn ($m) => $this->join($c, $m));

        return $c;
    }

    /** The viewer's seat in the conversation, if any. Project managers may read every group (not DMs). */
    public function seat(User $user, Conversation $c): ?ConversationMember
    {
        return ConversationMember::where('conversation_id', $c->id)->whereIn('member_id', ProjectMember::where('project_id', $c->project_id)->where('user_id', $user->id)->pluck('id'))->first();
    }

    public function isModerator(User $user, Conversation $c): bool
    {
        if ($this->seat($user, $c)?->is_admin) {
            return true;
        }

        return ProjectMember::where('project_id', $c->project_id)->where('user_id', $user->id)->whereIn('access_role', ProjectAccess::MANAGE)->exists();
    }

    /** @return array<int, int> */
    private function userMemberIds(ProjectMember $m): array
    {
        return ProjectMember::where('project_id', $m->project_id)->where('user_id', $m->user_id)->pluck('id')->all();
    }

    public function listFor(User $user, Project $project): Collection
    {
        $memberIds = ProjectMember::where('project_id', $project->id)->where('user_id', $user->id)->pluck('id');
        $seats = ConversationMember::with(['conversation.unit:id,title,color', 'conversation.members.member.user'])->whereIn('member_id', $memberIds)->get();

        return $seats->map(function (ConversationMember $seat) use ($user) {
            $c = $seat->conversation;
            $last = $c->messages()->with('sender.user')->latest('id')->first();
            $other = $c->type === 'direct' ? $c->members->first(fn ($cm) => $cm->member?->user_id !== $user->id)?->member : null;

            return [
                'id' => $c->id, 'type' => $c->type,
                'title' => $other ? $other->user?->name : $c->title,
                'subtitle' => $other ? $other->card()['title'].' · '.$other->card()['unit'] : ($c->type === 'unit' ? 'گروه واحد' : ($c->type === 'project' ? 'گروه پروژه' : 'گروه بین‌واحدی')),
                'avatar' => $other?->card(), 'color' => $c->unit?->color,
                'members_count' => $c->members->count(),
                'last' => $last ? ['body' => $last->kind === 'text' ? mb_substr((string) $last->body, 0, 80) : '📎 فایل', 'sender' => $last->sender?->user?->name, 'at' => $last->created_at] : null,
                'unread' => $c->messages()->where('id', '>', $seat->last_read_message_id ?? 0)->whereNotIn('sender_id', $seat->member ? ProjectMember::where('project_id', $c->project_id)->where('user_id', $user->id)->pluck('id') : [])->count(),
                'muted' => $seat->muted_until?->isFuture() ?? false,
            ];
        })->sortByDesc(fn ($c) => $c['last']['at'] ?? '0')->values();
    }
}
