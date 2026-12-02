<?php

use App\Models\Conversation;
use App\Models\ConversationMember;
use App\Models\ProjectMember;
use App\Models\ShootDay;
use App\Support\ProjectAccess;
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('App.Models.User.{id}', fn ($user, $id) => (int) $user->id === (int) $id);

Broadcast::channel('conversation.{id}', function ($user, $id) {
    $c = Conversation::withoutGlobalScopes()->find($id);
    if (! $c) {
        return false;
    }
    $memberIds = ProjectMember::withoutGlobalScopes()->where('project_id', $c->project_id)->where('user_id', $user->id)->pluck('id');

    return ConversationMember::where('conversation_id', $c->id)->whereIn('member_id', $memberIds)->exists();
});

// Live map of call times for a shoot day: planners, producers and unit heads.
Broadcast::channel('shoot-day.{id}', function ($user, $id) {
    $day = ShootDay::withoutGlobalScopes()->find($id);

    return $day && ProjectMember::withoutGlobalScopes()->where('project_id', $day->project_id)->where('user_id', $user->id)->where(fn ($q) => $q->where('level', 1)->orWhereIn('access_role', ProjectAccess::CALL_TIME_ALL))->exists();
});
