<?php

namespace Database\Factories;

use App\Enums\InvoiceStatus;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Organization;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Invoice>
 */
class InvoiceFactory extends Factory
{
    public function definition(): array
    {
        return [
            'organization_id' => Organization::factory(),
            'customer_id' => Customer::factory(),
            'work_order_id' => null,
            'number' => 'INV-'.fake()->unique()->numerify('######'),
            'currency' => 'USD',
            'amount_cents' => 15000,
            'status' => InvoiceStatus::Draft,
            'due_at' => now()->addDays(14),
            'paid_at' => null,
        ];
    }
}
