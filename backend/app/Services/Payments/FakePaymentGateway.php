<?php

namespace App\Services\Payments;

use Illuminate\Support\Str;

/** Local/test gateway: redirects straight back to the callback as paid. */
class FakePaymentGateway implements PaymentGateway
{
    public function name(): string
    {
        return 'fake';
    }

    public function request(int $amountRial, string $callbackUrl, string $orderId, string $description, ?string $mobile = null): array
    {
        $track = 'fake-'.Str::random(12);
        $sep = str_contains($callbackUrl, '?') ? '&' : '?';

        return ['track_id' => $track, 'redirect' => $callbackUrl.$sep.http_build_query(['trackId' => $track, 'success' => 1, 'orderId' => $orderId])];
    }

    public function verify(string $trackId): array
    {
        $paid = str_starts_with($trackId, 'fake-');

        return ['paid' => $paid, 'ref_number' => $paid ? (string) random_int(100000, 999999) : null, 'card_number' => '6037****1234', 'amount' => null, 'raw' => []];
    }
}
