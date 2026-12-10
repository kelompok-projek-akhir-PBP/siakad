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
            $registrar = app(PermissionRegistrar::class);
            $registrar->forgetCachedPermissions();

            $names = [];
            foreach (self::RESOURCES as $module => $resources) {
                foreach ($resources as $resource) {
                    foreach (self::ACTIONS as $action) {
                        $names[] = "{$module}.{$resource}.{$action}";
                    }
                }
            }
            $names = array_merge($names, self::EXTRA);

            $permissions = collect($names)->mapWithKeys(fn (string $name) => [
                $name => Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']),
            ]);

            $registrar->forgetCachedPermissions();

            $viewOnly = array_filter(
                $names,
                fn ($p) => str_ends_with($p, '.view') && ! str_starts_with($p, 'administration.')
            );

            $map = [
                'superadmin' => $names,
                'admin' => $names,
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

            foreach ($map as $roleName => $rolePermissions) {
                $role = Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);
                $role->syncPermissions($permissions->only($rolePermissions)->values()->all());
            }

            $registrar->forgetCachedPermissions();
        });
    }
}