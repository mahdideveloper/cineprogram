<?php

namespace App\Models;

use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class ProjectRole extends Model
{
    use BelongsToTenant;

    protected $fillable = ['tenant_id', 'project_id', 'unit_id', 'sub_group_id', 'title', 'level', 'sort'];
}
