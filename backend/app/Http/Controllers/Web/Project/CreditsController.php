<?php

namespace App\Http\Controllers\Web\Project;

use App\Models\Project;
use App\Models\ProjectMember;
use App\Support\ProjectAccess;
use Illuminate\Http\Request;
use Inertia\Response;

/** Automatic credits (تیتراژ) built from the project members: key creatives first, then cast, then each unit by its order. */
class CreditsController extends ProjectScopedController
{
    public function index(Request $request, Project $project): Response
    {
        $this->view($project);
        $members = $project->members()->with(['user', 'unit', 'role'])->get();
        $name = fn (?ProjectMember $m) => $m?->user?->name;
        $by = fn (string $role) => $members->where('access_role', $role)->map(fn ($m) => $m->user?->name)->filter()->unique()->values();

        $top = collect([
            ['title' => 'تهیه‌کننده', 'names' => collect([$project->producer?->name])->filter()->values()],
            ['title' => 'کارگردان', 'names' => $by(ProjectAccess::DIRECTOR)],
            ['title' => 'نویسنده', 'names' => $members->filter(fn ($m) => $m->unit?->key === 'writing' && $m->level === 1)->map($name)->unique()->values()],
            ['title' => 'مدیر تولید', 'names' => $by(ProjectAccess::PRODUCTION_MANAGER)],
        ])->filter(fn ($b) => $b['names']->isNotEmpty())->values();
        $shown = $top->flatMap(fn ($b) => $b['names'])->all();

        $cast = $project->castMembers()->where('status', 'cast')->get()
            ->sortBy(fn ($c) => array_search($c->category, ['lead', 'supporting', 'child', 'double', 'extra'], true))->values()
            ->map(fn ($c) => ['name' => $c->name, 'character' => $c->character_name, 'category' => $c->category]);

        $units = $project->units()->where('is_active', true)->whereNotIn('key', ['cast'])->get()->map(function ($u) use ($members) {
            $people = $members->where('unit_id', $u->id)->sortBy(fn ($m) => [$m->level, $m->role?->sort ?? 0, $m->id])
                ->groupBy(fn ($m) => $m->title ?: $m->role?->title ?: ProjectAccess::LABELS[$m->access_role] ?? '')
                ->map(fn ($g, $title) => ['title' => $title, 'names' => $g->map(fn ($m) => $m->user?->name)->filter()->unique()->values()])->values();

            return ['unit' => $u->title, 'color' => $u->color, 'roles' => $people];
        })->filter(fn ($u) => $u['roles']->isNotEmpty())->values();

        return $this->render($project, 'Credits/Index', [
            'top' => $top, 'cast' => $cast, 'units' => $units,
            'meta' => ['title' => $project->title, 'logline' => $project->logline, 'year' => $project->ends_on?->year ?? now()->year, 'workspace' => $project->tenant?->name],
        ]);
    }
}
