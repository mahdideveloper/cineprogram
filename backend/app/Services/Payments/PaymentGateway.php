<?php

namespace App\Services\Payments;

interface PaymentGateway
{
    /**
     * Starts a payment. Amount is in rial. Returns ['track_id' => string, 'redirect' => url].
     *
     * @return array{track_id: string, redirect: string}
     */
    public function request(int $amountRial, string $callbackUrl, string $orderId, string $description, ?string $mobile = null): array;

    /**
     * Verifies a payment after the callback.
     *
     * @return array{paid: bool, ref_number: ?string, card_number: ?string, amount: ?int, raw: array}
     */
    public function verify(string $trackId): array;

    public function name(): string;
}
