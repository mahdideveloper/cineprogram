<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\BroadcastMessage;
use Illuminate\Notifications\Notification;

class InAppNotification extends Notification
{
    public function __construct(public string $type, public string $title, public ?string $body, public array $data = []) {}

    public function via(object $notifiable): array
    {
        return config('broadcasting.default') === 'reverb' ? ['database', 'broadcast'] : ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return ['type' => $this->type, 'title' => $this->title, 'body' => $this->body, 'data' => $this->data];
    }

    public function toBroadcast(object $notifiable): BroadcastMessage
    {
        return new BroadcastMessage($this->toArray($notifiable));
    }

    public function databaseType(object $notifiable): string
    {
        return $this->type;
    }
}
