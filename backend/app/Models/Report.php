<?php

namespace App\Models;

use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use App\Models\Concerns\HasProjectExtras;

class Report extends Model
{
    use BelongsToTenant, HasProjectExtras;

    protected $fillable = ['tenant_id', 'project_id', 'unit_id', 'author_id', 'kind', 'title', 'body', 'progress', 'urgent', 'status'];

    protected function casts(): array
    {
        return ['urgent' => 'boolean'];
    }

    public function project(): BelongsTo { return $this->belongsTo(Project::class); }
    public function unit(): BelongsTo { return $this->belongsTo(Unit::class); }
    public function author(): BelongsTo { return $this->belongsTo(ProjectMember::class, "author_id"); }
    public function approval(): \Illuminate\Database\Eloquent\Relations\MorphOne { return $this->morphOne(Approval::class, "approvable")->latestOfMany(); }
}
