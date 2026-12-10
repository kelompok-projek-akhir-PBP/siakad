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
            // Dashboard & core
            'dashboard.view',
            'dashboard.identity',
            'notifications.view',
            'profile.view',
            'profile.edit',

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

            // Master Data - Period Slot
            'master-data.period-slot.view',
            'master-data.period-slot.create',
            'master-data.period-slot.edit',
            'master-data.period-slot.delete',

            // Master Data - Student
            'master-data.student.view',
            'master-data.student.create',
            'master-data.student.edit',
            'master-data.student.delete',
            'master-data.student.import',

            // Master Data - Teacher
            'master-data.teacher.view',
            'master-data.teacher.create',
            'master-data.teacher.edit',
            'master-data.teacher.delete',
            'master-data.teacher.import',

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
            'academic.schedule.self',

            // Academic - Attendance
            'academic.attendance.view',
            'academic.attendance.manage',

            // Academic - Gradebook
            'academic.gradebook.view',
            'academic.gradebook.manage',

            // Academic - Report Card
            'academic.report-card.view',
            'academic.report-card.manage',
            'academic.report-card.self',

            // Academic - Promotion
            'academic.promotion.view',
            'academic.promotion.decide',
            'academic.promotion.apply',
            'academic.promotion.settings',

            // LMS
            'lms.mengajar',
            'lms.belajar',

            // CBT
            'cbt.kelola',
            'cbt.ikut',

            // Finance
            'finance.spp.view',
            'finance.spp.manage',
            'finance.spp.self',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
        }

        $allPermissions = Permission::query()->pluck('name')->all();

        // Administrator role receives every permission, including future permissions.
        foreach (['admin'] as $roleName) {
            Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'web'])
                ->syncPermissions($allPermissions);
        }

        $teacherRole = Role::firstOrCreate(['name' => 'teacher', 'guard_name' => 'web']);
        $teacherRole->syncPermissions([
            'dashboard.view',
            'dashboard.identity',
            'notifications.view',
            'profile.view',
            'profile.edit',
            'master-data.student.view',
            'master-data.subject.view',
            'academic.classroom.view',
            'academic.teaching-assignment.view',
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
            'cbt.kelola',
        ]);

        $studentRole = Role::firstOrCreate(['name' => 'student', 'guard_name' => 'web']);
        $studentRole->syncPermissions([
            'dashboard.view',
            'dashboard.identity',
            'notifications.view',
            'profile.view',
            'profile.edit',
            'academic.report-card.self',
            'academic.schedule.self',
            'lms.belajar',
            'cbt.ikut',
            'finance.spp.self',
        ]);

        $staffRole = Role::firstOrCreate(['name' => 'staff-akademik', 'guard_name' => 'web']);
        $staffRole->syncPermissions([
            'dashboard.view',
            'notifications.view',
            'profile.view',
            'profile.edit',
            'master-data.academic-year.view',
            'master-data.semester.view',
            'master-data.major.view',
            'master-data.subject.view',
            'master-data.period-slot.view',
            'master-data.student.view',
            'master-data.teacher.view',
            'academic.classroom.view',
            'academic.teaching-assignment.view',
            'academic.schedule.view',
            'academic.attendance.view',
        ]);

        $treasurerRole = Role::firstOrCreate(['name' => 'staff-keuangan', 'guard_name' => 'web']);
        $treasurerRole->syncPermissions([
            'dashboard.view',
            'notifications.view',
            'profile.view',
            'profile.edit',
            'master-data.student.view',
            'finance.spp.view',
            'finance.spp.manage',
        ]);

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        // Keep the finance permissions in sync for installations that already ran this seeder.
        $this->call(FinancePermissionSeeder::class);
    }
}
