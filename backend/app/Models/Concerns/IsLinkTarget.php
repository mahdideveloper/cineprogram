<?php

namespace App\Models\Concerns;

use App\Models\Linkable;
use App\Models\Media;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/** Film entities (location, scene, cast, shoot day) show everything linked to them. */
trait IsLinkTarget
{
    public function linkedFrom(): MorphMany
    {
        return $this->morphMany(Linkable::class, 'target');
    }

    public function media(): MorphMany
    {
        return $this->morphMany(Media::class, 'mediable');
    }
}
