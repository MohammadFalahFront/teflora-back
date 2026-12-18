<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Milestone assessments, as Sawa: a specialist marked "is_specialist" assesses one or more of the three
 * levels per sitting; each assessment has a color; a later one may continue the last (its 1s carried over).
 * Each answer keeps the colors of its box's lower and upper halves, so the chart shows every assessment.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_specialist')->default(false)->index()->after('is_consultant');
        });

        Schema::create('assessments', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 20)->nullable()->unique(); // M-00001
            $table->foreignId('child_id')->constrained('children')->restrictOnDelete();
            $table->foreignId('guardian_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('consultation_id')->nullable()->constrained('consultations')->nullOnDelete();
            $table->foreignId('specialist_id')->constrained('users')->restrictOnDelete();
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->string('status', 20)->default('scheduled')->index();
            $table->string('mode', 10)->nullable();          // new | continue (chosen when starting)
            $table->foreignId('based_on_id')->nullable()->constrained('assessments')->nullOnDelete();
            $table->char('color', 6)->nullable();
            $table->text('status_reason')->nullable();
            $table->foreignId('status_changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('status_changed_at')->nullable();
            $table->unsignedSmallInteger('reschedule_count')->default(0);
            $table->timestamp('reminder_sent_at')->nullable();
            $table->foreignId('booked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();
            $table->index(['specialist_id', 'starts_at']);
            $table->index(['child_id', 'status']);
        });

        // The levels done in an assessment (one or more per sitting).
        Schema::create('assessment_levels', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assessment_id')->constrained('assessments')->cascadeOnDelete();
            $table->foreignId('level_id')->constrained('milestone_levels')->restrictOnDelete();
            $table->timestamp('done_at');
            $table->foreignId('done_by')->nullable()->constrained('users')->nullOnDelete();
            $table->unique(['assessment_id', 'level_id']);
        });

        Schema::create('assessment_answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assessment_id')->constrained('assessments')->cascadeOnDelete();
            $table->foreignId('item_id')->constrained('milestone_items')->restrictOnDelete();
            $table->decimal('score', 2, 1)->nullable();   // what was entered now (null when carried over)
            $table->decimal('total', 2, 1);               // the child's mark on the item: 0, 0.5 or 1
            $table->char('lower_color', 6)->nullable();   // the box's lower half
            $table->char('upper_color', 6)->nullable();   // the box's upper half
            $table->boolean('carried')->default(false);   // a 1 carried over from the assessment continued
            $table->timestamps();
            $table->unique(['assessment_id', 'item_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assessment_answers');
        Schema::dropIfExists('assessment_levels');
        Schema::dropIfExists('assessments');
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['is_specialist']);
            $table->dropColumn('is_specialist');
        });
    }
};
