<?php

namespace App\Models;

use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;

class BreakdownElement extends Model
{
    use BelongsToTenant;

    protected $fillable = ['tenant_id', 'scene_id', 'category', 'name', 'quantity', 'unit_id', 'status', 'notes'];

    public function scene(): BelongsTo { return $this->belongsTo(Scene::class); }
    public function unit(): BelongsTo { return $this->belongsTo(Unit::class); }
}
