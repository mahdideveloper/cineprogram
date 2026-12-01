<?php

namespace App\Models;

use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;

class CallTimeReminder extends Model
{
    use BelongsToTenant;

    protected $fillable = ['tenant_id', 'call_time_id', 'offset_minutes', 'stage', 'channels', 'due_at', 'sent_at'];

    protected function casts(): array
    {
        return ['channels' => 'array', 'due_at' => 'datetime', 'sent_at' => 'datetime'];
    }

    public function callTime(): BelongsTo { return $this->belongsTo(CallTime::class); }
}
