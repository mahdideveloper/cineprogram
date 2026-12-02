<?php

namespace App\Models;

use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class RequestType extends Model
{
    use BelongsToTenant;

    protected $fillable = ['tenant_id', 'project_id', 'key', 'title', 'review_role', 'final_approver'];
}
