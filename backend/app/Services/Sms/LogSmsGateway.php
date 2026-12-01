<?php

namespace App\Services\Sms;

use Illuminate\Support\Facades\Log;

/** Local and test driver: writes messages to the log instead of sending them. */
class LogSmsGateway implements SmsGateway
{
    public static array $sent = [];

    public function sendOtp(string $phone, string $code): ?string
    {
        return $this->send($phone, "کد ورود سینه‌پروگرام: {$code}");
    }

    public function send(string $phone, string $text): ?string
    {
        static::$sent[] = ['phone' => $phone, 'text' => $text];
        Log::info('[sms] '.$phone.': '.$text);

        return 'log-'.count(static::$sent);
    }
}
