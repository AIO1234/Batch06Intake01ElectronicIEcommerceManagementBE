<?php

namespace App\Helper;

use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;



class helper
{

    public static function createPermissions()
    {
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        $permissions = [
            // stock Management
            ['name' => 'view stock', 'guard_name' => 'api'],
            ['name' => 'Add Item', 'guard_name' => 'api'],
            ['name' => 'update item', 'guard_name' => 'api'],
            ['name' => 'disable item', 'guard_name' => 'api'],
            ['name' => 'issue item', 'guard_name' => 'api'],

            // User Management
            ['name' => 'login', 'guard_name' => 'api'],
            ['name' => 'create users', 'guard_name' => 'api'],
            ['name' => 'update users', 'guard_name' => 'api'],
            ['name' => 'delete users', 'guard_name' => 'api'],
        ];

        foreach ($permissions as $permission) {
            Permission::updateOrCreate(['name' => $permission['name']], $permission);
        }
    }

    public static function createRoles()
    {
        $manager = Role::updateOrCreate(['name' => 'stockmanager', 'guard_name' => 'api']);
        $manager->syncPermissions(['view stock', 'Add Item', 'update item', 'disable item','issue item']);

        $cashierRole = Role::updateOrCreate(['name' => 'Cashier', 'guard_name' => 'api']);
        $cashierRole->syncPermissions(['view stock', 'issue item']);

        $adminRole = Role::updateOrCreate(['name' => 'Admin', 'guard_name' => 'api']);
        $adminRole->syncPermissions(['login', 'create users', 'update users', 'delete users']);

        $superAdminRole = Role::updateOrCreate(['name' => 'Super Admin', 'guard_name' => 'api']);
        $superAdminRole->givePermissionTo(Permission::all());
    }
}