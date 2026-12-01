<?php

namespace App\Services\Sms;

interface SmsGateway
{
    /** Send a one-time code. Returns a provider message id or null. */
    public function sendOtp(string $phone, string $code): ?string;

    /** Send a plain text message (reminders, alerts). */
    public function send(string $phone, string $text): ?string;
}
