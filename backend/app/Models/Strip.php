<?php

namespace App\Models;

use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;

class Strip extends Model
{
    use BelongsToTenant;

    protected $fillable = ['tenant_id', 'shoot_day_id', 'scene_id', 'sort', 'estimated_start', 'estimated_minutes'];

    public function shootDay(): BelongsTo { return $this->belongsTo(ShootDay::class); }
    public function scene(): BelongsTo { return $this->belongsTo(Scene::class); }
}
