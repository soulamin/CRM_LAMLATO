<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\PermissionRegistrar;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissions = [
            'crm.access',
            'crm.manage_all',
            'accounts.manage',
            'contacts.manage',
            'leads.manage',
            'opportunities.manage',
            'activities.manage',
            'tasks.manage',
            'users.manage',
            'custom_fields.manage',
        ];

        $permissionModels = [];

        foreach ($permissions as $permission) {
            $permissionModels[] = Permission::query()->firstOrCreate([
                'name' => $permission,
                'guard_name' => 'web',
            ]);
        }

        $adminRole = Role::findOrCreate('admin', 'web');
        $managerRole = Role::findOrCreate('gerente', 'web');
        $sellerRole = Role::findOrCreate('vendedor', 'web');

        $adminRole->syncPermissions($permissionModels);
        $managerRole->syncPermissions(array_values(array_filter($permissionModels, fn ($p) => $p->name !== 'users.manage')));
        $sellerRole->syncPermissions(array_values(array_filter($permissionModels, fn ($p) => ! in_array($p->name, ['crm.manage_all', 'users.manage', 'custom_fields.manage'], true))));

        $admin = User::query()->firstOrCreate(
            ['email' => 'admin@crm.local'],
            [
                'name' => 'Admin',
                'password' => Hash::make('password'),
            ]
        );

        $admin->assignRole($adminRole);
    }
}
