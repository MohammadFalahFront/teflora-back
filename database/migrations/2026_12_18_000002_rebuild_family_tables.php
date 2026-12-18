<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Cycle v2 (approved 2026-12-18): the old-scope tables go away and each later
 * module builds its own. A guardian is a parent account (users.type = parent),
 * and every child has exactly one guardian.
 */
return new class extends Migration
{
    /** Old-scope tables, children first so foreign keys never block a drop. */
    private const OLD_TABLES = [
        'iep_goals', 'iep_plans', 'reports', 'recommendations', 'assessment_domain_scores',
        'assessment_results', 'assessments', 'required_assessments', 'consultations',
        'assessment_score_options', 'assessment_items', 'assessment_goals', 'assessment_domains',
        'assessment_age_groups', 'assessment_tool_employee', 'assessment_tools',
        'bookings', 'availability_slots', 'services', 'programs', 'rooms', 'holidays', 'working_hours',
        'booking_requests', 'child_guardian', 'children', 'guardians',
        'department_employee', 'employee_specialization', 'employees', 'shifts', 'positions', 'departments',
    ];

    public function up(): void
    {
        Schema::disableForeignKeyConstraints();
        foreach (self::OLD_TABLES as $table) {
            Schema::dropIfExists($table);
        }
        Schema::enableForeignKeyConstraints();

        Schema::create('children', function (Blueprint $table) {
            $table->id();
            // C-00001, set from the id right after insert.
            $table->string('file_no', 20)->nullable()->unique();
            // The one guardian: a parent account.
            $table->foreignId('guardian_id')->constrained('users')->restrictOnDelete();
            // Three-part Arabic name.
            $table->string('first_name', 50);
            $table->string('father_name', 50);
            $table->string('family_name', 50);
            $table->date('date_of_birth');
            $table->string('gender', 10); // male | female (App\Enums\Gender)
            $table->string('birth_place', 100);
            $table->string('national_id', 30)->unique();
            $table->string('nationality', 50);
            $table->string('address');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['guardian_id', 'id']);
        });

        Schema::create('child_attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('child_id')->constrained()->cascadeOnDelete();
            $table->string('title', 150)->nullable();
            $table->string('path');
            $table->string('original_name');
            $table->string('mime_type', 100);
            $table->unsignedInteger('size');
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('child_attachments');
        Schema::dropIfExists('children');
    }
};
