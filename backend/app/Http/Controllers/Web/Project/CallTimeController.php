<?php

namespace App\Http\Controllers\Web\Project;

use App\Models\CallTime;
use App\Models\Consent;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\ShootDay;
use App\Services\CallTimes\CallTimeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Inertia\Response;

/**
 * Call time (آفیش) planner, live attendance map and "my call times".
 * Planners / PM / director / producer set everyone; unit heads set only their own unit.
 */
class CallTimeController extends ProjectScopedController
{
    /** Unit ids the viewer may set call times for; null = all units. */
    private function editableUnits(Request $request, Project $project): ?array
    {
        if ($request->user()->is_super_admin || $this->gate()->canSetCallTimesForAll($request->user(), $project)) {
            return null;
        }

        return $this->gate()->memberships($request->user(), $project)->filter(fn ($m) => $m->level <= 2 && $m->unit_id)->pluck('unit_id')->unique()->values()->all();
    }

    private function canSee(Request $request, Project $project, CallTime $ct): bool
    {
        $units = $this->editableUnits($request, $project);

        return $units === null || in_array($ct->member->unit_id, $units, true) || $ct->member->user_id === $request->user()->id;
    }

    private function pickDay(Request $request, Project $project): ?ShootDay
    {
        $q = $project->shootDays();
        if ($request->integer('day')) {
            return (clone $q)->find($request->integer('day'));
        }

        return (clone $q)->whereDate('date', '>=', today())->first() ?? (clone $q)->get()->last();
    }

    public function index(Request $request, Project $project, CallTimeService $calls): Response
    {
        $this->view($project);
        $units = $this->editableUnits($request, $project);
        if ($units === []) {
            return $this->mine($request, $project, $calls);
        }
        $day = $this->pickDay($request, $project);
        $members = $project->members()->with(['user', 'unit', 'role'])->when($units !== null, fn ($q) => $q->whereIn('unit_id', $units))->get()
            ->sortBy(fn ($m) => [$m->unit?->sort ?? 99, $m->level, $m->id]);
        $existing = $day ? CallTime::with(['member.user', 'member.unit', 'member.role', 'location', 'lastPing', 'shootDay.location'])->where('shoot_day_id', $day->id)->get()->keyBy('member_id') : collect();

        return $this->render($project, 'CallTimes/Index', [
            'days' => $project->shootDays()->with('location:id,title')->withCount('callTimes')->get()->map(fn ($d) => ['id' => $d->id, 'date' => $d->date->toDateString(), 'day_number' => $d->day_number, 'status' => $d->status, 'location' => $d->location?->title, 'count' => $d->call_times_count]),
            'day' => $day ? $day->only('id', 'day_number', 'status', 'general_call', 'published_at') + ['date' => $day->date->toDateString(), 'location' => $day->location?->only('id', 'title', 'lat', 'lng', 'address')] : null,
            'rows' => $members->groupBy(fn ($m) => $m->unit?->title ?? 'بدون یونیت')->map(fn ($g, $unit) => [
                'unit' => $unit, 'color' => $g->first()->unit?->color ?? '#64748b',
                'people' => $g->unique('user_id')->values()->map(fn (ProjectMember $m) => $m->card() + ['call' => isset($existing[$m->id]) ? $calls->card($existing[$m->id]) : null]),
            ])->values(),
            'locations' => $project->locations()->whereIn('status', ['approved', 'backup', 'scouted'])->get(['id', 'title']),
            'scope' => $units === null ? 'all' : 'unit',
            'settings' => ['geofence' => (int) $project->setting('geofence_radius_m'), 'before' => (int) $project->setting('tracking_before_minutes'), 'after' => (int) $project->setting('tracking_after_minutes')],
        ]);
    }

    public function save(Request $request, Project $project, ShootDay $day, CallTimeService $calls): RedirectResponse
    {
        abort_unless($day->project_id === $project->id, 404);
        $this->writable();
        $units = $this->editableUnits($request, $project);
        abort_if($units === [], 403, 'فقط سرپرست یونیت یا برنامه‌ریز آفیش تعیین می‌کند.');
        $data = $request->validate(['entries' => ['required', 'array', 'max:300'], 'entries.*.member_id' => ['required', 'integer'], 'entries.*.time' => ['nullable', 'date_format:H:i'],
            'entries.*.location_id' => ['nullable', 'integer'], 'entries.*.note' => ['nullable', 'string', 'max:200']]);
        $setter = $this->me($project);
        $n = 0;
        foreach ($data['entries'] as $e) {
            $m = $project->members()->find($e['member_id']);
            if (! $m || ($units !== null && ! in_array($m->unit_id, $units, true))) {
                continue;
            }
            if (empty($e['time'])) {
                CallTime::where('shoot_day_id', $day->id)->where('member_id', $m->id)->delete();

                continue;
            }
            $at = Carbon::parse($day->date->toDateString().' '.$e['time']);
            // Night shoots: a call before 06:00 after a late general call belongs to the next morning only if explicitly set; keep the date as-is.
            $calls->set($day, $m, $at, $setter, $project->locations()->find($e['location_id'] ?? null)?->id, $e['note'] ?? null);
            $n++;
        }

        return back()->with('success', $day->published_at ? "{$n} آفیش ذخیره و اطلاع‌رسانی شد." : "{$n} آفیش ذخیره شد؛ پس از انتشار کال‌شیت ارسال می‌شود.");
    }

    /** Polling fallback / initial load for the live map. */
    public function live(Request $request, Project $project, ShootDay $day, CallTimeService $calls): JsonResponse
    {
        abort_unless($day->project_id === $project->id, 404);
        $this->view($project);
        $units = $this->editableUnits($request, $project);
        $list = CallTime::with(['member.user', 'member.unit', 'member.role', 'location', 'lastPing', 'shootDay.location'])->where('shoot_day_id', $day->id)
            ->when($units !== null, fn ($q) => $q->whereHas('member', fn ($m) => $m->whereIn('unit_id', $units ?: [0])))->orderBy('call_at')->get();

        return response()->json(['calls' => $list->map(fn ($c) => $calls->card($c))->values(), 'now' => now()->toIso8601String()]);
    }

    public function checkIn(Request $request, Project $project, CallTime $callTime, CallTimeService $calls): RedirectResponse
    {
        $callTime->load('member', 'shootDay');
        abort_unless($callTime->shootDay->project_id === $project->id, 404);
        abort_unless($this->editableUnits($request, $project) !== [] && $this->canSee($request, $project, $callTime), 403);
        $calls->checkIn($callTime);

        return back()->with('success', 'حضور ثبت شد.');
    }

    public function mine(Request $request, Project $project, CallTimeService $calls): Response
    {
        $this->view($project);
        $ids = $this->gate()->memberships($request->user(), $project)->pluck('id');
        $list = CallTime::with(['member.user', 'member.unit', 'member.role', 'location', 'shootDay.location'])->whereIn('member_id', $ids)
            ->where('call_at', '>=', now()->subDays(3))->orderBy('call_at')->get();

        return $this->render($project, 'CallTimes/Mine', [
            'calls' => $list->map(fn ($c) => $calls->card($c) + ['day_number' => $c->shootDay->day_number, 'date' => $c->shootDay->date->toDateString(), 'tracking' => $calls->isTracking($c), 'window' => array_map(fn ($d) => $d->toIso8601String(), $calls->window($c))]),
            'consent' => $request->user()->hasConsent(CallTimeService::CONSENT),
            'canPlan' => $this->editableUnits($request, $project) !== [],
        ]);
    }

    private function own(Request $request, Project $project, CallTime $ct): void
    {
        $ct->load('member', 'shootDay');
        abort_unless($ct->shootDay->project_id === $project->id && $ct->member->user_id === $request->user()->id, 403);
    }

    public function confirm(Request $request, Project $project, CallTime $callTime, CallTimeService $calls): RedirectResponse
    {
        $this->own($request, $project, $callTime);
        $calls->confirm($callTime);

        return back()->with('success', 'حضورتان تأیید شد. موفق باشید!');
    }

    public function problem(Request $request, Project $project, CallTime $callTime, CallTimeService $calls): RedirectResponse
    {
        $this->own($request, $project, $callTime);
        $calls->problem($callTime, $request->validate(['text' => ['required', 'string', 'max:250']])['text']);

        return back()->with('success', 'مشکل به سرپرست و برنامه‌ریز اطلاع داده شد.');
    }

    /** Browser GPS (the mobile app uses the API). Only stored inside the window. */
    public function ping(Request $request, Project $project, CallTime $callTime, CallTimeService $calls): JsonResponse
    {
        $this->own($request, $project, $callTime);
        $d = $request->validate(['lat' => ['required', 'numeric', 'between:-90,90'], 'lng' => ['required', 'numeric', 'between:-180,180'], 'accuracy' => ['nullable', 'integer'], 'speed' => ['nullable', 'numeric']]);
        $ct = $calls->ping($callTime, (float) $d['lat'], (float) $d['lng'], $d['accuracy'] ?? null, $d['speed'] ?? null);

        return response()->json(['call' => $calls->card($ct), 'tracking' => $calls->isTracking($ct)]);
    }

    public function consent(Request $request, Project $project): RedirectResponse
    {
        $this->view($project);
        $accept = $request->validate(['accept' => ['required', 'boolean']])['accept'];
        $user = $request->user();
        if ($accept && ! $user->hasConsent(CallTimeService::CONSENT)) {
            Consent::create(['user_id' => $user->id, 'type' => CallTimeService::CONSENT, 'version' => '1', 'accepted_at' => now(), 'ip_address' => $request->ip()]);
        } elseif (! $accept) {
            $user->consents()->where('type', CallTimeService::CONSENT)->whereNull('revoked_at')->update(['revoked_at' => now()]);
        }

        return back()->with('success', $accept ? 'رضایت ردیابی ثبت شد؛ موقعیت فقط در بازه‌ی آفیش ارسال می‌شود.' : 'رضایت ردیابی لغو شد.');
    }
}
