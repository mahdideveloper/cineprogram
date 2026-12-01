<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Approval;
use App\Models\CallTime;
use App\Models\Project;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(Request $request, TenantContext $context): Response
    {
        $user = $request->user();
        $tenant = $context->get();
        $isAdmin = in_array($user->tenantRole($tenant), ['owner', 'admin'], true) || $user->is_super_admin;

        $projects = Project::query()
            ->when(! $isAdmin, fn ($q) => $q->whereHas('members', fn ($m) => $m->where('user_id', $user->id)))
            ->withCount(['members', 'units'])
            ->latest()
            ->get();

        $memberIds = $user->memberships()->pluck('id');

        return Inertia::render('Dashboard', [
            'projects' => $projects->map(fn (Project $p) => [
                'id' => $p->id, 'title' => $p->title, 'type' => $p->type, 'logline' => $p->logline, 'stage' => $p->stage,
                'starts_on' => $p->starts_on?->toDateString(), 'ends_on' => $p->ends_on?->toDateString(),
                'cover_url' => $p->cover_url, 'members_count' => $p->members_count, 'units_count' => $p->units_count,
            ]),
            'pendingApprovals' => Approval::whereHas('steps', fn ($s) => $s->where('status', 'pending')->whereIn('approver_id', $memberIds))->count(),
            'nextCall' => CallTime::with('shootDay.project:id,title', 'location:id,title')->whereIn('member_id', $memberIds)
                ->where('call_at', '>=', now()->subHours(2))->orderBy('call_at')->first()?->only('id', 'call_at', 'status', 'shootDay', 'location'),
            'canCreate' => $isAdmin,
        ]);
    }
}
