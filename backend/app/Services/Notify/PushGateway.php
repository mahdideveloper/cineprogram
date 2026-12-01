<?php

namespace App\Services\Notify;

interface PushGateway
{
    /** @param string[] $tokens */
    public function send(array $tokens, string $title, ?string $body, array $data = []): ?string;
}
