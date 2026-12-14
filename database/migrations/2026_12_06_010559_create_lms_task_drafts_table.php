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
        Schema::create('lms_task_drafts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lms_task_id')->constrained('lms_tasks')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->string('version', 64);
            $table->json('answers');
            $table->json('flags');
            $table->unsignedBigInteger('client_updated_at');
            $table->timestamps();

            $table->unique(['lms_task_id', 'student_id'], 'task_drafts_task_student_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('lms_task_drafts');
    }
};
