<?php

namespace App\Services\Projects;

use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\ProjectRole;
use App\Models\Tenant;
use App\Models\User;
use App\Support\ProjectAccess;
use Illuminate\Support\Facades\DB;

/** Creates a project with the default phases, units, sub-groups, roles and request types. */
class ProjectTemplateService
{
    public const PHASES = [
        ['key' => 'pre', 'title' => 'پیش‌تولید'],
        ['key' => 'production', 'title' => 'تولید'],
        ['key' => 'post', 'title' => 'پس‌تولید'],
        ['key' => 'release', 'title' => 'پخش'],
    ];

    public const REQUEST_TYPES = [
        ['key' => 'expense', 'title' => 'هزینه و خرید', 'review_role' => ProjectAccess::PRODUCTION_MANAGER, 'final_approver' => ProjectAccess::PRODUCER],
        ['key' => 'contract', 'title' => 'قرارداد', 'review_role' => ProjectAccess::PRODUCTION_MANAGER, 'final_approver' => ProjectAccess::PRODUCER],
        ['key' => 'creative', 'title' => 'موضوع خلاقه', 'review_role' => ProjectAccess::DIRECTOR, 'final_approver' => ProjectAccess::DIRECTOR],
        ['key' => 'location', 'title' => 'لوکیشن', 'review_role' => ProjectAccess::DIRECTOR, 'final_approver' => ProjectAccess::PRODUCER],
        ['key' => 'logistics', 'title' => 'لجستیک و تدارکات', 'review_role' => ProjectAccess::PRODUCTION_MANAGER, 'final_approver' => ProjectAccess::PRODUCTION_MANAGER],
        ['key' => 'report', 'title' => 'گزارش', 'review_role' => ProjectAccess::DIRECTOR, 'final_approver' => ProjectAccess::DIRECTOR],
    ];

    public function create(Tenant $tenant, User $producer, array $data): Project
    {
        return DB::transaction(function () use ($tenant, $producer, $data) {
            $project = Project::create([
                'tenant_id' => $tenant->id,
                'title' => $data['title'],
                'type' => $data['type'] ?? 'feature',
                'logline' => $data['logline'] ?? null,
                'starts_on' => $data['starts_on'] ?? null,
                'ends_on' => $data['ends_on'] ?? null,
                'producer_id' => $producer->id,
                'settings' => config('cineprogram.project_defaults'),
            ]);

            foreach (self::PHASES as $i => $phase) {
                $project->phases()->create($phase + ['tenant_id' => $tenant->id, 'sort' => $i]);
            }
            foreach (self::REQUEST_TYPES as $type) {
                $project->requestTypes()->create($type + ['tenant_id' => $tenant->id]);
            }

            $this->applyUnits($project);

            $producing = $project->units()->where('key', 'producing')->first();
            ProjectMember::create([
                'tenant_id' => $tenant->id,
                'project_id' => $project->id,
                'user_id' => $producer->id,
                'unit_id' => $producing?->id,
                'project_role_id' => $producing?->roles()->where('level', 1)->value('id'),
                'access_role' => ProjectAccess::PRODUCER,
                'level' => 1,
                'title' => 'تهیه‌کننده',
            ]);

            return $project;
        });
    }

    public function applyUnits(Project $project): void
    {
        foreach (config('film_units') as $sort => $def) {
            $unit = $project->units()->create([
                'tenant_id' => $project->tenant_id,
                'key' => $def['key'],
                'title' => $def['title'],
                'color' => $def['color'],
                'icon' => $def['icon'],
                'creative' => $def['creative'],
                'stages' => $def['stages'],
                'modules' => config('unit_modules.by_unit.'.$def['key'], []),
                'sort' => $sort,
            ]);

            ProjectRole::create(['tenant_id' => $project->tenant_id, 'project_id' => $project->id, 'unit_id' => $unit->id, 'title' => $def['head'], 'level' => 1]);

            $groupSort = 0;
            foreach ($def['groups'] as $groupTitle => $roles) {
                $group = $unit->subGroups()->create(['tenant_id' => $project->tenant_id, 'title' => $groupTitle, 'sort' => $groupSort++]);
                foreach ($roles as $i => $roleTitle) {
                    ProjectRole::create([
                        'tenant_id' => $project->tenant_id,
                        'project_id' => $project->id,
                        'unit_id' => $unit->id,
                        'sub_group_id' => $group->id,
                        'title' => $roleTitle,
                        'level' => $i === 0 && count($roles) > 1 ? 2 : 3,
                        'sort' => $i,
                    ]);
                }
            }
        }
    }
}
