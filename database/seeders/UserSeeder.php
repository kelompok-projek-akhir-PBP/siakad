<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // $superadmin = User::firstOrCreate(
        //     ['email' => 'superadmin@gmail.com'],
        //     [
        //         'name' => 'Superadmin',
        //         'password' => 'password',
        //     ]
        // );
        // $superadmin->assignRole('admin');

        $admin = User::firstOrCreate(
            ['email' => 'admin@gmail.com'],
            [
                'name' => 'Admin',
                'password' => 'password',
            ]
        );
        $admin->assignRole('admin');
    }
}
