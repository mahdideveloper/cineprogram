<?php

namespace App\Models;

use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProjectRole extends Model
{
    use BelongsToTenant;

    protected $fillable = ['tenant_id', 'project_id', 'unit_id', 'sub_group_id', 'title', 'level', 'sort'];
}
