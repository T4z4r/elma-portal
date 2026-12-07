<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    private const PERMISSIONS = [
        'portal.access',
        'transactions.view', 'database.view', 'clients.view', 'clients.manage', 'billing.view', 'payouts.view', 'charges.view', 'payment-tests.view',
        'billing.close', 'billing.decide', 'payouts.manage', 'payment-tests.send', 'payment-tests.presets.manage', 'users.manage',
    ];

    private const ROLE_PERMISSIONS = [
        'super_admin' => self::PERMISSIONS,
        'ceo_admin' => ['portal.access', 'transactions.view', 'database.view', 'clients.view', 'clients.manage', 'billing.view', 'payouts.view', 'charges.view', 'payment-tests.view', 'billing.close', 'billing.decide', 'payment-tests.send', 'payment-tests.presets.manage'],
        'operations_admin' => ['portal.access', 'transactions.view', 'database.view', 'clients.view', 'clients.manage', 'billing.view', 'payouts.view', 'charges.view', 'payment-tests.view', 'billing.close', 'billing.decide', 'payment-tests.send', 'payment-tests.presets.manage'],
        'finance_admin' => ['portal.access', 'transactions.view', 'clients.view', 'billing.view', 'payouts.view', 'charges.view', 'billing.decide', 'payouts.manage'],
    ];

    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (self::PERMISSIONS as $name) {
            Permission::findOrCreate($name, 'web');
        }

        foreach (self::ROLE_PERMISSIONS as $name => $permissions) {
            Role::findOrCreate($name, 'web')->syncPermissions($permissions);
        }

        foreach (User::query()->where('is_admin', true)->get() as $user) {
            $role = $user->role === 'operations_admin' ? 'ceo_admin' : $user->role;
            if (isset(self::ROLE_PERMISSIONS[$role])) {
                $user->forceFill(['role' => $role])->save();
                $user->syncRoles([$role]);
            }
        }
    }
}
