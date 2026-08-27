<?php

namespace App\Policies;

use App\Models\Invoice;
use App\Models\User;
use App\Support\OrganizationContext;

class InvoicePolicy
{
    public function viewAny(User $user): bool
    {
        return OrganizationContext::organization() !== null;
    }

    public function view(User $user, Invoice $invoice): bool
    {
        return $this->sameOrganization($invoice);
    }

    public function pay(User $user, Invoice $invoice): bool
    {
        return $this->sameOrganization($invoice)
            && OrganizationContext::hasPermission('invoices.pay');
    }

    protected function sameOrganization(Invoice $invoice): bool
    {
        return OrganizationContext::organization()?->id === $invoice->organization_id;
    }
}
