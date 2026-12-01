<?php

namespace App\Services\Notify;

use App\Models\Delivery;
use App\Models\ProjectMember;
use App\Models\User;
use App\Notifications\InAppNotification;
use App\Services\Sms\SmsGateway;
use App\Support\Tenancy\TenantContext;
use Illuminate\Database\Eloquent\Model;
use Throwable;

/**
 * One place to notify people on every channel (in-app, push, SMS, chat) and to
 * record a delivery row per channel so senders can see what reached whom.
 */
class Notifier
{
    public function __construct(private SmsGateway $sms, private PushGateway $push, private TenantContext $tenant) {}

    public function toMember(ProjectMember $member, string $type, string $title, ?string $body = null, array $data = [], ?array $channels = null, ?Model $subject = null): array
    {
        return $this->toUser($member->user, $type, $title, $body, $data + ['project_id' => $member->project_id], $channels, $subject);
    }

    /** @return Delivery[] */
    public function toUser(User $user, string $type, string $title, ?string $body = null, array $data = [], ?array $channels = null, ?Model $subject = null): array
    {
        $channels ??= ['in_app', 'push'];
        // Users may turn off push/SMS for routine updates; call-time alerts always go out.
        if (! str_starts_with($type, 'call_time.')) {
            $prefs = $user->notification_prefs ?? [];
            $channels = array_values(array_filter($channels, fn ($c) => $c === 'in_app' || ($prefs[$c] ?? true)));
        }
        $deliveries = [];

        foreach ($channels as $channel) {
            $delivery = new Delivery([
                'tenant_id' => $this->tenant->id(),
                'user_id' => $user->id,
                'type' => $type,
                'channel' => $channel,
            ]);
            if ($subject) {
                $delivery->subject()->associate($subject);
            }

            try {
                $delivery->provider_id = match ($channel) {
                    'in_app' => $this->inApp($user, $type, $title, $body, $data),
                    'push' => $this->push->send($user->devices()->pluck('push_token')->all(), $title, $body, $data + ['type' => $type]),
                    'sms' => $this->sms->send($user->phone, trim($title."\n".$body)),
                    'chat' => $data['chat_message_id'] ?? null,
                    default => null,
                };
                $delivery->status = 'sent';
            } catch (Throwable $e) {
                $delivery->status = 'failed';
                $delivery->error = mb_substr($e->getMessage(), 0, 500);
            }

            $delivery->save();
            $deliveries[] = $delivery;
        }

        return $deliveries;
    }

    private function inApp(User $user, string $type, string $title, ?string $body, array $data): string
    {
        rescue(fn () => $user->notify(new InAppNotification($type, $title, $body, $data)));

        return (string) $user->notifications()->latest()->value('id');
    }
}
