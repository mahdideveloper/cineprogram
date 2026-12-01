<?php

namespace App\Services\Notify;

use Illuminate\Support\Facades\Http;

/** Expo push service (works for both Android/FCM and iOS/APNs through Expo). */
class ExpoPushGateway implements PushGateway
{
    public function send(array $tokens, string $title, ?string $body, array $data = []): ?string
    {
        if ($tokens === []) {
            return null;
        }
        $messages = array_map(fn ($t) => ['to' => $t, 'title' => $title, 'body' => $body, 'data' => $data, 'sound' => 'default', 'priority' => 'high'], $tokens);
        $response = Http::timeout(15)->post(config('cineprogram.push.expo_url'), $messages)->throw();

        return (string) data_get($response->json(), 'data.0.id');
    }
}
