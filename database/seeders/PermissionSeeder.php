<?php

namespace Database\Seeders;

use Database\Seeders\Concerns\SeedsWithRetry;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class PermissionSeeder extends Seeder
{
    use SeedsWithRetry;

    private const RESOURCES = [
        'master-data' => ['academic-year', 'semester', 'major', 'subject', 'period-slot', 'student', 'teacher'],
        'academic' => ['classroom', 'teaching-assignment', 'schedule'],
        'administration' => ['user', 'role'],
    ];

    private const ACTIONS = ['view', 'create', 'edit', 'delete'];

    private const EXTRA = ['lms.mengajar', 'lms.belajar', 'cbt.kelola', 'cbt.ikut', 'profile.view', 'profile.edit'];

    public function run(): void
    {
        $this->step('Permission & hak akses tiap role', function () {
            app(PermissionRegistrar::class)->forgetCachedPermissions();

            $all = [];
            foreach (self::RESOURCES as $module => $resources) {
                foreach ($resources as $resource) {
                    foreach (self::ACTIONS as $action) {
                        $all[] = "{$module}.{$resource}.{$action}";
                    }
                }
            }
            $all = array_merge($all, self::EXTRA);

            foreach ($all as $name) {
                Permission::findOrCreate($name, 'web');
            }

            // Staff: lihat saja (master data + akademik), tanpa administrasi dan CBT
            $viewOnly = array_filter(
                $all,
                fn ($p) => str_ends_with($p, '.view') && ! str_starts_with($p, 'administration.')
            );

            $map = [
                // superadmin juga lolos lewat Gate::before, tapi tetap diberi semua agar konsisten
                'superadmin' => $all,
                'admin' => $all,
                'staff' => array_values(array_unique([...$viewOnly, 'profile.view', 'profile.edit'])),
                'teacher' => [
                    'lms.mengajar',
                    'academic.classroom.view',
                    'academic.teaching-assignment.view',
                    'academic.schedule.view',
                    'profile.view',
                    'profile.edit',
                ],
                'student' => [
                    'lms.belajar',
                    'cbt.ikut',
                    'academic.schedule.view',
                    'profile.view',
                    'profile.edit',
                ],
            ];

            foreach ($map as $role => $permissions) {
                Role::findOrCreate($role, 'web')->syncPermissions($permissions);
            }

            app(PermissionRegistrar::class)->forgetCachedPermissions();
        });
    }
}
