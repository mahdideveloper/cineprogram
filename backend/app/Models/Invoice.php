<?php

namespace App\Models;

use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;

class Invoice extends Model
{
    use BelongsToTenant;

    protected $fillable = ['tenant_id', 'plan_id', 'coupon_id', 'number', 'cycle', 'kind', 'subtotal', 'discount', 'credit', 'total', 'status', 'paid_at'];

    protected function casts(): array
    {
        return ['paid_at' => 'datetime'];
    }

    public function plan(): BelongsTo { return $this->belongsTo(Plan::class); }
    public function coupon(): BelongsTo { return $this->belongsTo(Coupon::class); }
    public function payments(): HasMany { return $this->hasMany(Payment::class); }
}
