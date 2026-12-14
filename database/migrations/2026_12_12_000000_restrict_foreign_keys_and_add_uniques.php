<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Tahap 2: mengamankan penghapusan data.
 *
 * 1. Relasi yang tadinya CASCADE (ikut terhapus) diubah menjadi RESTRICT (ditolak bila masih dipakai).
 * 2. Menambah aturan "tidak boleh dobel" (UNIQUE) yang ada di rancangan tapi belum dibuat.
 */
return new class extends Migration
{
    /** [tabel, kolom, tabel induk] */
    private array $foreignKeys = [
        ['students', 'user_id', 'users'],
        ['students', 'major_id', 'majors'],
        ['teachers', 'user_id', 'users'],
        ['semesters', 'academic_year_id', 'academic_years'],
        ['classrooms', 'academic_year_id', 'academic_years'],
        ['classrooms', 'major_id', 'majors'],
        ['class_enrollments', 'student_id', 'students'],
        ['class_enrollments', 'classroom_id', 'classrooms'],
        ['class_enrollments', 'academic_year_id', 'academic_years'],
        ['teaching_assignments', 'semester_id', 'semesters'],
        ['teaching_assignments', 'classroom_id', 'classrooms'],
        ['teaching_assignments', 'subject_id', 'subjects'],
        ['teaching_assignments', 'teacher_id', 'teachers'],
        ['schedules', 'teaching_assignment_id', 'teaching_assignments'],
        ['schedules', 'start_slot_id', 'period_slots'],
        ['schedules', 'end_slot_id', 'period_slots'],
        ['attendance_sessions', 'schedule_id', 'schedules'],
        ['attendance_sessions', 'teacher_id', 'teachers'],
        ['attendance_records', 'student_id', 'students'],
        ['attendance_records', 'updated_by_user_id', 'users'],
        ['student_grades', 'teaching_assignment_id', 'teaching_assignments'],
        ['student_grades', 'student_id', 'students'],
        ['student_grades', 'updated_by_user_id', 'users'],
        ['promotion_decisions', 'class_enrollment_id', 'class_enrollments'],
        ['promotion_decisions', 'semester_id', 'semesters'],
        ['promotion_decisions', 'decided_by_teacher_id', 'teachers'],
        ['promotion_decisions', 'corrected_by_user_id', 'users'],
    ];

    /** [tabel, kolom-kolom, nama index] */
    private array $uniques = [
        ['semesters', ['academic_year_id', 'type'], 'semesters_year_type_unique'],
        ['classrooms', ['academic_year_id', 'major_id', 'grade_level', 'class_number'], 'classrooms_name_unique'],
        ['class_enrollments', ['student_id', 'academic_year_id'], 'class_enrollments_student_year_unique'],
        ['teaching_assignments', ['semester_id', 'classroom_id', 'subject_id'], 'teaching_assignments_semester_class_subject_unique'],
        ['attendance_sessions', ['schedule_id', 'session_date'], 'attendance_sessions_schedule_date_unique'],
        ['attendance_records', ['attendance_session_id', 'student_id'], 'attendance_records_session_student_unique'],
    ];

    public function up(): void
    {
        $this->assertNoDuplicates();

        foreach ($this->foreignKeys as [$table, $column, $parent]) {
            Schema::table($table, function (Blueprint $t) use ($column, $parent) {
                $t->dropForeign([$column]);
                $t->foreign($column)->references('id')->on($parent)->restrictOnDelete();
            });
        }

        foreach ($this->uniques as [$table, $columns, $name]) {
            Schema::table($table, fn (Blueprint $t) => $t->unique($columns, $name));
        }
    }

    public function down(): void
    {
        foreach ($this->uniques as [$table, , $name]) {
            Schema::table($table, fn (Blueprint $t) => $t->dropUnique($name));
        }

        foreach ($this->foreignKeys as [$table, $column, $parent]) {
            Schema::table($table, function (Blueprint $t) use ($column, $parent) {
                $t->dropForeign([$column]);
                $t->foreign($column)->references('id')->on($parent)->cascadeOnDelete();
            });
        }
    }

    /** Hentikan migration dengan pesan jelas bila sudah ada data dobel. */
    private function assertNoDuplicates(): void
    {
        foreach ($this->uniques as [$table, $columns]) {
            $duplicates = DB::table($table)
                ->select($columns)
                ->groupBy($columns)
                ->havingRaw('COUNT(*) > 1')
                ->get();

            if ($duplicates->isNotEmpty()) {
                throw new RuntimeException(
                    "Tabel {$table} punya data dobel pada kolom (".implode(', ', $columns).'). '
                    .'Hapus salah satu data dobel ini dulu, lalu jalankan migrate lagi: '
                    .$duplicates->toJson()
                );
            }
        }
    }
};
