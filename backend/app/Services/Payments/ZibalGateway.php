<?php

namespace App\Services\Payments;

use Illuminate\Support\Facades\Http;
use RuntimeException;

/** Zibal (https://docs.zibal.ir). Merchant "zibal" works as a sandbox. */
class ZibalGateway implements PaymentGateway
{
    public function __construct(private array $config) {}

    public function name(): string
    {
        return 'zibal';
    }

    public function request(int $amountRial, string $callbackUrl, string $orderId, string $description, ?string $mobile = null): array
    {
        $res = Http::timeout(20)->post($this->url('/v1/request'), array_filter([
            'merchant' => $this->config['merchant'],
            'amount' => $amountRial,
            'callbackUrl' => $callbackUrl,
            'description' => $description,
            'orderId' => $orderId,
            'mobile' => $mobile,
        ]))->json();

        if ((int) ($res['result'] ?? 0) !== 100) {
            throw new RuntimeException('Zibal request failed: '.($res['message'] ?? 'unknown'));
        }

        return ['track_id' => (string) $res['trackId'], 'redirect' => $this->url('/start/'.$res['trackId'])];
    }

    public function verify(string $trackId): array
    {
        $res = Http::timeout(20)->post($this->url('/v1/verify'), [
            'merchant' => $this->config['merchant'],
            'trackId' => $trackId,
        ])->json() ?? [];

        $result = (int) ($res['result'] ?? 0);

        return [
            'paid' => in_array($result, [100, 201], true),
            'ref_number' => isset($res['refNumber']) ? (string) $res['refNumber'] : null,
            'card_number' => $res['cardNumber'] ?? null,
            'amount' => isset($res['amount']) ? (int) $res['amount'] : null,
            'raw' => $res,
        ];
    }

    private function url(string $path): string
    {
        return rtrim($this->config['base_url'] ?? 'https://gateway.zibal.ir', '/').$path;
    }
}
