<?php

namespace App\Models;

use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use App\Models\Concerns\HasProjectExtras;

class Ticket extends Model
{
    use BelongsToTenant, HasProjectExtras;

    protected $fillable = ['tenant_id', 'project_id', 'unit_id', 'target_unit_id', 'author_id', 'assignee_id', 'title', 'body', 'priority', 'status', 'resolved_at'];

    protected function casts(): array
    {
        return ['resolved_at' => 'datetime'];
    }

    public function project(): BelongsTo { return $this->belongsTo(Project::class); }
    public function unit(): BelongsTo { return $this->belongsTo(Unit::class); }
    public function targetUnit(): BelongsTo { return $this->belongsTo(Unit::class, "target_unit_id"); }
    public function author(): BelongsTo { return $this->belongsTo(ProjectMember::class, "author_id"); }
    public function assignee(): BelongsTo { return $this->belongsTo(ProjectMember::class, "assignee_id"); }
    public function messages(): HasMany { return $this->hasMany(TicketMessage::class)->oldest(); }
}
