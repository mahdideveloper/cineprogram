<?php

namespace App\Models;

use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use App\Models\Concerns\HasProjectExtras;

class ModuleRecord extends Model
{
    use BelongsToTenant, HasProjectExtras;

    protected $fillable = ['tenant_id', 'project_id', 'unit_id', 'module', 'type', 'title', 'status', 'data', 'created_by'];

    protected function casts(): array
    {
        return ['data' => 'array'];
    }

    public function project(): BelongsTo { return $this->belongsTo(Project::class); }
    public function unit(): BelongsTo { return $this->belongsTo(Unit::class); }
    public function author(): BelongsTo { return $this->belongsTo(ProjectMember::class, 'created_by'); }
}
