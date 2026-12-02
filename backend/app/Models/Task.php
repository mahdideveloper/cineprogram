<?php

namespace App\Models;

use App\Models\Concerns\HasProjectExtras;
use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Task extends Model
{
    use BelongsToTenant, HasProjectExtras;

    protected $fillable = ['tenant_id', 'project_id', 'unit_id', 'board_column_id', 'sprint_id', 'phase_id', 'assignee_id', 'created_by', 'title', 'description', 'starts_on', 'due_on', 'progress', 'points', 'is_milestone', 'on_gantt', 'priority', 'sort', 'completed_at'];

    protected function casts(): array
    {
        return ['starts_on' => 'date', 'due_on' => 'date', 'completed_at' => 'datetime', 'is_milestone' => 'boolean', 'on_gantt' => 'boolean'];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function column(): BelongsTo
    {
        return $this->belongsTo(BoardColumn::class, 'board_column_id');
    }

    public function sprint(): BelongsTo
    {
        return $this->belongsTo(Sprint::class);
    }

    public function phase(): BelongsTo
    {
        return $this->belongsTo(Phase::class);
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(ProjectMember::class, 'assignee_id');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(ProjectMember::class, 'created_by');
    }

    public function dependsOn(): BelongsToMany
    {
        return $this->belongsToMany(Task::class, 'task_dependencies', 'task_id', 'depends_on_id');
    }
}
