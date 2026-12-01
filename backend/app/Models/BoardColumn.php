<?php

namespace App\Models;

use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;

class BoardColumn extends Model
{
    use BelongsToTenant;

    protected $fillable = ['tenant_id', 'board_id', 'title', 'key', 'sort'];

    public function board(): BelongsTo { return $this->belongsTo(Board::class); }
    public function tasks(): HasMany { return $this->hasMany(Task::class)->orderBy('sort'); }
}
