<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\Payments\PaymentWebhookService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PaymentWebhookController extends Controller
{
    public function __construct(private PaymentWebhookService $webhookService) {}

    public function sandbox(Request $request): JsonResponse
    {
        $rawPayload = $request->getContent();
        if ($rawPayload === '' || $rawPayload === false) {
            $rawPayload = json_encode($request->all(), JSON_THROW_ON_ERROR);
        }

        $data = json_decode($rawPayload, true, 512, JSON_THROW_ON_ERROR);
        $signature = $request->header('X-Signature');

        $result = $this->webhookService->handleSandboxWebhook($data, $rawPayload, $signature);

        return $this->success($result, 'Webhook processed.');
    }
}
