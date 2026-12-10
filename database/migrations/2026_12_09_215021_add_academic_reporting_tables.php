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
        Schema::create('grading_policies', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('teaching_assignment_id')->unique()->constrained()->restrictOnDelete();
            $table->unsignedTinyInteger('kkm');
            $table->unsignedTinyInteger('weight_activity');
            $table->unsignedTinyInteger('weight_lesson');
            $table->unsignedTinyInteger('weight_exam');
            $table->unsignedTinyInteger('weight_uts')->default(50);
            $table->unsignedTinyInteger('weight_uas')->default(50);
            $table->timestamps();
        });
        Schema::create('grade_assessments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('teaching_assignment_id')->constrained()->restrictOnDelete();
            $table->string('title', 150);
            $table->string('category', 20);
            $table->foreignId('lms_task_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('exam_id')->nullable()->constrained()->restrictOnDelete();
            $table->decimal('weight', 6, 2)->default(1);
            $table->boolean('is_included')->default(true);
            $table->timestamps();
            $table->unique(['teaching_assignment_id', 'lms_task_id'], 'assessment_assignment_task_unique');
            $table->unique(['teaching_assignment_id', 'exam_id'], 'assessment_assignment_exam_unique');
        });
        Schema::create('grade_assessment_scores', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('grade_assessment_id')->constrained()->restrictOnDelete();
            $table->foreignId('student_id')->constrained()->restrictOnDelete();
            $table->decimal('score', 5, 2)->nullable();
            $table->boolean('is_exempt')->default(false);
            $table->text('reason');
            $table->foreignId('updated_by_user_id')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->unique(['grade_assessment_id', 'student_id'], 'assessment_student_score_unique');
        });
        Schema::table('student_grades', function (Blueprint $table): void {
            $table->decimal('exam_score', 5, 2)->nullable();
            $table->decimal('final_score', 5, 2)->nullable();
            $table->text('description')->nullable();
            $table->string('status', 20)->default('draft');
            $table->json('calculation')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->unique(['teaching_assignment_id', 'student_id'], 'student_grades_assignment_student_unique');
        });
        Schema::create('report_cards', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('class_enrollment_id')->constrained()->restrictOnDelete();
            $table->foreignId('semester_id')->constrained()->restrictOnDelete();
            $table->string('status', 20)->default('draft');
            $table->unsignedInteger('revision')->default(1);
            $table->text('homeroom_note')->nullable();
            $table->json('identity_snapshot')->nullable();
            $table->json('attendance_snapshot')->nullable();
            $table->foreignId('published_by_user_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->unique(['class_enrollment_id', 'semester_id']);
        });
        Schema::create('report_card_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('report_card_id')->constrained()->restrictOnDelete();
            $table->foreignId('teaching_assignment_id')->constrained()->restrictOnDelete();
            $table->string('subject_name');
            $table->decimal('final_score', 5, 2);
            $table->unsignedTinyInteger('kkm');
            $table->text('description')->nullable();
            $table->json('calculation');
            $table->timestamps();
            $table->unique(['report_card_id', 'teaching_assignment_id'], 'report_assignment_unique');
        });
        Schema::create('academic_audit_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('action');
            $table->string('subject_type');
            $table->unsignedBigInteger('subject_id');
            $table->text('reason')->nullable();
            $table->json('before')->nullable();
            $table->json('after')->nullable();
            $table->timestamps();
            $table->index(['subject_type', 'subject_id']);
        });
        Schema::table('promotion_decisions', function (Blueprint $table): void {
            $table->enum('final_decision', ['naik_kelas', 'tidak_naik_kelas', 'lulus'])->nullable()->change();
            $table->unsignedBigInteger('decided_by_teacher_id')->nullable()->change();
            $table->timestamp('decided_at')->nullable()->change();
            $table->unsignedBigInteger('corrected_by_user_id')->nullable()->change();
            $table->timestamp('corrected_at')->nullable()->change();
            $table->string('status', 20)->default('draft');
            $table->text('reason')->nullable();
            $table->json('evaluation')->nullable();
            $table->foreignId('decided_by_user_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->foreignId('target_classroom_id')->nullable()->constrained('classrooms')->restrictOnDelete();
            $table->foreignId('target_enrollment_id')->nullable()->constrained('class_enrollments')->restrictOnDelete();
            $table->timestamp('applied_at')->nullable();
            $table->unique(['class_enrollment_id', 'semester_id'], 'promotion_enrollment_semester_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('promotion_decisions', function (Blueprint $table): void {
            $table->dropForeign(['target_enrollment_id']);
            $table->dropForeign(['target_classroom_id']);
            $table->dropForeign(['decided_by_user_id']);
            $table->dropUnique('promotion_enrollment_semester_unique');
            $table->dropColumn(['status', 'reason', 'evaluation', 'decided_by_user_id', 'target_classroom_id', 'target_enrollment_id', 'applied_at']);
        });
        Schema::dropIfExists('academic_audit_logs');
        Schema::dropIfExists('report_card_items');
        Schema::dropIfExists('report_cards');
        Schema::table('student_grades', function (Blueprint $table): void {
            $table->dropUnique('student_grades_assignment_student_unique');
            $table->dropColumn(['exam_score', 'final_score', 'description', 'status', 'calculation', 'submitted_at']);
        });
        Schema::dropIfExists('grade_assessment_scores');
        Schema::dropIfExists('grade_assessments');
        Schema::dropIfExists('grading_policies');
    }
};
