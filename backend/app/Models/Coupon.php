<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;

class Coupon extends Model
{
    protected $fillable = ['code', 'percent', 'amount', 'max_uses', 'used', 'expires_on', 'is_active'];

    protected function casts(): array
    {
        return ['expires_on' => 'date', 'is_active' => 'boolean'];
    }

    public function isUsable(): bool { return $this->is_active && (! $this->expires_on || $this->expires_on->endOfDay()->isFuture()) && (! $this->max_uses || $this->used < $this->max_uses); }
    public function discountFor(int $amount): int { return min($amount, $this->percent ? intdiv($amount * $this->percent, 100) : (int) $this->amount); }
}
