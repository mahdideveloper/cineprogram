<?php

namespace App\Services\CallTimes;

use App\Events\CallTimeUpdated;
use App\Models\CallTime;
use App\Models\CallTimeReminder;
use App\Models\Location;
use App\Models\ProjectMember;
use App\Models\ShootDay;
use App\Services\Messaging\ConversationService;
use App\Services\Notify\Notifier;
use App\Support\ProjectAccess;
use App\Support\Tenancy\TenantContext;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Call times (آفیش): per-person call, multi-stage reminders on several channels,
 * confirmation, re-send + escalation, GPS tracking only inside the configured
 * window and only with consent, geofence check-in, ETA, late/absent alerts.
 */
class CallTimeService
{
    public const CONSENT = 'location_tracking';

    public function __construct(private Notifier $notifier, private TenantContext $tenant) {}

    public function set(ShootDay $day, ProjectMember $member, CarbonInterface $callAt, ProjectMember $setter, ?int $locationId = null, ?string $note = null): CallTime
    {
        $ct = CallTime::updateOrCreate(['shoot_day_id' => $day->id, 'member_id' => $member->id], [
            'tenant_id' => $day->tenant_id, 'set_by' => $setter->id, 'call_at' => $callAt, 'location_id' => $locationId, 'note' => $note,
        ]);
        if ($ct->wasChanged('call_at') && $ct->confirmed_at) {
            $ct->update(['confirmed_at' => null, 'status' => $day->published_at ? 'notified' : 'scheduled']);
        }
        if ($day->published_at) {
            $this->scheduleReminders($ct);
            if ($ct->wasRecentlyCreated || $ct->wasChanged('call_at')) {
                $this->announce($ct, $ct->wasRecentlyCreated ? 'آفیش شما' : 'آفیش شما تغییر کرد');
            }
        }

        return $ct;
    }

    public function publish(ShootDay $day): int
    {
        $day->update(['status' => 'published', 'published_at' => now()]);
        $n = 0;
        foreach ($day->callTimes()->with('member.user', 'shootDay.project')->get() as $ct) {
            if ($ct->status === 'scheduled') {
                $ct->update(['status' => 'notified']);
            }
            $this->scheduleReminders($ct);
            $this->announce($ct, 'آفیش روز '.$day->day_number.' منتشر شد');
            $n++;
        }

        return $n;
    }

    private function announce(CallTime $ct, string $title): void
    {
        $ct->loadMissing('member.user', 'shootDay.project', 'shootDay.location', 'location');
        $loc = $ct->location ?? $ct->shootDay->location;
        $this->notifier->toMember($ct->member, 'call_time.published', $title,
            'ساعت حضور: '.$ct->call_at->format('H:i').' — '.$ct->call_at->format('Y/m/d').($loc ? ' — '.$loc->title : '').'. لطفاً در اپ تأیید کنید.',
            ['call_time_id' => $ct->id, 'project_id' => $ct->shootDay->project_id], ['in_app', 'push', 'sms'], $ct);
    }

    /** (Re)creates the reminder ladder from project settings; past offsets are skipped. */
    public function scheduleReminders(CallTime $ct): void
    {
        $project = $ct->shootDay->project;
        $ct->reminders()->whereNull('sent_at')->delete();
        $channels = $project->setting('reminder_channels') ?: ['push', 'in_app'];
        foreach ($project->setting('reminder_offsets') ?: [] as $offset) {
            $due = $ct->call_at->copy()->subMinutes((int) $offset);
            if ($due->isFuture()) {
                $ct->reminders()->create(['tenant_id' => $ct->tenant_id, 'offset_minutes' => $offset, 'stage' => 'reminder', 'channels' => $channels, 'due_at' => $due]);
            }
        }
        $deadline = (int) $project->setting('confirm_deadline_minutes');
        $resendAt = now()->addMinutes($deadline);
        if ($deadline && $resendAt->lt($ct->call_at)) {
            $ct->reminders()->create(['tenant_id' => $ct->tenant_id, 'offset_minutes' => 0, 'stage' => 'resend', 'channels' => ['sms', 'push'], 'due_at' => $resendAt]);
            $escalateAt = $resendAt->copy()->addMinutes($deadline);
            if ($escalateAt->lt($ct->call_at)) {
                $ct->reminders()->create(['tenant_id' => $ct->tenant_id, 'offset_minutes' => 0, 'stage' => 'escalation', 'channels' => ['in_app', 'push'], 'due_at' => $escalateAt]);
            }
        }
    }

    /** When a shoot day moves, everyone's call time and reminders move with it. */
    public function shiftDay(ShootDay $day, int $days): void
    {
        foreach ($day->callTimes()->get() as $ct) {
            $ct->update(['call_at' => $ct->call_at->copy()->addDays($days), 'confirmed_at' => null, 'status' => $day->published_at ? 'notified' : 'scheduled']);
            if ($day->published_at) {
                $this->scheduleReminders($ct);
                $this->announce($ct, 'روز فیلمبرداری جابه‌جا شد؛ آفیش جدید شما');
            }
        }
    }

    public function confirm(CallTime $ct): CallTime
    {
        $ct->update(['status' => in_array($ct->status, ['scheduled', 'notified', 'problem'], true) ? 'confirmed' : $ct->status, 'confirmed_at' => now(), 'problem' => null]);
        $ct->reminders()->whereNull('sent_at')->whereIn('stage', ['resend', 'escalation'])->delete();
        $this->broadcast($ct);

        return $ct;
    }

    public function problem(CallTime $ct, string $text): CallTime
    {
        $ct->update(['status' => 'problem', 'problem' => mb_substr($text, 0, 250)]);
        foreach ($this->supervisors($ct) as $m) {
            $this->notifier->toMember($m, 'call_time.problem', $ct->member->user->name.' برای آفیش مشکل اعلام کرد', $text, ['call_time_id' => $ct->id, 'project_id' => $ct->shootDay->project_id], ['in_app', 'push', 'sms'], $ct);
        }
        $this->broadcast($ct);

        return $ct;
    }

    /** Tracking window: [call - before, call + after]. */
    public function window(CallTime $ct): array
    {
        $p = $ct->shootDay->project;

        return [$ct->call_at->copy()->subMinutes((int) $p->setting('tracking_before_minutes')), $ct->call_at->copy()->addMinutes((int) $p->setting('tracking_after_minutes'))];
    }

    public function isTracking(CallTime $ct): bool
    {
        [$from, $to] = $this->window($ct);

        return now()->between($from, $to) && ! $ct->arrived_at && $ct->member->user->hasConsent(self::CONSENT);
    }

    public function target(CallTime $ct): ?Location
    {
        return $ct->location ?? $ct->shootDay->location;
    }

    public function ping(CallTime $ct, float $lat, float $lng, ?int $accuracy = null, ?float $speed = null): CallTime
    {
        $ct->loadMissing('member.user', 'shootDay.project', 'shootDay.location', 'location');
        if (! $ct->member->user->hasConsent(self::CONSENT)) {
            throw ValidationException::withMessages(['consent' => 'برای ثبت موقعیت، ابتدا رضایت ردیابی را بدهید.']);
        }
        [$from, $to] = $this->window($ct);
        if (! now()->between($from, $to) || $ct->arrived_at) {
            // Outside the window nothing is stored.
            return $ct;
        }
        $ct->pings()->create(['tenant_id' => $ct->tenant_id, 'lat' => $lat, 'lng' => $lng, 'accuracy_m' => $accuracy, 'speed_mps' => $speed, 'recorded_at' => now()]);

        $updates = ['last_ping_at' => now(), 'gps_off_warned' => false];
        $loc = $this->target($ct);
        if ($loc && $loc->lat && $loc->lng) {
            $distance = (int) round(self::haversine($lat, $lng, $loc->lat, $loc->lng));
            $updates['last_distance_m'] = $distance;
            // Road distance is ~1.4× straight line; urban average ~25 km/h when speed is unknown.
            $mps = $speed && $speed > 1 ? $speed : 7;
            $updates['eta_minutes'] = (int) ceil(($distance * 1.4) / $mps / 60);
            if ($distance <= (int) $ct->shootDay->project->setting('geofence_radius_m')) {
                // Lateness stays visible as arrived_at > call_at.
                $updates = array_merge($updates, ['arrived_at' => now(), 'status' => 'arrived', 'eta_minutes' => 0]);
            } elseif (! in_array($ct->status, ['late', 'problem'], true)) {
                $updates['status'] = 'en_route';
            }
        }
        $ct->update($updates);
        $this->broadcast($ct);

        return $ct;
    }

    /** Manual check-in by a unit head / planner (e.g. member without the app). */
    public function checkIn(CallTime $ct): CallTime
    {
        $ct->update(['arrived_at' => now(), 'status' => 'arrived', 'eta_minutes' => 0]);
        $this->broadcast($ct);

        return $ct;
    }

    /** Runs every minute from the scheduler. */
    public function tick(): array
    {
        $sent = 0;
        CallTimeReminder::withoutGlobalScopes()->whereNull('sent_at')->where('due_at', '<=', now())->with(['callTime' => fn ($q) => $q->withoutGlobalScopes()])->limit(500)->get()
            ->each(function (CallTimeReminder $r) use (&$sent) {
                $ct = $r->callTime;
                $r->update(['sent_at' => now()]);
                if (! $ct || $ct->arrived_at) {
                    return;
                }
                $this->tenant->run(\App\Models\Tenant::find($ct->tenant_id), function () use ($r, $ct, &$sent) {
                    $ct->load('member.user', 'shootDay.project', 'shootDay.location', 'location');
                    $this->sendReminder($r, $ct);
                    $sent++;
                });
            });

        $flagged = 0;
        CallTime::withoutGlobalScopes()->whereNull('arrived_at')->whereNotIn('status', ['absent'])->where('call_at', '<=', now())->where('call_at', '>=', now()->subDay())
            ->with(['shootDay' => fn ($q) => $q->withoutGlobalScopes()])->get()
            ->each(function (CallTime $ct) use (&$flagged) {
                $this->tenant->run(\App\Models\Tenant::find($ct->tenant_id), function () use ($ct, &$flagged) {
                    $ct->load('member.user', 'shootDay.project');
                    $p = $ct->shootDay->project;
                    if ($ct->status !== 'late' && now()->gte($ct->call_at->copy()->addMinutes((int) $p->setting('late_after_minutes')))) {
                        $ct->update(['status' => 'late']);
                        foreach ($this->supervisors($ct) as $m) {
                            $this->notifier->toMember($m, 'call_time.late', $ct->member->user->name.' هنوز نرسیده است', ($ct->eta_minutes ? 'زمان تقریبی رسیدن: '.$ct->eta_minutes.' دقیقه' : 'موقعیتی دریافت نشده'), ['call_time_id' => $ct->id, 'project_id' => $p->id], ['in_app', 'push'], $ct);
                        }
                        $this->broadcast($ct);
                        $flagged++;
                    }
                    if (now()->gte($this->window($ct)[1])) {
                        $ct->update(['status' => 'absent']);
                        $this->broadcast($ct);
                    }
                });
            });

        // GPS went silent inside the window: remind the member once.
        CallTime::withoutGlobalScopes()->whereNull('arrived_at')->where('gps_off_warned', false)->whereNotNull('last_ping_at')
            ->where('last_ping_at', '<', now()->subMinutes(10))->where('call_at', '>', now()->subHours(3))->get()
            ->each(function (CallTime $ct) {
                $this->tenant->run(\App\Models\Tenant::find($ct->tenant_id), function () use ($ct) {
                    $ct->load('member.user', 'shootDay.project');
                    if ($this->isTracking($ct)) {
                        $ct->update(['gps_off_warned' => true]);
                        $this->notifier->toMember($ct->member, 'call_time.gps_off', 'موقعیت شما دریافت نمی‌شود', 'لطفاً GPS و اینترنت گوشی را روشن کنید تا رسیدن شما ثبت شود.', ['call_time_id' => $ct->id], ['push', 'sms'], $ct);
                    }
                });
            });

        return ['reminders' => $sent, 'late' => $flagged];
    }

    private function sendReminder(CallTimeReminder $r, CallTime $ct): void
    {
        $loc = $this->target($ct);
        $when = $ct->call_at->format('H:i');
        $data = ['call_time_id' => $ct->id, 'project_id' => $ct->shootDay->project_id];
        if ($r->stage === 'escalation') {
            if ($ct->confirmed_at) {
                return;
            }
            foreach ($this->supervisors($ct) as $m) {
                $this->notifier->toMember($m, 'call_time.unconfirmed', $ct->member->user->name.' آفیش را تأیید نکرده است', 'ساعت حضور '.$when, $data, $r->channels, $ct);
            }
            $ct->update(['escalated_at' => now()]);

            return;
        }
        if ($r->stage === 'resend' && $ct->confirmed_at) {
            return;
        }
        $channels = $r->channels;
        $chatId = null;
        if (in_array('chat', $channels, true)) {
            $chatId = $this->chatReminder($ct, 'یادآوری آفیش: ساعت '.$when.($loc ? ' — '.$loc->title : ''));
        }
        $title = $r->stage === 'resend' ? 'آفیش شما هنوز تأیید نشده' : 'یادآوری آفیش';
        $body = 'ساعت حضور: '.$when.' — '.$ct->call_at->format('Y/m/d').($loc ? ' — '.$loc->title : '');
        $this->notifier->toMember($ct->member, 'call_time.reminder', $title, $body, $data + ['chat_message_id' => $chatId], $channels, $ct);
    }

    private function chatReminder(CallTime $ct, string $text): ?int
    {
        $setter = $ct->setter ?? ProjectMember::where('project_id', $ct->shootDay->project_id)->where('access_role', ProjectAccess::PLANNER)->first();
        if (! $setter || $setter->user_id === $ct->member->user_id) {
            return null;
        }
        $c = app(ConversationService::class)->direct($setter, $ct->member);
        $m = \App\Models\Message::create(['tenant_id' => $ct->tenant_id, 'conversation_id' => $c->id, 'sender_id' => $setter->id, 'kind' => 'system', 'body' => $text]);

        return $m->id;
    }

    /** Who hears about problems: the member's unit head, the planner(s) and the production manager. */
    public function supervisors(CallTime $ct)
    {
        $pid = $ct->shootDay->project_id;

        return ProjectMember::with('user')->where('project_id', $pid)->where(function ($q) use ($ct) {
            $q->whereIn('access_role', [ProjectAccess::PLANNER, ProjectAccess::PRODUCTION_MANAGER])
                ->orWhere(fn ($w) => $w->where('unit_id', $ct->member->unit_id)->where('level', 1));
        })->where('user_id', '!=', $ct->member->user_id)->get()->unique('user_id');
    }

    public function card(CallTime $ct): array
    {
        $loc = $ct->location ?? $ct->shootDay?->location;

        return $ct->only('id', 'shoot_day_id', 'member_id', 'call_at', 'status', 'confirmed_at', 'problem', 'arrived_at', 'last_distance_m', 'eta_minutes', 'last_ping_at', 'note') + [
            'member' => $ct->member?->card(),
            'location' => $loc ? $loc->only('id', 'title', 'lat', 'lng', 'address') : null,
            'last' => $ct->relationLoaded('lastPing') && $ct->lastPing ? ['lat' => $ct->lastPing->lat, 'lng' => $ct->lastPing->lng] : null,
        ];
    }

    private function broadcast(CallTime $ct): void
    {
        $ct->loadMissing('member.user', 'member.unit', 'member.role');
        rescue(fn () => broadcast(new CallTimeUpdated($ct->shoot_day_id, $this->card($ct->load('lastPing')))), report: false);
    }

    public static function haversine(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $r = 6371000;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        return 2 * $r * asin(min(1, sqrt($a)));
    }
}
