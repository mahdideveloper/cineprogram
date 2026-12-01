<?php

namespace App\Models;

use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;


class Linkable extends Model
{
    use BelongsToTenant;

    protected $fillable = ['tenant_id', 'source_type', 'source_id', 'target_type', 'target_id'];

    protected function casts(): array
    {
        return [];
    }

    public function source(): MorphTo { return $this->morphTo(); }
    public function target(): MorphTo { return $this->morphTo(); }
}
