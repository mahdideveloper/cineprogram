<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Delivery extends Model
{
    protected $fillable = ['tenant_id', 'user_id', 'subject_type', 'subject_id', 'type', 'channel', 'status', 'provider_id', 'error', 'delivered_at', 'seen_at'];

    protected function casts(): array
    {
        return ['delivered_at' => 'datetime', 'seen_at' => 'datetime'];
    }

    public function subject(): MorphTo
    {
        return $this->morphTo();
    }
}
