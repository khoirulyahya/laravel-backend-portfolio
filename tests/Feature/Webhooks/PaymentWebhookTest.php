<?php

namespace Tests\Feature\Webhooks;

use App\Enums\InvoiceStatus;
use App\Enums\PaymentStatus;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\PaymentWebhookEvent;
use Tests\TestCase;

class PaymentWebhookTest extends TestCase
{
    public function test_webhook_rejects_invalid_signature(): void
    {
        $invoice = Invoice::query()->firstOrFail();
        $payment = Payment::query()->create([
            'invoice_id' => $invoice->id,
            'provider' => 'sandbox',
            'session_token' => 'sess_test',
            'amount_cents' => $invoice->amount_cents,
            'currency' => $invoice->currency,
            'status' => PaymentStatus::Pending,
        ]);

        $payload = json_encode([
            'idempotency_key' => 'key-invalid-sig',
            'payment_id' => $payment->id,
            'provider_reference' => 'ref-1',
        ], JSON_THROW_ON_ERROR);

        $this->postJson('/api/v1/webhooks/payments/sandbox', json_decode($payload, true), [
            'X-Signature' => 'invalid',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['signature']);
    }

    public function test_webhook_idempotency_prevents_double_payment(): void
    {
        $invoice = Invoice::query()->firstOrFail();
        $payment = Payment::query()->create([
            'invoice_id' => $invoice->id,
            'provider' => 'sandbox',
            'session_token' => 'sess_test2',
            'amount_cents' => $invoice->amount_cents,
            'currency' => $invoice->currency,
            'status' => PaymentStatus::Pending,
        ]);

        $payload = [
            'idempotency_key' => 'key-idempotent-1',
            'payment_id' => $payment->id,
            'provider_reference' => 'ref-abc',
        ];

        $rawPayload = json_encode($payload, JSON_THROW_ON_ERROR);
        $signature = hash_hmac('sha256', $rawPayload, config('opsledger.payment_webhook_secret'));

        $headers = ['X-Signature' => $signature];

        $first = $this->postJson('/api/v1/webhooks/payments/sandbox', $payload, $headers);

        $first->assertOk()
            ->assertJsonPath('data.processed', true);

        $second = $this->postJson('/api/v1/webhooks/payments/sandbox', $payload, $headers);

        $second->assertOk()
            ->assertJsonPath('data.processed', false)
            ->assertJsonPath('data.reason', 'duplicate');

        $invoice->refresh();
        $payment->refresh();

        $this->assertEquals(InvoiceStatus::Paid, $invoice->status);
        $this->assertEquals(PaymentStatus::Completed, $payment->status);
        $this->assertEquals(1, PaymentWebhookEvent::query()->where('idempotency_key', 'key-idempotent-1')->count());
    }
}
