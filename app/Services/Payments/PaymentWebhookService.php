<?php

namespace App\Services\Payments;

use App\Enums\InvoiceStatus;
use App\Enums\PaymentStatus;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\PaymentWebhookEvent;
use App\Support\ActivityLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PaymentWebhookService
{
    public function verifySignature(string $payload, ?string $signature): bool
    {
        if (! $signature) {
            return false;
        }

        $expected = hash_hmac('sha256', $payload, config('opsledger.payment_webhook_secret'));

        return hash_equals($expected, $signature);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function handleSandboxWebhook(array $data, string $rawPayload, ?string $signature): array
    {
        $signatureValid = $this->verifySignature($rawPayload, $signature);
        $idempotencyKey = $data['idempotency_key'] ?? null;

        if (! $idempotencyKey) {
            throw ValidationException::withMessages([
                'idempotency_key' => ['Idempotency key is required.'],
            ]);
        }

        $payloadHash = hash('sha256', $rawPayload);

        $existing = PaymentWebhookEvent::query()
            ->where('idempotency_key', $idempotencyKey)
            ->first();

        if ($existing) {
            return [
                'processed' => false,
                'reason' => 'duplicate',
                'signature_valid' => $existing->signature_valid,
            ];
        }

        if (! $signatureValid) {
            PaymentWebhookEvent::query()->create([
                'provider' => 'sandbox',
                'idempotency_key' => $idempotencyKey,
                'signature_valid' => false,
                'payload_hash' => $payloadHash,
                'payload' => $data,
            ]);

            throw ValidationException::withMessages([
                'signature' => ['Invalid webhook signature.'],
            ]);
        }

        return DB::transaction(function () use ($data, $idempotencyKey, $payloadHash) {
            PaymentWebhookEvent::query()->create([
                'provider' => 'sandbox',
                'idempotency_key' => $idempotencyKey,
                'signature_valid' => true,
                'payload_hash' => $payloadHash,
                'processed_at' => now(),
                'payload' => $data,
            ]);

            $payment = Payment::query()->findOrFail($data['payment_id']);
            $invoice = Invoice::query()->lockForUpdate()->findOrFail($payment->invoice_id);

            if ($payment->status === PaymentStatus::Completed) {
                return ['processed' => false, 'reason' => 'already_paid'];
            }

            $payment->update([
                'status' => PaymentStatus::Completed,
                'provider_reference' => $data['provider_reference'] ?? $payment->provider_reference,
            ]);

            $invoice->update([
                'status' => InvoiceStatus::Paid,
                'paid_at' => now(),
            ]);

            ActivityLogger::log('payment.completed', null, $invoice->organization, $payment);

            return ['processed' => true, 'invoice_id' => $invoice->id];
        });
    }
}
