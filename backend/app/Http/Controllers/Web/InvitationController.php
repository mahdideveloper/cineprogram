<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Invitation;
use App\Services\Projects\MembershipService;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\Request;
use Inertia\Inertia;

class InvitationController extends Controller
{
    private function find(string $token): Invitation
    {
        return Invitation::withoutGlobalScopes()->with(['project' => fn ($q) => $q->withoutGlobalScopes(), 'project.tenant'])->where('token', $token)->whereNull('accepted_at')->firstOrFail();
    }

    public function show(Request $request, string $token)
    {
        $invitation = $this->find($token);
        if (! $request->user()) {
            $request->session()->put('invite_token', $token);

            return Inertia::render('Auth/Login', ['invitation' => ['project' => $invitation->project->title, 'name' => $invitation->name]]);
        }

        return Inertia::render('Invitations/Accept', [
            'token' => $token,
            'project' => $invitation->project->title,
            'workspace' => $invitation->project->tenant->name,
            'matches' => $request->user()->phone === $invitation->phone,
        ]);
    }

    public function accept(Request $request, string $token, MembershipService $service, TenantContext $context)
    {
        $invitation = $this->find($token);
        abort_unless($request->user()->phone === $invitation->phone, 403, 'این دعوت‌نامه برای شماره‌ی دیگری است.');
        $context->set($invitation->project->tenant);
        $service->accept($invitation, $request->user());
        $request->session()->put('tenant_id', $invitation->tenant_id);

        return redirect()->route('projects.show', $invitation->project_id)->with('success', 'به پروژه خوش آمدید!');
    }
}
