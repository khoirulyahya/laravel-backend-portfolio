<?php

namespace App\Services\WorkOrders;

use App\Enums\InvoiceStatus;
use App\Enums\WorkOrderStatus;
use App\Models\Invoice;
use App\Models\User;
use App\Models\WorkOrder;
use App\Models\WorkOrderEvent;
use App\Support\ActivityLogger;
use App\Support\OrganizationContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class WorkOrderTransitionService
{
    public function transition(WorkOrder $workOrder, WorkOrderStatus $target, ?User $user = null, ?string $note = null): WorkOrder
    {
        $current = $workOrder->status;

        if (! $current->canTransitionTo($target)) {
            throw ValidationException::withMessages([
                'status' => ["Cannot transition from {$current->value} to {$target->value}."],
            ]);
        }

        return DB::transaction(function () use ($workOrder, $current, $target, $user, $note) {
            $workOrder->update([
                'status' => $target,
                'completed_at' => $target === WorkOrderStatus::Done ? now() : $workOrder->completed_at,
            ]);

            WorkOrderEvent::query()->create([
                'work_order_id' => $workOrder->id,
                'user_id' => $user?->id,
                'from_status' => $current->value,
                'to_status' => $target->value,
                'note' => $note,
            ]);

            if ($target === WorkOrderStatus::Done) {
                $this->createDraftInvoice($workOrder);
            }

            ActivityLogger::log(
                'work_order.transitioned',
                $user,
                OrganizationContext::organization(),
                $workOrder,
                ['from' => $current->value, 'to' => $target->value]
            );

            return $workOrder->fresh(['customer', 'assignee', 'events']);
        });
    }

    protected function createDraftInvoice(WorkOrder $workOrder): Invoice
    {
        $existing = Invoice::query()
            ->where('work_order_id', $workOrder->id)
            ->where('status', '!=', InvoiceStatus::Cancelled->value)
            ->exists();

        if ($existing) {
            return Invoice::query()->where('work_order_id', $workOrder->id)->first();
        }

        $number = 'INV-'.str_pad((string) $workOrder->id, 6, '0', STR_PAD_LEFT);

        return Invoice::query()->create([
            'organization_id' => $workOrder->organization_id,
            'customer_id' => $workOrder->customer_id,
            'work_order_id' => $workOrder->id,
            'number' => $number,
            'currency' => 'USD',
            'amount_cents' => config('opsledger.default_invoice_amount_cents'),
            'status' => InvoiceStatus::Draft,
            'due_at' => now()->addDays(14),
        ]);
    }
}
