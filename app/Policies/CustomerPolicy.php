<?php

namespace App\Policies;

use App\Models\Customer;
use App\Models\User;
use App\Support\OrganizationContext;

class CustomerPolicy
{
    public function viewAny(User $user): bool
    {
        return OrganizationContext::organization() !== null;
    }

    public function view(User $user, Customer $customer): bool
    {
        return $this->sameOrganization($customer);
    }

    public function create(User $user): bool
    {
        return OrganizationContext::hasPermission('customers.manage');
    }

    public function update(User $user, Customer $customer): bool
    {
        return $this->sameOrganization($customer)
            && OrganizationContext::hasPermission('customers.manage');
    }

    public function delete(User $user, Customer $customer): bool
    {
        return $this->sameOrganization($customer)
            && OrganizationContext::hasPermission('customers.manage');
    }

    protected function sameOrganization(Customer $customer): bool
    {
        return OrganizationContext::organization()?->id === $customer->organization_id;
    }
}
