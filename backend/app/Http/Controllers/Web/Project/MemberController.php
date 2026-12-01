<?php

namespace App\Http\Controllers\Web\Project;

use App\Models\Invitation;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Rules\IranMobile;
use App\Services\Projects\MembershipService;
use App\Support\ProjectAccess;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Response;

class MemberController extends ProjectScopedController
{
    public function index(Request $request, Project $project): Response
    {
        $this->view($project);
        $user = $request->user();
        $visible = $user->is_super_admin ? $project->units()->pluck('id')->all() : $this->gate()->visibleUnitIds($user, $project);
        $manage = $user->is_super_admin || $this->gate()->canManage($user, $project);
        $leadUnits = $manage ? $visible : $this->gate()->memberships($user, $project)->where('level', 1)->pluck('unit_id')->all();

        return $this->render($project, 'Members/Index', [
            'units' => $project->units()->where('is_active', true)->whereIn('id', $visible)
                ->with(['subGroups:id,unit_id,title,parent_id', 'roles:id,unit_id,sub_group_id,title,level', 'members' => fn ($q) => $q->with('user', 'role')->orderBy('level')])
                ->get()->map(fn ($u) => [
                    'id' => $u->id, 'title' => $u->title, 'color' => $u->color, 'icon' => $u->icon,
                    'sub_groups' => $u->subGroups, 'roles' => $u->roles,
                    'members' => $u->members->map(fn ($m) => $m->card() + ['sub_group_id' => $m->sub_group_id, 'project_role_id' => $m->project_role_id]),
                    'can_invite' => in_array($u->id, $leadUnits, true),
                ]),
            'invitations' => $manage || $leadUnits ? Invitation::where('project_id', $project->id)->whereNull('accepted_at')->whereIn('unit_id', $leadUnits)->latest()->get(['id', 'name', 'unit_id', 'access_role', 'created_at']) : [],
            'accessRoles' => collect(ProjectAccess::LABELS)->map(fn ($l, $k) => ['key' => $k, 'label' => $l])->values(),
            'canManage' => $manage,
        ]);
    }

    public function store(Request $request, Project $project, MembershipService $memberships): RedirectResponse
    {
        $this->view($project);
        $this->writable();
        $data = $request->validate([
            'phone' => ['required', new IranMobile],
            'name' => ['nullable', 'string', 'max:80'],
            'unit_id' => ['required', 'integer'],
            'sub_group_id' => ['nullable', 'integer'],
            'project_role_id' => ['nullable', 'integer'],
            'access_role' => ['required', 'in:'.implode(',', array_keys(ProjectAccess::LABELS))],
            'title' => ['nullable', 'string', 'max:80'],
        ]);
        $unit = $project->units()->findOrFail($data['unit_id']);
        abort_unless($request->user()->is_super_admin || $this->gate()->canManageUnit($request->user(), $unit), 403);
        if (! $this->gate()->canManage($request->user(), $project) && ! $request->user()->is_super_admin) {
            abort_unless(in_array($data['access_role'], [ProjectAccess::MEMBER, ProjectAccess::SUBGROUP_HEAD, ProjectAccess::ACTOR], true), 403, 'تعیین این نقش با تهیه‌کننده است.');
        }

        $result = $memberships->invite($project, $request->user(), $data);

        return back()->with('success', $result['status'] === 'added' ? 'عضو به پروژه اضافه شد.' : 'دعوت‌نامه پیامک شد.');
    }

    public function update(Request $request, Project $project, ProjectMember $member): RedirectResponse
    {
        abort_unless($member->project_id === $project->id, 404);
        abort_unless($request->user()->is_super_admin || ($member->unit && $this->gate()->canManageUnit($request->user(), $member->unit)), 403);
        $data = $request->validate([
            'sub_group_id' => ['nullable', 'integer'],
            'project_role_id' => ['nullable', 'integer'],
            'supervisor_id' => ['nullable', 'integer'],
            'access_role' => ['sometimes', 'in:'.implode(',', array_keys(ProjectAccess::LABELS))],
            'level' => ['sometimes', 'integer', 'in:1,2,3'],
            'title' => ['nullable', 'string', 'max:80'],
        ]);
        if (isset($data['access_role']) && $data['access_role'] !== $member->access_role) {
            $this->manage($project);
        }
        if (! empty($data['project_role_id'])) {
            $role = $project->roles()->findOrFail($data['project_role_id']);
            $data['level'] ??= $role->level;
            $data['sub_group_id'] ??= $role->sub_group_id;
        }
        $member->update($data);

        return back()->with('success', 'عضو به‌روز شد.');
    }

    public function destroy(Request $request, Project $project, ProjectMember $member): RedirectResponse
    {
        abort_unless($member->project_id === $project->id, 404);
        abort_if($member->access_role === ProjectAccess::PRODUCER && $member->user_id === $project->producer_id, 422, 'تهیه‌کننده‌ی اصلی حذف نمی‌شود.');
        abort_unless($request->user()->is_super_admin || ($member->unit && $this->gate()->canManageUnit($request->user(), $member->unit)), 403);
        $member->delete();

        return back()->with('success', 'عضو از واحد حذف شد.');
    }

    public function cancelInvitation(Request $request, Project $project, Invitation $invitation): RedirectResponse
    {
        abort_unless($invitation->project_id === $project->id, 404);
        $this->manage($project);
        $invitation->delete();

        return back();
    }
}
