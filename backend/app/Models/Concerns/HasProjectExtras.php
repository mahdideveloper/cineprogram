<?php

namespace App\Models\Concerns;

use App\Models\Comment;
use App\Models\Linkable;
use App\Models\Media;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/** Media attachments, comments and links to film entities for activity models. */
trait HasProjectExtras
{
    public function media(): MorphMany
    {
        return $this->morphMany(Media::class, 'mediable');
    }

    public function comments(): MorphMany
    {
        return $this->morphMany(Comment::class, 'commentable')->latest();
    }

    public function links(): MorphMany
    {
        return $this->morphMany(Linkable::class, 'source');
    }

    /** @param array<int, array{type:string, id:int}> $targets */
    public function syncLinks(array $targets): void
    {
        $this->links()->delete();
        foreach ($targets as $t) {
            $this->links()->create(['tenant_id' => $this->tenant_id, 'target_type' => $t['type'], 'target_id' => $t['id']]);
        }
    }

    public function linkTo(Model $target): void
    {
        $this->links()->firstOrCreate(['target_type' => $target->getMorphClass(), 'target_id' => $target->getKey()], ['tenant_id' => $this->tenant_id]);
    }
}
