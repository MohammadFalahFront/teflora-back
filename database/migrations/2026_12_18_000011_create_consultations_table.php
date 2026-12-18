<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** The consultation itself: one per appointment, holding the consultant's result in Sawa's four parts. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('consultations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('appointment_id')->unique()->constrained('appointments')->cascadeOnDelete();
            $table->foreignId('child_id')->constrained('children')->restrictOnDelete();
            $table->foreignId('consultant_id')->constrained('users')->restrictOnDelete();
            $table->text('health')->nullable();                     // health and developmental recommendations
            $table->text('consultant_recommendations')->nullable();
            $table->json('home_recommendations')->nullable();      // list of lines
            $table->text('notes')->nullable();
            $table->boolean('needs_assessment')->nullable();       // decided when finishing
            $table->text('assessment_note')->nullable();
            $table->timestamp('started_at');
            $table->timestamp('finished_at')->nullable()->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('consultations');
    }
};
