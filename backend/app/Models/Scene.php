<?php

namespace App\Models;

use App\Models\Concerns\IsLinkTarget;
use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Scene extends Model
{
    use BelongsToTenant, IsLinkTarget;

    protected $fillable = ['tenant_id', 'project_id', 'number', 'heading', 'int_ext', 'day_night', 'location_id', 'pages', 'synopsis', 'status', 'sort'];

    protected function casts(): array
    {
        return ['pages' => 'float'];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function cast(): BelongsToMany
    {
        return $this->belongsToMany(CastMember::class, 'scene_cast');
    }

    public function elements(): HasMany
    {
        return $this->hasMany(BreakdownElement::class);
    }

    public function strips(): HasMany
    {
        return $this->hasMany(Strip::class);
    }
}
