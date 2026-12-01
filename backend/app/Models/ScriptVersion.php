<?php

namespace App\Models;

use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use App\Models\Concerns\HasProjectExtras;

class ScriptVersion extends Model
{
    use BelongsToTenant, HasProjectExtras;

    protected $fillable = ['tenant_id', 'project_id', 'label', 'revision_color', 'content', 'media_id', 'change_notes', 'is_locked', 'created_by'];

    protected function casts(): array
    {
        return ['is_locked' => 'boolean'];
    }

    public function project(): BelongsTo { return $this->belongsTo(Project::class); }
    public function file(): BelongsTo { return $this->belongsTo(Media::class, 'media_id'); }
    public function author(): BelongsTo { return $this->belongsTo(ProjectMember::class, 'created_by'); }
}
