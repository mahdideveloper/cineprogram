<?php

namespace App\Models;

use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use App\Models\Concerns\HasProjectExtras;

class Location extends Model
{
    use BelongsToTenant, HasProjectExtras;

    protected $fillable = ['tenant_id', 'project_id', 'created_by', 'title', 'address', 'lat', 'lng', 'notes', 'permit_status', 'rent_cost', 'status'];

    protected function casts(): array
    {
        return ['lat' => 'float', 'lng' => 'float'];
    }

    public function linkedFrom(): \Illuminate\Database\Eloquent\Relations\MorphMany { return $this->morphMany(Linkable::class, "target"); }
    public function creator(): BelongsTo { return $this->belongsTo(ProjectMember::class, "created_by"); }
    public function scenes(): HasMany { return $this->hasMany(Scene::class); }
}
