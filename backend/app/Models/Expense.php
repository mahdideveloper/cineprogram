<?php

namespace App\Models;

use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use App\Models\Concerns\HasProjectExtras;

class Expense extends Model
{
    use BelongsToTenant, HasProjectExtras;

    protected $fillable = ['tenant_id', 'project_id', 'unit_id', 'budget_line_id', 'requested_by', 'kind', 'title', 'amount', 'status', 'spent_on'];

    protected function casts(): array
    {
        return ['spent_on' => 'date'];
    }

    public function project(): BelongsTo { return $this->belongsTo(Project::class); }
    public function unit(): BelongsTo { return $this->belongsTo(Unit::class); }
    public function line(): BelongsTo { return $this->belongsTo(BudgetLine::class, 'budget_line_id'); }
    public function requester(): BelongsTo { return $this->belongsTo(ProjectMember::class, 'requested_by'); }
    public function approval(): MorphOne { return $this->morphOne(Approval::class, 'approvable')->latestOfMany(); }
}
