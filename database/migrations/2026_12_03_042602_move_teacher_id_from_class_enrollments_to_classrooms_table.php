<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('class_enrollments', function (Blueprint $table) {
            if (Schema::hasColumn('class_enrollments', 'teacher_id')) {
                $table->dropConstrainedForeignId('teacher_id');
            }
        });

        Schema::table('classrooms', function (Blueprint $table) {
            if (! Schema::hasColumn('classrooms', 'teacher_id')) {
                $table->foreignId('teacher_id')->nullable()->after('major_id')->constrained('teachers')->nullOnDelete();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('classrooms', function (Blueprint $table) {
            if (Schema::hasColumn('classrooms', 'teacher_id')) {
                $table->dropConstrainedForeignId('teacher_id');
            }
        });

        Schema::table('class_enrollments', function (Blueprint $table) {
            if (! Schema::hasColumn('class_enrollments', 'teacher_id')) {
                $table->foreignId('teacher_id')->nullable()->after('academic_year_id')->constrained('teachers')->nullOnDelete();
            }
        });
    }
};
