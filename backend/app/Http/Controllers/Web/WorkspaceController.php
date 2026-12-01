<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Services\Workspaces\WorkspaceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class WorkspaceController extends Controller
{
    public function create(Request $request): Response
    {
        return Inertia::render('Workspaces/Create', [
            'workspaces' => $request->user()->tenants()->withCount('projects')->get()->map(fn ($t) => [
                'id' => $t->id, 'name' => $t->name, 'slug' => $t->slug, 'role' => $t->pivot->role, 'projects_count' => $t->projects_count,
            ]),
        ]);
    }

    public function store(Request $request, WorkspaceService $service): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'slug' => ['nullable', 'alpha_dash:ascii', 'max:40', 'unique:tenants,slug'],
        ]);
        $tenant = $service->create($request->user(), $data['name'], $data['slug'] ?? null);
        $request->session()->put('tenant_id', $tenant->id);

        return redirect()->route('dashboard')->with('success', 'فضای کاری ساخته شد. دوره آزمایشی شما فعال است.');
    }

    public function switch(Request $request, Tenant $tenant): RedirectResponse
    {
        abort_unless($request->user()->is_super_admin || $request->user()->belongsToTenant($tenant), 403);
        $request->session()->put('tenant_id', $tenant->id);

        return redirect()->route('dashboard');
    }
}
