<?php

namespace App\Models;

use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;

class DailyProductionReport extends Model
{
    use BelongsToTenant;

    protected $fillable = ['tenant_id', 'shoot_day_id', 'first_shot_at', 'wrap_at', 'pages_shot', 'setups', 'scenes_completed', 'scenes_partial', 'delays', 'incidents', 'notes', 'submitted_by'];

    protected function casts(): array
    {
        return ['scenes_completed' => 'array', 'scenes_partial' => 'array', 'pages_shot' => 'float'];
    }

    public function shootDay(): BelongsTo { return $this->belongsTo(ShootDay::class); }
    public function submitter(): BelongsTo { return $this->belongsTo(ProjectMember::class, 'submitted_by'); }
}
