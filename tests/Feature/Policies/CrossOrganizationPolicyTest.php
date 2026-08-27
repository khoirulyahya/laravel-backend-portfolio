<?php

namespace Tests\Feature\Policies;

use App\Models\Customer;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CrossOrganizationPolicyTest extends TestCase
{
    public function test_user_cannot_view_customer_from_another_organization(): void
    {
        $otherOrg = Organization::query()->create([
            'name' => 'Other Org',
            'slug' => 'other-org',
        ]);

        $intruder = User::query()->create([
            'name' => 'Intruder',
            'email' => 'intruder@example.test',
            'password' => Hash::make('Password123!'),
        ]);

        $this->attachUserToOrganization($intruder, $this->demoOrganization(), 'owner');

        $foreignCustomer = Customer::query()->create([
            'organization_id' => $otherOrg->id,
            'name' => 'Foreign Customer',
        ]);

        $this->actingAsUser($intruder, $this->demoOrganization())
            ->getJson("/api/v1/customers/{$foreignCustomer->id}")
            ->assertForbidden();
    }
}
