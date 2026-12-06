<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('working_hours', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shift_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('employee_id')->nullable()->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('day_of_week');
            $table->time('start_time');
            $table->time('end_time');
            $table->boolean('is_day_off')->default(false);
            $table->date('effective_from')->nullable();
            $table->date('effective_to')->nullable();
            $table->timestamps();
            $table->index(['employee_id', 'day_of_week']);
            $table->index(['shift_id', 'day_of_week']);
        });

        Schema::create('holidays', function (Blueprint $table) {
            $table->id();
            $table->json('name');
            $table->date('start_date');
            $table->date('end_date');
            $table->boolean('is_recurring')->default(false);
            $table->timestamps();
        });

        Schema::create('rooms', function (Blueprint $table) {
            $table->id();
            $table->json('name');
            $table->string('type', 20)->default('therapy');
            $table->unsignedTinyInteger('capacity')->default(1);
            $table->boolean('has_camera')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('programs', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->json('name');
            $table->json('short_description')->nullable();
            $table->json('description')->nullable();
            $table->unsignedSmallInteger('min_age_months')->nullable();
            $table->unsignedSmallInteger('max_age_months')->nullable();
            $table->unsignedTinyInteger('max_children')->nullable();
            $table->decimal('monthly_fee', 12, 2)->nullable();
            $table->string('image')->nullable();
            $table->string('icon', 50)->nullable();
            $table->boolean('show_on_website')->default(false);
            $table->boolean('is_active')->default(true);
            $table->smallInteger('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('services', function (Blueprint $table) {
            $table->id();
            $table->foreignId('program_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('specialization_id')->nullable()->constrained()->nullOnDelete();
            $table->string('code', 30)->unique();
            $table->json('name');
            $table->json('description')->nullable();
            $table->string('type', 20)->default('consultation');
            $table->unsignedSmallInteger('duration_minutes')->default(60);
            $table->decimal('price', 12, 2)->nullable();
            $table->boolean('bookable_by_parent')->default(false);
            $table->boolean('requires_approval')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('availability_slots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $table->foreignId('room_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title')->nullable();
            $table->json('allowed_types');
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->unsignedTinyInteger('capacity')->default(1);
            $table->string('status', 20)->default('available');
            $table->string('color', 9)->nullable();
            $table->uuid('series_id')->nullable()->index();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['employee_id', 'starts_at', 'ends_at']);
            $table->index(['room_id', 'starts_at', 'ends_at']);
        });

        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 20)->unique();
            $table->foreignId('child_id')->constrained()->restrictOnDelete();
            $table->foreignId('guardian_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 20)->default('consultation');
            $table->foreignId('service_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedBigInteger('assessment_tool_id')->nullable();
            $table->foreignId('employee_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('room_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('booking_request_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('availability_slot_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('parent_booking_id')->nullable()->constrained('bookings')->nullOnDelete();
            $table->string('requester_name')->nullable();
            $table->string('requester_phone', 20)->nullable();
            $table->string('requester_relationship', 20)->nullable();
            $table->string('additional_phone', 20)->nullable();
            $table->string('additional_phone_owner')->nullable();
            $table->string('additional_phone_relationship', 20)->nullable();
            $table->string('concern_type', 30)->nullable();
            $table->text('concern_notes')->nullable();
            $table->text('parent_concerns')->nullable();
            $table->text('parent_priorities')->nullable();
            $table->boolean('uses_aids')->default(false);
            $table->string('aids')->nullable();
            $table->text('aids_notes')->nullable();
            $table->string('referring_doctor')->nullable();
            $table->text('previous_evaluations')->nullable();
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->string('location_type', 20)->default('in_person');
            $table->string('meeting_url')->nullable();
            $table->string('acceptance', 20)->default('pending');
            $table->string('status', 20)->default('pending');
            $table->string('created_via', 20)->default('admin');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('parent_notes')->nullable();
            $table->text('internal_notes')->nullable();
            $table->decimal('price', 12, 2)->nullable();
            $table->string('payment_status', 20)->default('unpaid');
            $table->dateTime('checked_in_at')->nullable();
            $table->dateTime('cancelled_at')->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('cancellation_reason')->nullable();
            $table->foreignId('rescheduled_from_id')->nullable()->constrained('bookings')->nullOnDelete();
            $table->timestamp('reminder_sent_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['employee_id', 'starts_at', 'ends_at']);
            $table->index(['room_id', 'starts_at', 'ends_at']);
            $table->index(['child_id', 'starts_at']);
            $table->index(['status', 'acceptance']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bookings');
        Schema::dropIfExists('availability_slots');
        Schema::dropIfExists('services');
        Schema::dropIfExists('programs');
        Schema::dropIfExists('rooms');
        Schema::dropIfExists('holidays');
        Schema::dropIfExists('working_hours');
    }
};
