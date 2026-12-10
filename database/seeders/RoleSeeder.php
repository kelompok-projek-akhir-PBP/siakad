<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

class RoleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $roles = ['admin', 'student', 'teacher', 'staff-akademik', 'staff-keuangan'];

        foreach ($roles as $role) {
            Role::firstOrCreate(['name' => $role, 'guard_name' => 'web']);
        }

        // Remove roles that were replaced (superadmin, generic staff, bendahara).
        Role::whereIn('name', ['superadmin', 'staff', 'bendahara'])->delete();
    }
}
