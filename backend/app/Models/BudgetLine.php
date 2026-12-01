<?php

namespace App\Models;

use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;

class BudgetLine extends Model
{
    use BelongsToTenant;

    protected $fillable = ['tenant_id', 'project_id', 'unit_id', 'title', 'planned'];

    public function project(): BelongsTo { return $this->belongsTo(Project::class); }
    public function unit(): BelongsTo { return $this->belongsTo(Unit::class); }
    public function expenses(): HasMany { return $this->hasMany(Expense::class); }
}
