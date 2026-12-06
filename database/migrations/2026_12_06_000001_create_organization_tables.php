<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('departments', function (Blueprint $table) {
            $table->id();
            $table->json('name');
            $table->text('description')->nullable();
            $table->string('kind', 20)->default('clinical');
            $table->unsignedBigInteger('head_employee_id')->nullable();
            $table->unsignedBigInteger('deputy_employee_id')->nullable();
            $table->smallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('positions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parent_id')->nullable()->constrained('positions')->nullOnDelete();
            $table->foreignId('department_id')->nullable()->constrained()->nullOnDelete();
            $table->json('name');
            $table->string('org_level', 20)->default('staff');
            $table->smallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('shifts', function (Blueprint $table) {
            $table->id();
            $table->json('name');
            $table->unsignedSmallInteger('grace_minutes')->default(0);
            $table->boolean('is_default')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('employees', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('employee_no', 30)->unique();
            $table->json('full_name');
            $table->json('title')->nullable();
            $table->foreignId('department_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('position_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('shift_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('specialization_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('direct_manager_id')->nullable()->constrained('employees')->nullOnDelete();
            $table->boolean('is_therapist')->default(false);
            $table->boolean('is_consultant')->default(false);
            $table->json('work_types')->nullable();
            $table->unsignedSmallInteger('serves_age_from_months')->nullable();
            $table->unsignedSmallInteger('serves_age_to_months')->nullable();
            $table->string('gender', 10)->nullable();
            $table->date('date_of_birth')->nullable();
            $table->string('nationality', 50)->nullable();
            $table->string('national_id', 30)->nullable()->unique();
            $table->string('marital_status', 20)->nullable();
            $table->string('address')->nullable();
            $table->string('city', 100)->nullable();
            $table->string('emergency_contact_name')->nullable();
            $table->string('emergency_contact_phone', 20)->nullable();
            $table->string('license_no', 50)->nullable();
            $table->date('license_expires_at')->nullable();
            $table->string('qualification')->nullable();
            $table->unsignedTinyInteger('years_of_experience')->nullable();
            $table->date('hire_date')->nullable();
            $table->date('end_date')->nullable();
            $table->string('contract_type', 20)->nullable();
            $table->decimal('basic_salary', 12, 2)->nullable();
            $table->string('iban', 34)->nullable();
            $table->decimal('annual_leave_balance', 5, 1)->default(0);
            $table->unsignedTinyInteger('max_caseload')->nullable();
            $table->string('status', 20)->default('active');
            $table->boolean('show_on_website')->default(false);
            $table->json('bio')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::table('departments', function (Blueprint $table) {
            $table->foreign('head_employee_id')->references('id')->on('employees')->nullOnDelete();
            $table->foreign('deputy_employee_id')->references('id')->on('employees')->nullOnDelete();
        });

        Schema::create('employee_specialization', function (Blueprint $table) {
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $table->foreignId('specialization_id')->constrained()->cascadeOnDelete();
            $table->primary(['employee_id', 'specialization_id']);
        });

        Schema::create('department_employee', function (Blueprint $table) {
            $table->foreignId('department_id')->constrained()->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $table->primary(['department_id', 'employee_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('department_employee');
        Schema::dropIfExists('employee_specialization');
        Schema::table('departments', function (Blueprint $table) {
            $table->dropForeign(['head_employee_id']);
            $table->dropForeign(['deputy_employee_id']);
        });
        Schema::dropIfExists('employees');
        Schema::dropIfExists('shifts');
        Schema::dropIfExists('positions');
        Schema::dropIfExists('departments');
    }
};
