<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Tenant extends Model
{
    protected $fillable = ['name', 'slug', 'owner_id', 'custom_domain', 'contract_starts_at', 'contract_ends_at', 'status', 'settings'];

    protected function casts(): array
    {
        return [
            'settings' => 'array',
            'contract_starts_at' => 'date',
            'contract_ends_at' => 'date',
        ];
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class)->withPivot('role')->withTimestamps();
    }

    public function projects(): HasMany
    {
        return $this->hasMany(Project::class);
    }

    public function subscription(): HasOne
    {
        return $this->hasOne(Subscription::class)->latestOfMany();
    }

    public function isReadOnly(): bool
    {
        return in_array($this->status, ['read_only', 'expired', 'archived'], true);
    }

    public function contractEnded(): bool
    {
        return $this->contract_ends_at !== null && $this->contract_ends_at->endOfDay()->isPast();
    }
}
