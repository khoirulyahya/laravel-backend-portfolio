<?php

namespace Database\Seeders;

use App\Enums\InvoiceStatus;
use App\Enums\RoleName;
use App\Enums\WorkOrderPriority;
use App\Enums\WorkOrderStatus;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Organization;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Models\WorkOrder;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedRolesAndPermissions();

        $organization = Organization::query()->create([
            'name' => 'Acme Field Services',
            'slug' => 'acme-field-services',
        ]);

        $ownerRole = Role::query()->where('name', RoleName::Owner->value)->firstOrFail();
        $dispatcherRole = Role::query()->where('name', RoleName::Dispatcher->value)->firstOrFail();
        $technicianRole = Role::query()->where('name', RoleName::Technician->value)->firstOrFail();

        $owner = User::query()->create([
            'name' => 'Demo Owner',
            'email' => 'owner@example.test',
            'password' => Hash::make('Password123!'),
        ]);

        $dispatcher = User::query()->create([
            'name' => 'Demo Dispatcher',
            'email' => 'dispatcher@example.test',
            'password' => Hash::make('Password123!'),
        ]);

        $technician = User::query()->create([
            'name' => 'Demo Technician',
            'email' => 'technician@example.test',
            'password' => Hash::make('Password123!'),
        ]);

        $organization->users()->attach($owner->id, ['role_id' => $ownerRole->id]);
        $organization->users()->attach($dispatcher->id, ['role_id' => $dispatcherRole->id]);
        $organization->users()->attach($technician->id, ['role_id' => $technicianRole->id]);

        $customers = collect([
            ['name' => 'Northwind Apartments', 'email' => 'contact@northwind.example.test'],
            ['name' => 'BlueSky Retail', 'email' => 'ops@bluesky.example.test'],
            ['name' => 'Harbor Medical', 'email' => 'facilities@harbor.example.test'],
        ])->map(fn (array $data) => Customer::query()->create([
            ...$data,
            'organization_id' => $organization->id,
            'phone' => '555-0100',
            'address_line1' => '100 Main St',
            'city' => 'Springfield',
            'postal_code' => '62701',
        ]));

        $workOrders = [
            [
                'code' => 'WO-1001',
                'title' => 'HVAC maintenance',
                'status' => WorkOrderStatus::Assigned,
                'priority' => WorkOrderPriority::High,
                'assignee_id' => $technician->id,
            ],
            [
                'code' => 'WO-1002',
                'title' => 'Electrical inspection',
                'status' => WorkOrderStatus::InProgress,
                'priority' => WorkOrderPriority::Normal,
                'assignee_id' => $technician->id,
            ],
            [
                'code' => 'WO-1003',
                'title' => 'Plumbing repair',
                'status' => WorkOrderStatus::Open,
                'priority' => WorkOrderPriority::Urgent,
                'assignee_id' => null,
            ],
        ];

        foreach ($workOrders as $index => $data) {
            WorkOrder::query()->create([
                ...$data,
                'organization_id' => $organization->id,
                'customer_id' => $customers[$index % $customers->count()]->id,
                'description' => 'Demo work order for portfolio seed data.',
                'scheduled_for' => now()->addDays($index + 1),
            ]);
        }

        Invoice::query()->create([
            'organization_id' => $organization->id,
            'customer_id' => $customers->first()->id,
            'work_order_id' => null,
            'number' => 'INV-000001',
            'currency' => 'USD',
            'amount_cents' => 25000,
            'status' => InvoiceStatus::Sent,
            'due_at' => now()->subDays(3),
        ]);
    }

    protected function seedRolesAndPermissions(): void
    {
        $permissions = collect([
            'customers.manage',
            'work_orders.manage',
            'work_orders.execute',
            'invoices.view',
            'invoices.pay',
        ])->map(fn (string $name) => Permission::query()->firstOrCreate(['name' => $name]));

        $roles = [
            RoleName::Owner->value => $permissions->pluck('id')->all(),
            RoleName::Dispatcher->value => $permissions->whereIn('name', [
                'customers.manage',
                'work_orders.manage',
                'invoices.view',
                'invoices.pay',
            ])->pluck('id')->all(),
            RoleName::Technician->value => $permissions->whereIn('name', [
                'work_orders.execute',
                'invoices.view',
            ])->pluck('id')->all(),
        ];

        foreach ($roles as $roleName => $permissionIds) {
            $role = Role::query()->firstOrCreate(['name' => $roleName]);
            $role->permissions()->sync($permissionIds);
        }
    }
}
