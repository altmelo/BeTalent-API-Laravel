<?php

namespace App\Services\Gateways;

interface GatewayInterface
{
    /**
     * Process a payment charge.
     *
     * @param  array{amount: int, name: string, email: string, cardNumber: string, cvv: string}  $data
     * @return array{external_id: string, status: string, card_last_numbers: string}
     *
     * @throws \App\Services\Gateways\GatewayException
     */
    public function charge(array $data): array;

    /**
     * Refund a previously charged transaction.
     *
     * @param  string  $externalId
     *
     * @throws \App\Services\Gateways\GatewayException
     */
    public function refund(string $externalId): void;
}
