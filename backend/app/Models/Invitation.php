<?php

namespace App\Models;

use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Invitation extends Model
{
    use BelongsToTenant;

    protected $fillable = ['tenant_id', 'project_id', 'phone', 'name', 'unit_id', 'sub_group_id', 'project_role_id', 'access_role', 'token', 'invited_by', 'accepted_at'];

    protected $hidden = ['phone'];

    protected function casts(): array
    {
        return ['accepted_at' => 'datetime'];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }
}
