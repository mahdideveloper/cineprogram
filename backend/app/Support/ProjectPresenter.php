<?php

namespace App\Support;

use App\Models\Project;
use App\Models\User;
use App\Services\Projects\ProjectGate;

/** Builds the "project" prop every project page gets: navigation and the viewer's rights. */
class ProjectPresenter
{
    public static function nav(Project $project, User $user): array
    {
        $gate = app(ProjectGate::class);
        $visible = $gate->visibleUnitIds($user, $project);
        $memberships = $gate->memberships($user, $project);

        return [
            'id' => $project->id,
            'title' => $project->title,
            'type' => $project->type,
            'stage' => $project->stage,
            'cover_url' => $project->cover_url,
            'units' => $project->units()->where('is_active', true)->whereIn('id', $visible)->get(['id', 'key', 'title', 'color', 'icon', 'stages', 'creative'])
                ->map(fn ($u) => $u->only('id', 'key', 'title', 'color', 'icon', 'stages', 'creative'))->values(),
            'me' => $memberships->map(fn ($m) => ['member_id' => $m->id, 'unit_id' => $m->unit_id, 'access_role' => $m->access_role, 'level' => $m->level, 'role' => ProjectAccess::LABELS[$m->access_role] ?? $m->access_role])->values(),
            'can' => [
                'manage' => $gate->canManage($user, $project) || $user->is_super_admin,
                'finance' => $gate->canSeeFinance($user, $project) || $user->is_super_admin,
                'call_all' => $gate->canSetCallTimesForAll($user, $project),
                'schedule' => $gate->hasRole($user, $project, [ProjectAccess::PRODUCER, ProjectAccess::PRODUCTION_MANAGER, ProjectAccess::PLANNER, ProjectAccess::DIRECTOR]),
                'lead' => $memberships->contains(fn ($m) => $m->level <= 2) || $gate->canManage($user, $project),
            ],
        ];
    }
}
