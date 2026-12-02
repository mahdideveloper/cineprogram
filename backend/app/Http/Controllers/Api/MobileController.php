<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CallTime;
use App\Models\Consent;
use App\Models\Project;
use App\Services\CallTimes\CallTimeService;
use App\Services\Messaging\ConversationService;
use App\Services\Projects\ProjectGate;
use App\Support\ProjectAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Endpoints for the Expo app (Sanctum token + X-Tenant header).
 * Phones/emails of other users are never returned.
 */
class MobileController extends Controller
{
    public function __construct(private ProjectGate $gate, private CallTimeService $calls) {}

    public function projects(Request $request): JsonResponse
    {
        $user = $request->user();
        $projects = Project::whereHas('members', fn ($q) => $q->where('user_id', $user->id))->latest()->get();

        return response()->json(['projects' => $projects->map(fn (Project $p) => $p->only('id', 'title', 'type', 'stage', 'logline') + [
            'cover_url' => $p->cover_url,
            'roles' => $this->gate->memberships($user, $p)->map(fn ($m) => ProjectAccess::LABELS[$m->access_role] ?? $m->access_role)->unique()->values(),
            'next_call' => ($c = CallTime::whereIn('member_id', $this->gate->memberships($user, $p)->pluck('id'))->where('call_at', '>=', now()->subHours(3))->whereNull('arrived_at')->orderBy('call_at')->first()) ? $c->call_at : null,
        ])]);
    }

    /** Upcoming call times across all projects in the workspace. */
    public function callTimes(Request $request): JsonResponse
    {
        $list = CallTime::with(['member.user', 'member.unit', 'member.role', 'location', 'shootDay.location', 'shootDay.project:id,title'])
            ->whereHas('member', fn ($q) => $q->where('user_id', $request->user()->id))
            ->where('call_at', '>=', now()->subDays(1))->orderBy('call_at')->limit(50)->get();

        return response()->json([
            'consent' => $request->user()->hasConsent(CallTimeService::CONSENT),
            'calls' => $list->map(fn ($c) => $this->card($c)),
        ]);
    }

    private function card(CallTime $c): array
    {
        [$from, $to] = $this->calls->window($c);

        return $this->calls->card($c) + [
            'project' => $c->shootDay->project?->only('id', 'title'), 'day_number' => $c->shootDay->day_number,
            'window' => ['from' => $from->toIso8601String(), 'to' => $to->toIso8601String()], 'tracking' => $this->calls->isTracking($c),
            'geofence_m' => (int) $c->shootDay->project?->setting('geofence_radius_m'),
        ];
    }

    private function own(Request $request, CallTime $ct): CallTime
    {
        $ct->load('member.user', 'shootDay.project', 'shootDay.location', 'location');
        abort_unless($ct->member->user_id === $request->user()->id, 403);

        return $ct;
    }

    public function confirm(Request $request, CallTime $callTime): JsonResponse
    {
        return response()->json(['call' => $this->card($this->calls->confirm($this->own($request, $callTime)))]);
    }

    public function problem(Request $request, CallTime $callTime): JsonResponse
    {
        $text = $request->validate(['text' => ['required', 'string', 'max:250']])['text'];

        return response()->json(['call' => $this->card($this->calls->problem($this->own($request, $callTime), $text))]);
    }

    /** Background location from the app. Ignored (not stored) outside the tracking window. */
    public function ping(Request $request, CallTime $callTime): JsonResponse
    {
        $d = $request->validate(['lat' => ['required', 'numeric', 'between:-90,90'], 'lng' => ['required', 'numeric', 'between:-180,180'], 'accuracy' => ['nullable', 'integer'], 'speed' => ['nullable', 'numeric']]);
        $ct = $this->calls->ping($this->own($request, $callTime), (float) $d['lat'], (float) $d['lng'], $d['accuracy'] ?? null, $d['speed'] ?? null);

        return response()->json(['call' => $this->card($ct), 'keep_tracking' => $this->calls->isTracking($ct)]);
    }

    public function consent(Request $request): JsonResponse
    {
        $accept = $request->validate(['accept' => ['required', 'boolean']])['accept'];
        $user = $request->user();
        if ($accept && ! $user->hasConsent(CallTimeService::CONSENT)) {
            Consent::create(['user_id' => $user->id, 'type' => CallTimeService::CONSENT, 'version' => '1', 'accepted_at' => now(), 'ip_address' => $request->ip()]);
        } elseif (! $accept) {
            $user->consents()->where('type', CallTimeService::CONSENT)->whereNull('revoked_at')->update(['revoked_at' => now()]);
        }

        return response()->json(['consent' => $user->hasConsent(CallTimeService::CONSENT)]);
    }

    public function notifications(Request $request): JsonResponse
    {
        $n = $request->user()->notifications()->latest()->limit(50)->get();

        return response()->json(['unread' => $request->user()->unreadNotifications()->count(), 'items' => $n->map(fn ($x) => ['id' => $x->id, 'data' => $x->data, 'read' => (bool) $x->read_at, 'at' => $x->created_at])]);
    }

    public function readNotifications(Request $request): JsonResponse
    {
        $request->user()->unreadNotifications->markAsRead();

        return response()->json(['ok' => true]);
    }

    public function conversations(Request $request, Project $project, ConversationService $chats): JsonResponse
    {
        abort_unless($this->gate->isMember($request->user(), $project), 403);
        $this->gate->memberships($request->user(), $project)->each(fn ($m) => $chats->syncMember($m));

        return response()->json(['conversations' => $chats->listFor($request->user(), $project)]);
    }
}
