<?php

namespace App\Models;

use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class CallTime extends Model
{
    use BelongsToTenant;

    protected $fillable = ['tenant_id', 'shoot_day_id', 'member_id', 'set_by', 'call_at', 'location_id', 'note', 'status', 'confirmed_at', 'problem', 'arrived_at', 'last_distance_m', 'eta_minutes', 'last_ping_at', 'gps_off_warned', 'escalated_at'];

    protected function casts(): array
    {
        return ['call_at' => 'datetime', 'confirmed_at' => 'datetime', 'arrived_at' => 'datetime', 'last_ping_at' => 'datetime', 'escalated_at' => 'datetime', 'gps_off_warned' => 'boolean'];
    }

    public function shootDay(): BelongsTo
    {
        return $this->belongsTo(ShootDay::class);
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(ProjectMember::class);
    }

    public function setter(): BelongsTo
    {
        return $this->belongsTo(ProjectMember::class, 'set_by');
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function pings(): HasMany
    {
        return $this->hasMany(LocationPing::class);
    }

    public function lastPing(): HasOne
    {
        return $this->hasOne(LocationPing::class)->latestOfMany('recorded_at');
    }

    public function reminders(): HasMany
    {
        return $this->hasMany(CallTimeReminder::class);
    }
}
