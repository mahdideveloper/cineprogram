<?php

namespace App\Models;

use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Approval extends Model
{
    use BelongsToTenant;

    protected $fillable = ['tenant_id', 'project_id', 'approvable_type', 'approvable_id', 'request_type_id', 'requester_id', 'title', 'status', 'urgent', 'resolved_at'];

    protected function casts(): array
    {
        return ['urgent' => 'boolean', 'resolved_at' => 'datetime'];
    }

    public function approvable(): MorphTo
    {
        return $this->morphTo();
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(ProjectMember::class, 'requester_id');
    }

    public function requestType(): BelongsTo
    {
        return $this->belongsTo(RequestType::class);
    }

    public function steps(): HasMany
    {
        return $this->hasMany(ApprovalStep::class)->orderBy('sequence');
    }

    public function currentStep(): ?ApprovalStep
    {
        return $this->steps()->where('status', 'pending')->first();
    }
}
