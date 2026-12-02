<?php

namespace App\Models;

use App\Support\ProjectAccess;
use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A person's seat in a project: unit, sub-group, film role, access role and level
 * (1 unit head, 2 sub-group head, 3 member). A user may hold one seat per unit.
 */
class ProjectMember extends Model
{
    use BelongsToTenant;

    protected $fillable = ['tenant_id', 'project_id', 'user_id', 'unit_id', 'sub_group_id', 'project_role_id', 'supervisor_id', 'access_role', 'level', 'title'];

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function subGroup(): BelongsTo
    {
        return $this->belongsTo(SubGroup::class);
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(ProjectRole::class, 'project_role_id');
    }

    public function supervisor(): BelongsTo
    {
        return $this->belongsTo(ProjectMember::class, 'supervisor_id');
    }

    public function is(...$roles): bool
    {
        return in_array($this->access_role, $roles, true);
    }

    public function seesAllUnits(): bool
    {
        return $this->is(...ProjectAccess::SEE_ALL);
    }

    /** Public card shown to other users: never phone or email. */
    public function card(): array
    {
        return [
            'member_id' => $this->id,
            'user_id' => $this->user_id,
            'name' => $this->user?->name,
            'avatar_url' => $this->user?->avatar_url,
            'title' => $this->title ?: $this->role?->title ?: ProjectAccess::LABELS[$this->access_role] ?? '',
            'unit' => $this->unit?->title,
            'unit_id' => $this->unit_id,
            'access_role' => $this->access_role,
            'level' => $this->level,
        ];
    }
}
