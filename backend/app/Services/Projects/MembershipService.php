<?php

namespace App\Services\Projects;

use App\Models\Invitation;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\ProjectRole;
use App\Models\User;
use App\Services\Billing\FeatureGate;
use App\Services\Messaging\ConversationService;
use App\Services\Notify\Notifier;
use App\Services\Sms\SmsGateway;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class MembershipService
{
    public function __construct(private SmsGateway $sms, private Notifier $notifier, private FeatureGate $features) {}

    /** Adds an existing user right away, or sends an SMS invitation to a new phone number. */
    public function invite(Project $project, User $inviter, array $data): array
    {
        $phone = User::normalizePhone($data['phone']);
        $user = User::where('phone', $phone)->first();
        $tenant = $project->tenant;

        if (! $user || ! $user->belongsToTenant($tenant)) {
            $this->features->assertCanAddUser($tenant);
        }

        if ($user) {
            $member = $this->add($project, $user, $data);
            $this->notifier->toUser($user, 'project.added', 'به پروژه «'.$project->title.'» اضافه شدید', $member->card()['title'], ['project_id' => $project->id]);

            return ['status' => 'added', 'member' => $member];
        }

        $invitation = Invitation::create([
            'tenant_id' => $project->tenant_id, 'project_id' => $project->id, 'phone' => $phone, 'name' => $data['name'] ?? null,
            'unit_id' => $data['unit_id'] ?? null, 'sub_group_id' => $data['sub_group_id'] ?? null, 'project_role_id' => $data['project_role_id'] ?? null,
            'access_role' => $data['access_role'] ?? 'member', 'token' => Str::random(40), 'invited_by' => $inviter->id,
        ]);
        $this->sms->send($phone, "شما به پروژه «{$project->title}» در سینه‌پروگرام دعوت شده‌اید:\n".route('invitations.show', $invitation->token));

        return ['status' => 'invited', 'invitation' => $invitation];
    }

    public function accept(Invitation $invitation, User $user): ProjectMember
    {
        return DB::transaction(function () use ($invitation, $user) {
            $member = $this->add($invitation->project, $user, $invitation->only('unit_id', 'sub_group_id', 'project_role_id', 'access_role') + ['name' => $invitation->name]);
            $invitation->update(['accepted_at' => now()]);
            if ($user->name === 'کاربر جدید' && $invitation->name) {
                $user->update(['name' => $invitation->name]);
            }

            return $member;
        });
    }

    public function add(Project $project, User $user, array $data): ProjectMember
    {
        if (! $user->belongsToTenant($project->tenant)) {
            $project->tenant->users()->attach($user->id, ['role' => 'member']);
        }
        $role = isset($data['project_role_id']) ? ProjectRole::where('project_id', $project->id)->find($data['project_role_id']) : null;

        $member = ProjectMember::updateOrCreate(
            ['project_id' => $project->id, 'user_id' => $user->id, 'unit_id' => $data['unit_id'] ?? null],
            [
                'tenant_id' => $project->tenant_id,
                'sub_group_id' => $data['sub_group_id'] ?? $role?->sub_group_id,
                'project_role_id' => $role?->id,
                'access_role' => $data['access_role'] ?? 'member',
                'level' => $role?->level ?? ($data['level'] ?? 3),
                'title' => $data['title'] ?? $role?->title,
            ],
        );
        app(ProjectGate::class)->forget();
        app(ConversationService::class)->syncMember($member);

        return $member;
    }
}
