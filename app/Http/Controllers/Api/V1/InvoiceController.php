<?php

namespace App\Http\Controllers\Api\V1;

use App\Contracts\PaymentGatewayInterface;
use App\Enums\InvoiceStatus;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\InvoiceResource;
use App\Models\Invoice;
use App\Models\Payment;
use App\Support\ActivityLogger;
use App\Support\OrganizationContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\QueryBuilder;

class InvoiceController extends Controller
{
    public function __construct(private PaymentGatewayInterface $paymentGateway) {}

    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Invoice::class);

        $invoices = QueryBuilder::for(Invoice::class)
            ->where('organization_id', OrganizationContext::organization()->id)
            ->with('customer')
            ->allowedFilters([
                AllowedFilter::exact('status'),
                AllowedFilter::partial('number'),
            ])
            ->allowedSorts(['due_at', 'created_at', 'number'])
            ->paginate($request->integer('per_page', 15));

        return $this->success([
            'items' => InvoiceResource::collection($invoices),
            'meta' => [
                'current_page' => $invoices->currentPage(),
                'last_page' => $invoices->lastPage(),
                'per_page' => $invoices->perPage(),
                'total' => $invoices->total(),
            ],
        ]);
    }

    public function show(Invoice $invoice): JsonResponse
    {
        $this->authorize('view', $invoice);

        return $this->success(new InvoiceResource($invoice->load('customer')));
    }

    public function paySession(Invoice $invoice): JsonResponse
    {
        $this->authorize('pay', $invoice);

        if ($invoice->status === InvoiceStatus::Paid) {
            return $this->success(null, 'Invoice is already paid.', 422);
        }

        $session = $this->paymentGateway->createPaySession(
            $invoice->number,
            $invoice->amount_cents,
            $invoice->currency,
        );

        $payment = Payment::query()->create([
            'invoice_id' => $invoice->id,
            'provider' => $session['provider'],
            'session_token' => $session['session_token'],
            'amount_cents' => $invoice->amount_cents,
            'currency' => $invoice->currency,
            'status' => PaymentStatus::Pending,
        ]);

        ActivityLogger::log('invoice.pay_session_created', auth()->user(), OrganizationContext::organization(), $payment);

        return $this->success([
            'payment_id' => $payment->id,
            'session_token' => $payment->session_token,
            'provider' => $payment->provider,
        ], 'Payment session created.');
    }
}
