<?php

namespace App\Http\Controllers\Web\Project;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\Unit;
use App\Services\Projects\ProjectGate;
use App\Support\ProjectPresenter;
use Inertia\Inertia;
use Inertia\Response;

abstract class ProjectScopedController extends Controller
{
    protected function gate(): ProjectGate
    {
        return app(ProjectGate::class);
    }

    protected function view(Project $project): void
    {
        abort_unless($this->gate()->isMember(request()->user(), $project), 403, 'شما عضو این پروژه نیستید.');
    }

    protected function manage(Project $project): void
    {
        abort_unless($this->gate()->canManage(request()->user(), $project) || request()->user()->is_super_admin, 403, 'فقط تهیه‌کننده یا مدیر تولید.');
    }

    protected function viewUnit(Unit $unit): void
    {
        abort_unless(request()->user()->is_super_admin || $this->gate()->canViewUnit(request()->user(), $unit), 403, 'به این واحد دسترسی ندارید.');
    }

    /** The viewer's membership, preferring the given unit. */
    protected function me(Project $project, ?int $unitId = null): ProjectMember
    {
        $m = $this->gate()->membershipForUnit(request()->user(), $project, $unitId);
        abort_unless($m, 403, 'شما عضو این پروژه نیستید.');

        return $m;
    }

    protected function writable(): void
    {
        abort_if(request()->attributes->get('tenant')?->isReadOnly(), 423, 'این فضای کاری فقط‌خواندنی است.');
    }

    protected function render(Project $project, string $component, array $props = []): Response
    {
        return Inertia::render($component, ['project' => ProjectPresenter::nav($project, request()->user())] + $props);
    }
}
