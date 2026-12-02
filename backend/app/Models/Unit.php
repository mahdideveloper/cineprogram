<?php

namespace App\Models;

use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Unit extends Model
{
    use BelongsToTenant;

    protected $fillable = ['tenant_id', 'project_id', 'key', 'title', 'color', 'icon', 'creative', 'stages', 'modules', 'is_active', 'sort'];

    protected function casts(): array
    {
        return ['stages' => 'array', 'modules' => 'array', 'creative' => 'boolean', 'is_active' => 'boolean'];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function subGroups(): HasMany
    {
        return $this->hasMany(SubGroup::class)->orderBy('sort');
    }

    public function members(): HasMany
    {
        return $this->hasMany(ProjectMember::class);
    }

    public function roles(): HasMany
    {
        return $this->hasMany(ProjectRole::class);
    }

    public function reports(): HasMany
    {
        return $this->hasMany(Report::class);
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class);
    }

    public function incomingTickets(): HasMany
    {
        return $this->hasMany(Ticket::class, 'target_unit_id');
    }

    public function media(): HasMany
    {
        return $this->hasMany(Media::class);
    }

    public function boards(): HasMany
    {
        return $this->hasMany(Board::class);
    }

    public function conversation(): HasOne
    {
        return $this->hasOne(Conversation::class)->where('type', 'unit');
    }

    public function moduleRecords(): HasMany
    {
        return $this->hasMany(ModuleRecord::class);
    }

    public function head(): ?ProjectMember
    {
        return $this->members()->where('level', 1)->orderBy('id')->first();
    }

    public function hasModule(string $module): bool
    {
        return in_array($module, $this->modules ?? [], true);
    }
}
