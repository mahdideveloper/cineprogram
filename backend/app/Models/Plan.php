<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;

class Plan extends Model
{
    protected $fillable = ['key', 'title', 'tagline', 'price_monthly', 'price_yearly', 'trial_days', 'limits', 'modules', 'features', 'is_public', 'is_highlighted', 'sort'];

    protected function casts(): array
    {
        return ['limits' => 'array', 'modules' => 'array', 'features' => 'array', 'is_public' => 'boolean', 'is_highlighted' => 'boolean'];
    }

    public function limit(string $key): ?int { $v = $this->limits[$key] ?? null; return $v === null ? null : (int) $v; }
    public function hasModule(string $key): bool { return in_array($key, $this->modules ?? [], true); }
    public function price(string $cycle): int { return (int) ($cycle === 'yearly' ? $this->price_yearly : $this->price_monthly); }
}
