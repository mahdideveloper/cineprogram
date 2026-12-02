<?php

namespace App\Models;

use App\Models\Concerns\IsLinkTarget;
use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class ShootDay extends Model
{
    use BelongsToTenant, IsLinkTarget;

    protected $fillable = ['tenant_id', 'project_id', 'date', 'day_number', 'location_id', 'general_call', 'wrap_estimate', 'notes', 'status', 'published_at'];

    protected function casts(): array
    {
        return ['date' => 'date', 'published_at' => 'datetime'];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function strips(): HasMany
    {
        return $this->hasMany(Strip::class)->orderBy('sort');
    }

    public function callTimes(): HasMany
    {
        return $this->hasMany(CallTime::class);
    }

    public function report(): HasOne
    {
        return $this->hasOne(DailyProductionReport::class);
    }
}
