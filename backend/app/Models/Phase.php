<?php

namespace App\Models;

use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class Phase extends Model
{
    use BelongsToTenant;

    protected $fillable = ['tenant_id', 'project_id', 'key', 'title', 'starts_on', 'ends_on', 'sort'];

    protected function casts(): array
    {
        return ['starts_on' => 'date', 'ends_on' => 'date'];
    }
}
