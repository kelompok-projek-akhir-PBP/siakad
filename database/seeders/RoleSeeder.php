<?php

namespace Database\Seeders;

use Database\Seeders\Concerns\SeedsWithRetry;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleSeeder extends Seeder
{
    use SeedsWithRetry;

    /**
     * Nama role tetap bahasa Inggris untuk guru/siswa karena kode memakai
     * hasRole('teacher') / hasRole('student'). Label "Guru"/"Siswa" sudah
     * ditampilkan di sidebar dan dashboard.
     */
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
