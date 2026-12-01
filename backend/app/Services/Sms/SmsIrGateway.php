<?php

namespace App\Services\Sms;

use Illuminate\Support\Facades\Http;

/** SMS.ir REST API v1 (https://app.sms.ir/developer). */
class SmsIrGateway implements SmsGateway
{
    public function __construct(private array $config) {}

    private function client()
    {
        return Http::baseUrl($this->config['base_url'])
            ->withHeaders(['x-api-key' => $this->config['api_key'], 'Accept' => 'application/json'])
            ->timeout(15);
    }

    public function sendOtp(string $phone, string $code): ?string
    {
        $response = $this->client()->post('/send/verify', [
            'mobile' => $phone,
            'templateId' => (int) $this->config['otp_template_id'],
            'parameters' => [['name' => 'CODE', 'value' => $code]],
        ])->throw();

        return (string) data_get($response->json(), 'data.messageId');
    }

    public function send(string $phone, string $text): ?string
    {
        $response = $this->client()->post('/send/bulk', [
            'lineNumber' => $this->config['line_number'],
            'messageText' => $text,
            'mobiles' => [$phone],
        ])->throw();

        return (string) data_get($response->json(), 'data.messageIds.0');
    }
}
