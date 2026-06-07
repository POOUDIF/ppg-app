<?php

use App\Models\Role;
use App\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run()
    {
        $superAdminRole = Role::where('slug', 'super_admin')->first();
        $adminRole      = Role::where('slug', 'admin')->first();

        User::updateOrCreate(
            ['email' => 'superadmin@ppg.com'],
            [
                'name'     => 'Super Admin',
                'password' => Hash::make('password'),
                'role_id'  => $superAdminRole ? $superAdminRole->id : null,
                'is_active' => true,
            ]
        );

        User::updateOrCreate(
            ['email' => 'admin@ppg.com'],
            [
                'name'     => 'Admin PPG',
                'password' => Hash::make('password'),
                'role_id'  => $adminRole ? $adminRole->id : null,
                'is_active' => true,
            ]
        );
    }
}
