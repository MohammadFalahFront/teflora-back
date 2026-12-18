<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Part 2 of booking: appointments, custom-time requests and key/value settings (the fee). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('appointments', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 20)->nullable()->unique(); // A-00001
            $table->foreignId('consultation_request_id')->constrained('consultation_requests')->restrictOnDelete();
            $table->foreignId('child_id')->constrained('children')->restrictOnDelete();
            $table->foreignId('guardian_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('consultant_id')->constrained('users')->restrictOnDelete();
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->string('status', 20)->default('scheduled')->index();
            $table->decimal('fee', 10, 2)->nullable();
            $table->string('currency', 3)->nullable();
            $table->string('payment_method', 10)->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->foreignId('paid_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('status_reason')->nullable();
            $table->foreignId('status_changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('status_changed_at')->nullable();
            $table->unsignedSmallInteger('reschedule_count')->default(0);
            $table->timestamp('reminder_sent_at')->nullable();
            $table->foreignId('booked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['consultant_id', 'starts_at']);
            $table->index('starts_at');
        });

        Schema::create('appointment_requests', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 20)->nullable()->unique(); // T-00001
            $table->foreignId('consultation_request_id')->constrained('consultation_requests')->restrictOnDelete();
            $table->foreignId('child_id')->constrained('children')->restrictOnDelete();
            $table->foreignId('guardian_id')->constrained('users')->restrictOnDelete();
            $table->text('preferred_times');
            $table->string('status', 20)->default('pending')->index();
            $table->foreignId('appointment_id')->nullable()->constrained('appointments')->nullOnDelete();
            $table->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('handled_at')->nullable();
            $table->timestamps();
        });

        Schema::create('settings', function (Blueprint $table) {
            $table->string('key', 100)->primary();
            $table->json('value')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('appointment_requests');
        Schema::dropIfExists('appointments');
        Schema::dropIfExists('settings');
    }
};
