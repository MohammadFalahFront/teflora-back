<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $createTableIfMissing = static function (string $tableName, Closure $definition): void {
            if (! Schema::hasTable($tableName)) {
                Schema::create($tableName, $definition);
            }
        };

        $createTableIfMissing('assessment_tools', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->json('name');
            $table->json('description')->nullable();
            $table->string('version', 20)->nullable();
            $table->unsignedSmallInteger('min_age_months')->nullable();
            $table->unsignedSmallInteger('max_age_months')->nullable();
            $table->unsignedSmallInteger('default_duration_minutes')->default(60);
            $table->decimal('price', 12, 2)->nullable();
            $table->string('color', 9)->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        $createTableIfMissing('assessment_tool_employee', function (Blueprint $table) {
            $table->foreignId('assessment_tool_id')->constrained()->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $table->primary(['assessment_tool_id', 'employee_id'], 'assessment_tool_employee_primary');
        });

        $createTableIfMissing('assessment_age_groups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assessment_tool_id')->constrained()->cascadeOnDelete();
            $table->string('code', 30);
            $table->json('name');
            $table->unsignedSmallInteger('from_months');
            $table->unsignedSmallInteger('to_months');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['assessment_tool_id', 'code'], 'assessment_age_groups_tool_code_unique');
        });

        $createTableIfMissing('assessment_domains', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assessment_tool_id')->constrained()->cascadeOnDelete();
            $table->foreignId('parent_id')->nullable()->constrained('assessment_domains')->nullOnDelete();
            $table->string('code', 30);
            $table->string('symbol', 10)->nullable();
            $table->json('name');
            $table->json('description')->nullable();
            $table->string('color', 9)->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['assessment_tool_id', 'code'], 'assessment_domains_tool_code_unique');
        });

        $createTableIfMissing('assessment_goals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assessment_tool_id')->constrained()->cascadeOnDelete();
            $table->foreignId('assessment_domain_id')->constrained()->cascadeOnDelete();
            $table->foreignId('assessment_age_group_id')->nullable()->constrained()->nullOnDelete();
            $table->string('code', 30)->nullable();
            $table->json('title');
            $table->json('question')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        $createTableIfMissing('assessment_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assessment_tool_id')->constrained()->cascadeOnDelete();
            $table->foreignId('assessment_domain_id')->constrained()->cascadeOnDelete();
            $table->foreignId('assessment_goal_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('assessment_age_group_id')->nullable()->constrained()->nullOnDelete();
            $table->string('code', 30);
            $table->json('title');
            $table->json('criteria')->nullable();
            $table->json('materials')->nullable();
            $table->string('test_method', 20)->nullable();
            $table->unsignedSmallInteger('age_from_months')->nullable();
            $table->unsignedSmallInteger('age_to_months')->nullable();
            $table->decimal('max_score', 5, 2)->default(1);
            $table->json('wording')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['assessment_tool_id', 'code'], 'assessment_items_tool_code_unique');
        });

        $createTableIfMissing('assessment_score_options', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assessment_tool_id')->constrained()->cascadeOnDelete();
            $table->string('symbol', 10);
            $table->json('label');
            $table->decimal('value', 5, 2)->nullable();
            $table->string('outcome', 20);
            $table->string('color', 9)->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
            $table->unique(['assessment_tool_id', 'symbol'], 'assessment_score_options_tool_symbol_unique');
        });

        $createTableIfMissing('consultations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->foreignId('child_id')->constrained()->cascadeOnDelete();
            $table->foreignId('consultant_id')->constrained('employees')->restrictOnDelete();
            $table->date('consultation_date');
            $table->text('health_notes')->nullable();
            $table->json('findings')->nullable();
            $table->text('summary')->nullable();
            $table->text('consultant_recommendations')->nullable();
            $table->string('status', 20)->default('draft')->index();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        $createTableIfMissing('required_assessments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('consultation_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('child_id')->constrained()->cascadeOnDelete();
            $table->foreignId('assessment_tool_id')->constrained()->restrictOnDelete();
            $table->foreignId('assessment_age_group_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('assigned_to')->nullable()->constrained('employees')->nullOnDelete();
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('reason', 20)->default('consultation');
            $table->date('due_date')->nullable();
            $table->string('priority', 10)->default('normal');
            $table->string('status', 20)->default('pending')->index();
            $table->timestamp('assigned_at')->nullable();
            $table->foreignId('booking_id')->nullable()->constrained()->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        $createTableIfMissing('assessments', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 20)->unique();
            $table->foreignId('child_id')->constrained()->cascadeOnDelete();
            $table->foreignId('assessment_tool_id')->constrained()->restrictOnDelete();
            $table->foreignId('assessment_age_group_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('assessor_id')->constrained('employees')->restrictOnDelete();
            $table->foreignId('booking_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('required_assessment_id')->nullable()->constrained()->nullOnDelete();
            $table->date('assessment_date');
            $table->unsignedSmallInteger('chronological_age_months');
            $table->unsignedSmallInteger('developmental_age_months')->nullable();
            $table->decimal('total_score', 8, 2)->nullable();
            $table->decimal('max_score', 8, 2)->nullable();
            $table->decimal('percentage', 5, 2)->nullable();
            $table->json('summary')->nullable();
            $table->text('behavior_during_assessment')->nullable();
            $table->text('notes')->nullable();
            $table->string('status', 20)->default('draft')->index();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('sent_to_parent_at')->nullable();
            $table->foreignId('sent_to_parent_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('parent_viewed_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        $createTableIfMissing('assessment_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assessment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('assessment_item_id')->constrained()->restrictOnDelete();
            $table->foreignId('assessment_score_option_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('score', 5, 2)->nullable();
            $table->boolean('include_in_plan')->default(false);
            $table->string('method', 20)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->unique(['assessment_id', 'assessment_item_id'], 'assessment_results_assessment_item_unique');
        });

        $createTableIfMissing('assessment_domain_scores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assessment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('assessment_domain_id')->constrained()->restrictOnDelete();
            $table->decimal('score', 8, 2);
            $table->decimal('max_score', 8, 2);
            $table->decimal('percentage', 5, 2);
            $table->unsignedSmallInteger('mastered_count')->default(0);
            $table->unsignedSmallInteger('emerging_count')->default(0);
            $table->unsignedSmallInteger('not_mastered_count')->default(0);
            $table->unsignedSmallInteger('developmental_age_months')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->unique(['assessment_id', 'assessment_domain_id'], 'assessment_domain_scores_assessment_domain_unique');
        });

        if (! Schema::hasIndex('assessment_domain_scores', ['assessment_id', 'assessment_domain_id'], 'unique')) {
            Schema::table('assessment_domain_scores', function (Blueprint $table) {
                $table->unique(['assessment_id', 'assessment_domain_id'], 'assessment_domain_scores_assessment_domain_unique');
            });
        }

        $createTableIfMissing('recommendations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('child_id')->constrained()->cascadeOnDelete();
            $table->foreignId('consultation_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('assessment_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('author_id')->constrained('employees')->restrictOnDelete();
            $table->foreignId('service_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('program_id')->nullable()->constrained()->nullOnDelete();
            $table->string('category', 30);
            $table->string('title');
            $table->text('body');
            $table->unsignedTinyInteger('sessions_per_week')->nullable();
            $table->string('priority', 10)->default('normal');
            $table->string('status', 20)->default('draft')->index();
            $table->boolean('visible_to_parent')->default(false);
            $table->timestamp('parent_acknowledged_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        $createTableIfMissing('reports', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 20)->unique();
            $table->foreignId('child_id')->constrained()->cascadeOnDelete();
            $table->foreignId('author_id')->constrained('employees')->restrictOnDelete();
            $table->foreignId('assessment_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 20);
            $table->string('title');
            $table->json('content')->nullable();
            $table->text('summary')->nullable();
            $table->string('file_path')->nullable();
            $table->string('status', 20)->default('draft')->index();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamp('parent_viewed_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        $createTableIfMissing('iep_plans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('child_id')->constrained()->cascadeOnDelete();
            $table->foreignId('assessment_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('created_by')->constrained('employees')->restrictOnDelete();
            $table->string('title');
            $table->date('start_date');
            $table->date('end_date');
            $table->text('summary')->nullable();
            $table->string('status', 20)->default('draft')->index();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('parent_signed_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        $createTableIfMissing('iep_goals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('iep_plan_id')->constrained()->cascadeOnDelete();
            $table->foreignId('assessment_domain_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('assessment_item_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('specialization_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('responsible_employee_id')->nullable()->constrained('employees')->nullOnDelete();
            $table->string('type', 10)->default('long');
            $table->foreignId('parent_goal_id')->nullable()->constrained('iep_goals')->nullOnDelete();
            $table->text('goal');
            $table->text('baseline')->nullable();
            $table->string('mastery_criteria')->nullable();
            $table->unsignedTinyInteger('target_percentage')->default(80);
            $table->date('target_date')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('iep_goals');
        Schema::dropIfExists('iep_plans');
        Schema::dropIfExists('reports');
        Schema::dropIfExists('recommendations');
        Schema::dropIfExists('assessment_domain_scores');
        Schema::dropIfExists('assessment_results');
        Schema::dropIfExists('assessments');
        Schema::dropIfExists('required_assessments');
        Schema::dropIfExists('consultations');
        Schema::dropIfExists('assessment_score_options');
        Schema::dropIfExists('assessment_items');
        Schema::dropIfExists('assessment_goals');
        Schema::dropIfExists('assessment_domains');
        Schema::dropIfExists('assessment_age_groups');
        Schema::dropIfExists('assessment_tool_employee');
        Schema::dropIfExists('assessment_tools');
    }
};
