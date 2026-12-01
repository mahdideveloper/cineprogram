<?php

namespace App\Models;

use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Project extends Model
{
    use BelongsToTenant, LogsActivity, SoftDeletes;

    protected $fillable = ['tenant_id', 'title', 'type', 'logline', 'stage', 'starts_on', 'ends_on', 'producer_id', 'cover_path', 'settings'];

    protected function casts(): array
    {
        return ['settings' => 'array', 'starts_on' => 'date', 'ends_on' => 'date'];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logFillable()->logOnlyDirty();
    }

    /** A project setting, falling back to the platform default. */
    public function setting(string $key): mixed
    {
        return data_get($this->settings, $key, config('cineprogram.project_defaults.'.$key));
    }

    public function producer(): BelongsTo { return $this->belongsTo(User::class, 'producer_id'); }
    public function phases(): HasMany { return $this->hasMany(Phase::class)->orderBy('sort'); }
    public function units(): HasMany { return $this->hasMany(Unit::class)->orderBy('sort'); }
    public function members(): HasMany { return $this->hasMany(ProjectMember::class); }
    public function roles(): HasMany { return $this->hasMany(ProjectRole::class); }
    public function requestTypes(): HasMany { return $this->hasMany(RequestType::class); }
    public function approvals(): HasMany { return $this->hasMany(Approval::class); }

    /** The current user's memberships in this project (one per unit). */
    public function membershipsOf(User $user)
    {
        return $this->members()->where('user_id', $user->id)->get();
    }

    public function primaryMembershipOf(User $user): ?ProjectMember
    {
        return $this->members()->where('user_id', $user->id)->orderBy('level')->orderBy('id')->first();
    }
}
