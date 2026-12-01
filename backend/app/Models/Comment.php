<?php

namespace App\Models;

use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;


class Comment extends Model
{
    use BelongsToTenant;

    protected $fillable = ['tenant_id', 'commentable_type', 'commentable_id', 'author_id', 'body', 'timecode_ms', 'mentions'];

    protected function casts(): array
    {
        return ['mentions' => 'array'];
    }

    public function commentable(): MorphTo { return $this->morphTo(); }
    public function author(): BelongsTo { return $this->belongsTo(ProjectMember::class, "author_id"); }
}
