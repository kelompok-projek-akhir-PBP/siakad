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

    private const EXTRA = [
        'dashboard.view',
        'dashboard.identity',
        'notifications.view',
        'profile.view',
        'profile.edit',

        'master-data.student.import',
        'master-data.teacher.import',

        'academic.schedule.self',
        'academic.attendance.view',
        'academic.attendance.manage',
        'academic.gradebook.view',
        'academic.gradebook.manage',
        'academic.report-card.view',
        'academic.report-card.manage',
        'academic.report-card.self',
        'academic.promotion.view',
        'academic.promotion.decide',
        'academic.promotion.apply',
        'academic.promotion.settings',

        'lms.mengajar',
        'lms.belajar',
        'cbt.kelola',
        'cbt.ikut',

        'finance.spp.view',
        'finance.spp.manage',
        'finance.spp.self',
    ];

    /**
     * Menu yang tidak diberikan ke staff karena halamannya hanya untuk admin/guru
     * (kalau diberikan, menunya muncul tetapi saat diklik hasilnya 403).
     */
    private const STAFF_EXCLUDED = [
        'academic.gradebook.view',
        'academic.report-card.view',
        'academic.promotion.view',
    ];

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
            $names = array_values(array_unique(array_merge($names, self::EXTRA)));

            $permissions = collect($names)->mapWithKeys(fn (string $name) => [
                $name => Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']),
            ]);

            $registrar->forgetCachedPermissions();

            $viewOnly = array_filter(
                $names,
                fn ($p) => str_ends_with($p, '.view')
                    && ! str_starts_with($p, 'administration.')
                    && ! in_array($p, self::STAFF_EXCLUDED, true)
            );

            $map = [
                'superadmin' => $names,
                'admin' => $names,
                'staff' => array_values(array_unique([
                    ...$viewOnly,
                    'profile.view',
                    'profile.edit',
                    'finance.spp.manage',
                ])),
                // Guru: tidak punya akses kelola CBT, daftar siswa/kelas/penugasan.
                // Jadwal dan kelas yang diampu tampil lewat dashboard, Penilaian, Rapor, dan Absensi.
                'teacher' => [
                    'dashboard.view',
                    'dashboard.identity',
                    'notifications.view',
                    'profile.view',
                    'profile.edit',
                    'academic.schedule.view',
                    'academic.attendance.view',
                    'academic.attendance.manage',
                    'academic.gradebook.view',
                    'academic.gradebook.manage',
                    'academic.report-card.view',
                    'academic.report-card.manage',
                    'academic.promotion.view',
                    'academic.promotion.decide',
                    'lms.mengajar',
                ],
                // Siswa: hanya jadwal kelasnya sendiri (schedule.self), bukan jadwal semua kelas.
                'student' => [
                    'dashboard.view',
                    'dashboard.identity',
                    'notifications.view',
                    'profile.view',
                    'profile.edit',
                    'academic.schedule.self',
                    'academic.report-card.self',
                    'lms.belajar',
                    'cbt.ikut',
                    'finance.spp.self',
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
