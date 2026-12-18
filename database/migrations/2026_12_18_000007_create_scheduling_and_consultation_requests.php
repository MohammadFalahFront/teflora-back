<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Part 1 of booking: consultants' weekly working hours and days off, the parents'
 * consultation requests, and Laravel's notifications table (the portal's notifications).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('working_hours', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedTinyInteger('weekday'); // 0 = Sunday … 6 = Saturday
            $table->time('start_time');
            $table->time('end_time');
            $table->timestamps();
            $table->index(['user_id', 'weekday']);
        });

        Schema::create('days_off', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->date('date');
            $table->string('reason', 150)->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'date']);
        });

        Schema::create('consultation_requests', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 20)->nullable()->unique(); // R-00001
            $table->foreignId('child_id')->constrained('children')->restrictOnDelete();
            $table->foreignId('guardian_id')->constrained('users')->restrictOnDelete();
            $table->text('main_concern');
            $table->string('noticed_since', 150)->nullable();
            $table->text('previous_diagnosis')->nullable();
            $table->text('expectations')->nullable();
            $table->string('status', 20)->default('pending')->index();
            $table->text('review_note')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
            $table->index(['child_id', 'status']);
        });

        if (! Schema::hasTable('notifications')) {
            Schema::create('notifications', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->string('type');
                $table->morphs('notifiable');
                $table->text('data');
                $table->timestamp('read_at')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('consultation_requests');
        Schema::dropIfExists('days_off');
        Schema::dropIfExists('working_hours');
        Schema::dropIfExists('notifications');
    }
};
