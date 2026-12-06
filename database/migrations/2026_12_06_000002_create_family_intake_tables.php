<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('guardians', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->json('full_name');
            $table->string('national_id', 30)->nullable()->unique();
            $table->string('nationality', 50)->nullable();
            $table->string('gender', 10)->nullable();
            $table->string('secondary_phone', 20)->nullable();
            $table->string('occupation')->nullable();
            $table->string('workplace')->nullable();
            $table->string('city', 100)->nullable();
            $table->string('district', 100)->nullable();
            $table->string('address')->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->string('preferred_contact', 20)->default('phone');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('children', function (Blueprint $table) {
            $table->id();
            $table->string('file_no', 30)->unique();
            $table->json('first_name');
            $table->json('last_name');
            $table->date('date_of_birth');
            $table->string('gender', 10);
            $table->string('birth_place', 100)->nullable();
            $table->string('nationality', 50)->nullable();
            $table->string('national_id', 30)->nullable()->unique();
            $table->string('photo')->nullable();
            $table->string('primary_diagnosis')->nullable();
            $table->json('secondary_diagnoses')->nullable();
            $table->date('diagnosis_date')->nullable();
            $table->string('diagnosed_by')->nullable();
            $table->string('severity_level', 20)->nullable();
            $table->string('blood_type', 5)->nullable();
            $table->text('allergies')->nullable();
            $table->text('medications')->nullable();
            $table->text('medical_conditions')->nullable();
            $table->text('dietary_restrictions')->nullable();
            $table->string('primary_language', 20)->default('ar');
            $table->string('communication_method', 30)->nullable();
            $table->text('behavior_notes')->nullable();
            $table->text('likes')->nullable();
            $table->text('dislikes')->nullable();
            $table->text('previous_services')->nullable();
            $table->string('current_school')->nullable();
            $table->string('grade', 30)->nullable();
            $table->boolean('needs_transport')->default(false);
            $table->boolean('photo_consent')->default(false);
            $table->string('status', 30)->default('pending');
            $table->date('joined_at')->nullable();
            $table->date('left_at')->nullable();
            $table->string('leave_reason')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('child_guardian', function (Blueprint $table) {
            $table->id();
            $table->foreignId('child_id')->constrained()->cascadeOnDelete();
            $table->foreignId('guardian_id')->constrained()->cascadeOnDelete();
            $table->string('relationship', 20);
            $table->boolean('is_primary')->default(false);
            $table->boolean('can_pickup')->default(false);
            $table->boolean('receives_notifications')->default(true);
            $table->timestamps();
            $table->unique(['child_id', 'guardian_id']);
        });

        Schema::create('booking_requests', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 20)->unique();
            $table->string('guardian_name');
            $table->string('phone', 20);
            $table->string('email')->nullable();
            $table->string('city', 100)->nullable();
            $table->string('child_name');
            $table->date('child_date_of_birth')->nullable();
            $table->string('child_gender', 10)->nullable();
            $table->string('diagnosis')->nullable();
            $table->text('concerns')->nullable();
            $table->date('preferred_date')->nullable();
            $table->string('preferred_time', 20)->nullable();
            $table->string('source', 30)->default('website');
            $table->string('status', 20)->default('new')->index();
            $table->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('converted_child_id')->nullable()->constrained('children')->nullOnDelete();
            $table->text('internal_notes')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_requests');
        Schema::dropIfExists('child_guardian');
        Schema::dropIfExists('children');
        Schema::dropIfExists('guardians');
    }
};
