<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The Milestone bank, shaped like Sawa's: 3 fixed levels, domains shared by the levels
 * (Mand, Tact, Listener...), and the milestones themselves, each in one level and one domain.
 * A milestone keeps its texts for a boy and for a girl; {{name}} is replaced by the child's name.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('milestone_levels', function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('number')->unique(); // 1, 2, 3
            $table->string('name', 100);
            $table->unsignedSmallInteger('age_from_months');
            $table->unsignedSmallInteger('age_to_months');
            $table->timestamps();
        });

        $now = now();
        DB::table('milestone_levels')->insert([
            ['number' => 1, 'name' => 'المستوى الأول', 'age_from_months' => 0, 'age_to_months' => 18, 'created_at' => $now, 'updated_at' => $now],
            ['number' => 2, 'name' => 'المستوى الثاني', 'age_from_months' => 18, 'age_to_months' => 30, 'created_at' => $now, 'updated_at' => $now],
            ['number' => 3, 'name' => 'المستوى الثالث', 'age_from_months' => 30, 'age_to_months' => 48, 'created_at' => $now, 'updated_at' => $now],
        ]);

        Schema::create('milestone_domains', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('symbol', 30)->unique();     // Mand, Tact, VP-MTS...
            $table->string('chart_title', 120)->nullable(); // short label under the chart's bar
            $table->unsignedSmallInteger('display_order')->default(0)->index();
            $table->timestamps();
        });

        Schema::create('milestone_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('level_id')->constrained('milestone_levels')->restrictOnDelete();
            $table->foreignId('domain_id')->constrained('milestone_domains')->restrictOnDelete();
            $table->unsignedSmallInteger('display_order')->default(0);
            $table->json('wording'); // {"male": {...}, "female": {...}}
            $table->unsignedBigInteger('source_id')->nullable()->unique(); // its id in Sawa, set by the import
            $table->timestamps();
            $table->index(['level_id', 'domain_id', 'display_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('milestone_items');
        Schema::dropIfExists('milestone_domains');
        Schema::dropIfExists('milestone_levels');
    }
};
