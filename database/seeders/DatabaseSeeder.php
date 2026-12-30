<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Helper\helper;
use Modules\UserManagement\app\Models\User;


class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        helper::createPermissions();
        helper::createRoles();

        //super admin role

        $superAdminUser = User::factory()->create([
            'email' => 'superadmin@example.com',
            'password' => 'passSadmin',
        ]);
        $superAdminUser->assignRole('Super Admin');

        //admin role

        $adminRole = User::factory()->create([
            'email' => 'admin@example.com',
            'password' => 'passAdmin',
        ]);
        $adminRole->assignRole('Admin');

        //stock manager role

        $manager = User::factory()->create([
            'email' => 'or@example.com',
            'password' => 'password',
        ]);
        $manager->assignRole('stockmanager');

       // cashier Role

         $cashierRole = User::factory()->create([
            'email' => 'cashier@example.com',
            'password' => 'password',
        ]);
         $cashierRole->assignRole('Cashier');
    }
}
