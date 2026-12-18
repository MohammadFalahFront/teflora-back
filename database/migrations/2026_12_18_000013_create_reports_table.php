<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // An employee's signature image (private disk), printed under their name on the reports.
        Schema::table('users', function (Blueprint $table) {
            $table->string('signature_path')->nullable()->after('avatar');
        });

        Schema::create('reports', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 20)->nullable()->unique();       // RP-00001
            $table->foreignId('child_id')->constrained('children')->restrictOnDelete();
            $table->foreignId('guardian_id')->constrained('users')->restrictOnDelete();
            $table->string('status', 20)->default('draft')->index();     // draft | final
            $table->json('consultation_ids');                            // the consultations it covers
            $table->json('assessment_ids');                              // the assessments it covers
            $table->json('content');                                     // what was typed on the pages
            $table->longText('snapshot')->nullable();                    // the last approved version: what the parent reads
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('finalized_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('finalized_at')->nullable();
            $table->timestamps();
            $table->index(['child_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reports');
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('signature_path');
        });
    }
};
