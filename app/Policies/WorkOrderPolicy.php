<?php

namespace App\Policies;

use App\Models\User;
use App\Models\WorkOrder;
use App\Support\OrganizationContext;

class WorkOrderPolicy
{
    public function viewAny(User $user): bool
    {
        return OrganizationContext::organization() !== null;
    }

    public function view(User $user, WorkOrder $workOrder): bool
    {
        return $this->sameOrganization($workOrder);
    }

    public function create(User $user): bool
    {
        return OrganizationContext::hasPermission('work_orders.manage');
    }

    public function update(User $user, WorkOrder $workOrder): bool
    {
        return $this->sameOrganization($workOrder)
            && OrganizationContext::hasPermission('work_orders.manage');
    }

    public function delete(User $user, WorkOrder $workOrder): bool
    {
        return $this->sameOrganization($workOrder)
            && OrganizationContext::hasPermission('work_orders.manage');
    }

    public function transition(User $user, WorkOrder $workOrder): bool
    {
        if (! $this->sameOrganization($workOrder)) {
            return false;
        }

        if (OrganizationContext::hasPermission('work_orders.manage')) {
            return true;
        }

        return OrganizationContext::hasPermission('work_orders.execute')
            && $workOrder->assignee_id === $user->id;
    }

    protected function sameOrganization(WorkOrder $workOrder): bool
    {
        return OrganizationContext::organization()?->id === $workOrder->organization_id;
    }
}
