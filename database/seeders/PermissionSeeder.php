<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class PermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $permissions = [
            // Master Data - Academic Year
            'master-data.academic-year.view',
            'master-data.academic-year.create',
            'master-data.academic-year.edit',
            'master-data.academic-year.delete',

            // Master Data - Semester
            'master-data.semester.view',
            'master-data.semester.create',
            'master-data.semester.edit',
            'master-data.semester.delete',

            // Master Data - Major
            'master-data.major.view',
            'master-data.major.create',
            'master-data.major.edit',
            'master-data.major.delete',

            // Master Data - Subject
            'master-data.subject.view',
            'master-data.subject.create',
            'master-data.subject.edit',
            'master-data.subject.delete',

            // Master Data - Student
            'master-data.student.view',
            'master-data.student.create',
            'master-data.student.edit',
            'master-data.student.delete',

            // Master Data - Teacher
            'master-data.teacher.view',
            'master-data.teacher.create',
            'master-data.teacher.edit',
            'master-data.teacher.delete',

            // Administration - User
            'administration.user.view',
            'administration.user.create',
            'administration.user.edit',
            'administration.user.delete',

            // Administration - Role
            'administration.role.view',
            'administration.role.create',
            'administration.role.edit',
            'administration.role.delete',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission]);
        }

        $adminRole = Role::where('name', 'admin')->first();
        if ($adminRole) {
            $adminRole->syncPermissions($permissions);
        }

        $defaults = [
            'lms.mengajar' => ['teacher'],
            'lms.belajar' => ['student'],

            'cbt.kelola' => ['admin'],
            'cbt.ikut' => ['student'],
        ];

        foreach ($defaults as $permissionName => $roleNames) {
            $permission = Permission::firstOrCreate(['name' => $permissionName, 'guard_name' => 'web']);

            foreach ($roleNames as $roleName) {
                Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'web'])
                    ->givePermissionTo($permission);
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
