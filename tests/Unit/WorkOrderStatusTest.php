<?php

namespace Tests\Unit;

use App\Enums\WorkOrderStatus;
use Tests\TestCase;

class WorkOrderStatusTest extends TestCase
{
    public function test_open_can_transition_to_assigned_or_cancelled(): void
    {
        $status = WorkOrderStatus::Open;

        $this->assertTrue($status->canTransitionTo(WorkOrderStatus::Assigned));
        $this->assertTrue($status->canTransitionTo(WorkOrderStatus::Cancelled));
        $this->assertFalse($status->canTransitionTo(WorkOrderStatus::Done));
    }
}
