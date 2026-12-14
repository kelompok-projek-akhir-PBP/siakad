<?php

namespace Database\Seeders;

use Database\Seeders\Concerns\SeedsWithRetry;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleSeeder extends Seeder
{
    use SeedsWithRetry;

    public const ROLES = ['superadmin', 'admin', 'staff', 'teacher', 'student'];

    public function run(): void
    {
        $this->step('Role (superadmin, admin, staff, guru, siswa)', function () {
            app(PermissionRegistrar::class)->forgetCachedPermissions();

            foreach (self::ROLES as $role) {
                Role::findOrCreate($role, 'web');
            }
        });
    }
}
