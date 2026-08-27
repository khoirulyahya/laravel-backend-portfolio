<?php

namespace Tests\Feature\WorkOrders;

use App\Models\WorkOrder;
use Tests\TestCase;

class WorkOrderTransitionTest extends TestCase
{
    public function test_illegal_work_order_transition_is_rejected(): void
    {
        $organization = $this->demoOrganization();
        $workOrder = WorkOrder::query()->where('organization_id', $organization->id)->firstOrFail();

        $this->actingAsUser($this->ownerUser(), $organization)
            ->postJson("/api/v1/work-orders/{$workOrder->id}/transition", [
                'status' => 'done',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['status']);
    }
}
