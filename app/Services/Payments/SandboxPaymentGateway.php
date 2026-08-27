<?php

namespace App\Services\Payments;

use App\Contracts\PaymentGatewayInterface;
use Illuminate\Support\Str;

class SandboxPaymentGateway implements PaymentGatewayInterface
{
    public function createPaySession(string $invoiceNumber, int $amountCents, string $currency): array
    {
        return [
            'provider' => 'sandbox',
            'session_token' => 'sess_'.Str::uuid()->toString(),
        ];
    }
}
