<?php

namespace App\Contracts;

interface PaymentGatewayInterface
{
    /**
     * @return array{session_token: string, provider: string}
     */
    public function createPaySession(string $invoiceNumber, int $amountCents, string $currency): array;
}
