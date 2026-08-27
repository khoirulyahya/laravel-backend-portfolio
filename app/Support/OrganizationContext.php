<?php

namespace App\Support;

use App\Models\Organization;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;

class OrganizationContext
{
    protected static ?Organization $organization = null;

    protected static ?Role $role = null;

    public static function set(Organization $organization, Role $role): void
    {
        self::$organization = $organization;
        self::$role = $role;
    }

    public static function organization(): ?Organization
    {
        return self::$organization;
    }

    public static function role(): ?Role
    {
        return self::$role;
    }

    public static function resolve(User $user, Request $request): void
    {
        $memberships = $user->organizations()->withPivot('role_id')->get();

        if ($memberships->isEmpty()) {
            self::$organization = null;
            self::$role = null;

            return;
        }

        $organizationId = $request->header('X-Organization-Id')
            ?? $request->query('organization_id');

        $organization = $organizationId
            ? $memberships->firstWhere('id', (int) $organizationId)
            : $memberships->first();

        if (! $organization) {
            abort(403, 'Organization not accessible.');
        }

        self::$organization = $organization;
        self::$role = Role::query()->with('permissions')->find($organization->pivot->role_id);
    }

    public static function hasPermission(string $permission): bool
    {
        return self::$role?->hasPermission($permission) ?? false;
    }

    public static function reset(): void
    {
        self::$organization = null;
        self::$role = null;
    }
}
