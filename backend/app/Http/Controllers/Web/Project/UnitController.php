<?php

namespace App\Http\Controllers\Web\Project;

use App\Models\Board;
use App\Models\Conversation;
use App\Models\Media;
use App\Models\ModuleRecord;
use App\Models\Project;
use App\Models\Report;
use App\Models\Scene;
use App\Models\Ticket;
use App\Models\Unit;
use App\Services\Media\MediaService;
use App\Services\Messaging\ConversationService;
use App\Support\ProjectAccess;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Response;

class UnitController extends ProjectScopedController
{
    public function show(Request $request, Project $project, Unit $unit): Response
    {
        abort_unless($unit->project_id === $project->id, 404);
        $this->viewUnit($unit);
        $tab = $request->query('tab', 'reports');
        $user = $request->user();

        $props = [
            'unit' => $unit->only('id', 'key', 'title', 'color', 'icon', 'stages', 'creative', 'modules') + [
                'head' => $unit->head()?->load('user')->card(),
                'can_manage' => $user->is_super_admin || $this->gate()->canManageUnit($user, $unit),
                'counts' => [
                    'reports' => $unit->reports()->count(),
                    'tickets' => Ticket::where(fn ($q) => $q->where('unit_id', $unit->id)->orWhere('target_unit_id', $unit->id))->whereIn('status', ['open', 'in_progress'])->count(),
                    'gallery' => $unit->media()->where('in_gallery', true)->count(),
                    'members' => $unit->members()->count(),
                ],
            ],
            'modulesMeta' => collect($unit->modules ?? [])->mapWithKeys(fn ($k) => [$k => config("unit_modules.modules.$k")])->filter(),
            'tab' => $tab,
            'data' => $this->tabData($tab, $project, $unit),
        ];

        return $this->render($project, 'Units/Show', $props);
    }

    private function tabData(string $tab, Project $project, Unit $unit): mixed
    {
        return match (true) {
            $tab === 'reports' => Report::with(['author.user', 'media', 'approval.steps.approver.user'])->withCount('comments')->where('unit_id', $unit->id)->latest()->limit(40)->get()
                ->map(fn ($r) => ReportController::card($r)),
            $tab === 'tickets' => Ticket::with(['author.user', 'assignee.user', 'unit:id,title,color', 'targetUnit:id,title,color'])->withCount('messages')
                ->where(fn ($q) => $q->where('unit_id', $unit->id)->orWhere('target_unit_id', $unit->id))->latest()->limit(60)->get()
                ->map(fn ($t) => TicketController::card($t)),
            $tab === 'gallery' => Media::where('unit_id', $unit->id)->where('in_gallery', true)->latest()->limit(120)->get()->map(fn ($m) => MediaService::card($m)),
            $tab === 'board' => KanbanController::boardData(Board::firstOrCreate(['project_id' => $project->id, 'unit_id' => $unit->id], ['tenant_id' => $project->tenant_id, 'title' => 'کانبان '.$unit->title])),
            $tab === 'chat' => ['conversation_id' => $this->unitChat($project, $unit)->id],
            $tab === 'members' => [
                'groups' => $unit->subGroups()->with(['members.user', 'members.role'])->get()->map(fn ($g) => ['id' => $g->id, 'title' => $g->title, 'parent_id' => $g->parent_id, 'members' => $g->members->map->card()]),
                'unassigned' => $unit->members()->whereNull('sub_group_id')->with('user', 'role')->get()->map->card(),
                'roles' => $unit->roles()->get(['id', 'title', 'level', 'sub_group_id']),
            ],
            Str::startsWith($tab, 'm:') => [
                'module' => $key = Str::after($tab, 'm:'),
                'records' => ModuleRecord::with('author.user', 'media')->withCount('comments')->where('unit_id', $unit->id)->where('module', $key)->latest()->limit(200)->get()
                    ->map(fn ($r) => ModuleRecordController::card($r)),
                'scenes' => Scene::where('project_id', $project->id)->get(['id', 'number', 'heading']),
                'members' => $project->members()->with('user')->get()->map->card(),
            ],
            default => null,
        };
    }

    /** Anyone allowed to open the unit (its members, producer, PM, director for creative units) gets a seat in its chat. */
    private function unitChat(Project $project, Unit $unit): Conversation
    {
        $chats = app(ConversationService::class);
        $conversation = $chats->unitConversation($unit);
        $me = $this->gate()->membershipForUnit(request()->user(), $project, $unit->id);
        if ($me && ! $chats->seat(request()->user(), $conversation)) {
            $chats->join($conversation, $me, $me->is(...ProjectAccess::MANAGE));
        }

        return $conversation;
    }

    public function store(Request $request, Project $project): RedirectResponse
    {
        $this->manage($project);
        $data = $request->validate([
            'title' => ['required', 'string', 'max:80'],
            'color' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'stages' => ['required', 'array', 'min:1'],
            'stages.*' => ['in:pre,production,post'],
        ]);
        $unit = $project->units()->create($data + ['tenant_id' => $project->tenant_id, 'key' => 'custom_'.Str::lower(Str::random(6)), 'icon' => 'box', 'creative' => false, 'modules' => [], 'sort' => 100]);
        $unit->roles()->create(['tenant_id' => $project->tenant_id, 'project_id' => $project->id, 'title' => 'سرپرست '.$unit->title, 'level' => 1]);

        return redirect()->route('units.show', [$project, $unit])->with('success', 'واحد جدید ساخته شد.');
    }

    public function update(Request $request, Project $project, Unit $unit): RedirectResponse
    {
        abort_unless($unit->project_id === $project->id, 404);
        abort_unless($request->user()->is_super_admin || $this->gate()->canManageUnit($request->user(), $unit), 403);
        $data = $request->validate([
            'title' => ['sometimes', 'string', 'max:80'],
            'color' => ['sometimes', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'is_active' => ['sometimes', 'boolean'],
            'modules' => ['sometimes', 'array'],
            'modules.*' => ['in:'.implode(',', array_keys(config('unit_modules.modules')))],
        ]);
        if (array_key_exists('is_active', $data) || array_key_exists('modules', $data)) {
            $this->manage($project);
        }
        $unit->update($data);

        return back()->with('success', 'واحد به‌روز شد.');
    }

    public function storeSubGroup(Request $request, Project $project, Unit $unit): RedirectResponse
    {
        abort_unless($unit->project_id === $project->id && ($request->user()->is_super_admin || $this->gate()->canManageUnit($request->user(), $unit)), 403);
        $data = $request->validate(['title' => ['required', 'string', 'max:80'], 'parent_id' => ['nullable', 'integer'], 'roles' => ['nullable', 'array'], 'roles.*' => ['string', 'max:80']]);
        $group = $unit->subGroups()->create(['tenant_id' => $unit->tenant_id, 'title' => $data['title'], 'parent_id' => $data['parent_id'] ?? null, 'sort' => 99]);
        foreach ($data['roles'] ?? [] as $i => $title) {
            $unit->roles()->create(['tenant_id' => $unit->tenant_id, 'project_id' => $project->id, 'sub_group_id' => $group->id, 'title' => $title, 'level' => $i === 0 ? 2 : 3, 'sort' => $i]);
        }

        return back()->with('success', 'زیرگروه اضافه شد.');
    }
}
