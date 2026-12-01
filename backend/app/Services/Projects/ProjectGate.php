<?php

namespace App\Services\Projects;

use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\Unit;
use App\Models\User;
use App\Support\ProjectAccess;
use Illuminate\Support\Collection;

/**
 * Central access rules (spec section 8). Policies and controllers call this so
 * the matrix lives in one place.
 */
class ProjectGate
{
    /** @var array<string, Collection<int, ProjectMember>> */
    private array $cache = [];

    /** @return Collection<int, ProjectMember> */
    public function memberships(User $user, Project $project): Collection
    {
        $key = $user->id.':'.$project->id;

        return $this->cache[$key] ??= $project->members()->where('user_id', $user->id)->get();
    }

    public function forget(): void
    {
        $this->cache = [];
    }

    public function isMember(User $user, Project $project): bool
    {
        return $user->is_super_admin || $this->memberships($user, $project)->isNotEmpty();
    }

    public function hasRole(User $user, Project $project, array $roles): bool
    {
        return $this->memberships($user, $project)->contains(fn ($m) => in_array($m->access_role, $roles, true));
    }

    public function canManage(User $user, Project $project): bool
    {
        return $this->hasRole($user, $project, ProjectAccess::MANAGE);
    }

    public function canSeeFinance(User $user, Project $project): bool
    {
        return $this->hasRole($user, $project, ProjectAccess::FINANCE);
    }

    /** Unit ids the user may open. */
    public function visibleUnitIds(User $user, Project $project): array
    {
        $memberships = $this->memberships($user, $project);
        if ($memberships->contains(fn ($m) => $m->seesAllUnits())) {
            return $project->units()->pluck('id')->all();
        }

        $ids = $memberships->pluck('unit_id')->filter()->all();
        if ($memberships->contains(fn ($m) => $m->access_role === ProjectAccess::DIRECTOR)) {
            $ids = array_merge($ids, $project->units()->where('creative', true)->pluck('id')->all());
        }

        return array_values(array_unique($ids));
    }

    public function canViewUnit(User $user, Unit $unit): bool
    {
        return in_array($unit->id, $this->visibleUnitIds($user, $unit->project), true);
    }

    /** Unit heads manage their own unit (sub-groups, roles, members). */
    public function canManageUnit(User $user, Unit $unit): bool
    {
        if ($this->canManage($user, $unit->project)) {
            return true;
        }

        return $this->memberships($user, $unit->project)->contains(fn ($m) => $m->unit_id === $unit->id && $m->level === 1);
    }

    public function canSetCallTimesForAll(User $user, Project $project): bool
    {
        return $this->hasRole($user, $project, ProjectAccess::CALL_TIME_ALL);
    }

    public function membershipForUnit(User $user, Project $project, ?int $unitId): ?ProjectMember
    {
        $memberships = $this->memberships($user, $project);

        return $memberships->firstWhere('unit_id', $unitId) ?? $memberships->sortBy('level')->first();
    }
}
