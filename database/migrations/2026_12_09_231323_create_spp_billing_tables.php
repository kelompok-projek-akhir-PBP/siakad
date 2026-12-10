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
        Schema::create('spp_rates', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 100);
            $table->unsignedBigInteger('amount');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
        Schema::create('student_spp_rates', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('student_id')->constrained()->restrictOnDelete();
            $table->foreignId('spp_rate_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('rate_name', 100);
            $table->unsignedBigInteger('amount');
            $table->date('effective_month');
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->unique(['student_id', 'effective_month']);
        });
        Schema::create('spp_billing_batches', function (Blueprint $table): void {
            $table->id();
            $table->uuid('request_key')->unique();
            $table->date('period');
            $table->date('due_date');
            $table->string('status', 20)->default('draft');
            $table->foreignId('academic_year_id')->constrained()->restrictOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->unsignedInteger('issued_count')->default(0);
            $table->unsignedInteger('skipped_count')->default(0);
            $table->json('skipped_students')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
        });
        Schema::create('spp_bills', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('spp_billing_batch_id')->constrained()->restrictOnDelete();
            $table->foreignId('student_id')->constrained()->restrictOnDelete();
            $table->foreignId('classroom_id')->constrained()->restrictOnDelete();
            $table->foreignId('academic_year_id')->constrained()->restrictOnDelete();
            $table->date('period');
            $table->date('due_date');
            $table->string('rate_name', 100);
            $table->unsignedBigInteger('amount');
            $table->json('identity_snapshot');
            $table->unsignedInteger('revision')->default(1);
            $table->string('status', 20)->default('draft');
            $table->timestamp('issued_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->text('cancellation_reason')->nullable();
            $table->timestamps();
            $table->unique(['student_id', 'period']);
        });
        Schema::create('spp_payment_attempts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('spp_bill_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('bill_revision')->default(1);
            $table->uuid('reference_id')->unique();
            $table->string('gateway_session_id')->nullable()->unique();
            $table->string('gateway_payment_id')->nullable()->unique();
            $table->unsignedBigInteger('amount');
            $table->string('currency', 3)->default('IDR');
            $table->unsignedBigInteger('gateway_fee')->nullable();
            $table->text('checkout_url')->nullable();
            $table->string('status', 30)->default('creating');
            $table->text('review_reason')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });
        Schema::create('payment_webhook_events', function (Blueprint $table): void {
            $table->id();
            $table->string('event_key', 64)->unique();
            $table->string('event_name');
            $table->string('reference_id', 64);
            $table->string('gateway_session_id');
            $table->string('status', 20)->default('received');
            $table->json('payload');
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
        });
        Schema::create('finance_audit_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('action');
            $table->string('subject_type');
            $table->unsignedBigInteger('subject_id');
            $table->text('reason')->nullable();
            $table->json('before')->nullable();
            $table->json('after')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        foreach (['finance_audit_logs', 'payment_webhook_events', 'spp_payment_attempts', 'spp_bills', 'spp_billing_batches', 'student_spp_rates', 'spp_rates'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
