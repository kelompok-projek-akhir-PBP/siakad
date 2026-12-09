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

            // Academic - Classroom
            'academic.classroom.view',
            'academic.classroom.create',
            'academic.classroom.edit',
            'academic.classroom.delete',

            // Academic - Teaching Assignment
            'academic.teaching-assignment.view',
            'academic.teaching-assignment.create',
            'academic.teaching-assignment.edit',
            'academic.teaching-assignment.delete',

            // Academic - Schedule
            'academic.schedule.view',
            'academic.schedule.create',
            'academic.schedule.edit',
            'academic.schedule.delete',

            // LMS
            'lms.mengajar',
            'lms.belajar',

            // CBT
            'cbt.kelola',
            'cbt.ikut',

            // Profile
            'profile.view',
            'profile.edit',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
        }

        $adminRole = Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        $adminRole->syncPermissions(Permission::all());

        $teacherPermissions = [
            'lms.mengajar',
            'academic.classroom.view',
            'academic.teaching-assignment.view',
            'academic.schedule.view',
            'profile.view',
            'profile.edit',
        ];
        $teacherRole = Role::firstOrCreate(['name' => 'teacher', 'guard_name' => 'web']);
        $teacherRole->syncPermissions($teacherPermissions);

        $studentPermissions = [
            'lms.belajar',
            'cbt.ikut',
            'academic.schedule.view',
            'profile.view',
            'profile.edit',
        ];
        $studentRole = Role::firstOrCreate(['name' => 'student', 'guard_name' => 'web']);
        $studentRole->syncPermissions($studentPermissions);

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->call(FinancePermissionSeeder::class);
    }
}
