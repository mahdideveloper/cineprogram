<?php

namespace App\Models;

use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Unit extends Model
{
    use BelongsToTenant;

    protected $fillable = ['tenant_id', 'project_id', 'key', 'title', 'color', 'icon', 'creative', 'stages', 'modules', 'is_active', 'sort'];

    protected function casts(): array
    {
        return ['stages' => 'array', 'modules' => 'array', 'creative' => 'boolean', 'is_active' => 'boolean'];
    }

    public function project(): BelongsTo { return $this->belongsTo(Project::class); }
    public function subGroups(): HasMany { return $this->hasMany(SubGroup::class)->orderBy('sort'); }
    public function members(): HasMany { return $this->hasMany(ProjectMember::class); }
    public function roles(): HasMany { return $this->hasMany(ProjectRole::class); }

    public function head(): ?ProjectMember
    {
        return $this->members()->where('level', 1)->orderBy('id')->first();
    }

    public function hasModule(string $module): bool
    {
        return in_array($module, $this->modules ?? [], true);
    }
}
