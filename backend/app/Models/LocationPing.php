<?php

namespace App\Models;

use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;

class LocationPing extends Model
{
    use BelongsToTenant;

    protected $fillable = ['tenant_id', 'call_time_id', 'lat', 'lng', 'accuracy_m', 'speed_mps', 'recorded_at'];

    protected function casts(): array
    {
        return ['recorded_at' => 'datetime', 'lat' => 'float', 'lng' => 'float', 'speed_mps' => 'float'];
    }

    public function callTime(): BelongsTo { return $this->belongsTo(CallTime::class); }
}
