<?php

namespace App\Models;

use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use App\Models\Concerns\IsLinkTarget;

class CastMember extends Model
{
    use BelongsToTenant, IsLinkTarget;

    protected $fillable = ['tenant_id', 'project_id', 'member_id', 'name', 'character_name', 'category', 'status', 'notes', 'availability'];

    protected function casts(): array
    {
        return ['availability' => 'array'];
    }

    public function project(): BelongsTo { return $this->belongsTo(Project::class); }
    public function member(): BelongsTo { return $this->belongsTo(ProjectMember::class, "member_id"); }
    public function scenes(): BelongsToMany { return $this->belongsToMany(Scene::class, "scene_cast"); }
}
