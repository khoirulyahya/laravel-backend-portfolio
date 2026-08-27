<?php

namespace Tests;

use App\Models\Organization;
use App\Models\Role;
use App\Models\User;
use App\Support\OrganizationContext;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Tymon\JWTAuth\Facades\JWTAuth;

abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    protected function actingAsUser(User $user, ?Organization $organization = null): self
    {
        $token = JWTAuth::fromUser($user);
        OrganizationContext::reset();

        $headers = ['Authorization' => "Bearer {$token}"];

        if ($organization) {
            $headers['X-Organization-Id'] = (string) $organization->id;
        }

        return $this->withHeaders($headers);
    }

    protected function demoOrganization(): Organization
    {
        return Organization::query()->where('slug', 'acme-field-services')->firstOrFail();
    }

    protected function ownerUser(): User
    {
        return User::query()->where('email', 'owner@example.test')->firstOrFail();
    }

    protected function attachUserToOrganization(User $user, Organization $organization, string $roleName): void
    {
        $role = Role::query()->where('name', $roleName)->firstOrFail();
        $organization->users()->syncWithoutDetaching([
            $user->id => ['role_id' => $role->id],
        ]);
    }
}
