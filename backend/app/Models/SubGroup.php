<?php

namespace App\Models;

use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SubGroup extends Model
{
    use BelongsToTenant;

    protected $fillable = ['tenant_id', 'unit_id', 'parent_id', 'title', 'sort'];

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(SubGroup::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(SubGroup::class, 'parent_id');
    }

    public function members(): HasMany
    {
        return $this->hasMany(ProjectMember::class);
    }

    public function roles(): HasMany
    {
        return $this->hasMany(ProjectRole::class);
    }
}
