<?php

namespace App\Models;

use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;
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

    public function producer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'producer_id');
    }

    public function phases(): HasMany
    {
        return $this->hasMany(Phase::class)->orderBy('sort');
    }

    public function units(): HasMany
    {
        return $this->hasMany(Unit::class)->orderBy('sort');
    }

    public function members(): HasMany
    {
        return $this->hasMany(ProjectMember::class);
    }

    public function roles(): HasMany
    {
        return $this->hasMany(ProjectRole::class);
    }

    public function requestTypes(): HasMany
    {
        return $this->hasMany(RequestType::class);
    }

    public function approvals(): HasMany
    {
        return $this->hasMany(Approval::class);
    }

    public function locations(): HasMany
    {
        return $this->hasMany(Location::class);
    }

    public function scenes(): HasMany
    {
        return $this->hasMany(Scene::class)->orderBy('sort');
    }

    public function castMembers(): HasMany
    {
        return $this->hasMany(CastMember::class);
    }

    public function shootDays(): HasMany
    {
        return $this->hasMany(ShootDay::class)->orderBy('date');
    }

    public function reports(): HasMany
    {
        return $this->hasMany(Report::class);
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class);
    }

    public function conversations(): HasMany
    {
        return $this->hasMany(Conversation::class);
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class);
    }

    public function sprints(): HasMany
    {
        return $this->hasMany(Sprint::class);
    }

    public function scriptVersions(): HasMany
    {
        return $this->hasMany(ScriptVersion::class)->latest();
    }

    public function budgetLines(): HasMany
    {
        return $this->hasMany(BudgetLine::class);
    }

    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class);
    }

    public function invitations(): HasMany
    {
        return $this->hasMany(Invitation::class);
    }

    public function getCoverUrlAttribute(): ?string
    {
        return $this->cover_path ? Storage::disk(config('cineprogram.avatar_disk'))->url($this->cover_path) : null;
    }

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
