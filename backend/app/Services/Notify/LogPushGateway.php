<?php

namespace App\Services\Notify;

use Illuminate\Support\Facades\Log;

class LogPushGateway implements PushGateway
{
    public static array $sent = [];

    public function send(array $tokens, string $title, ?string $body, array $data = []): ?string
    {
        static::$sent[] = compact('tokens', 'title', 'body', 'data');
        Log::info('[push] '.$title, ['tokens' => count($tokens)]);

        return 'log-push-'.count(static::$sent);
    }
}
