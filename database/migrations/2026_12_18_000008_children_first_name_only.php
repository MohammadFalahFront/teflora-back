<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** A child keeps only a first name; the rest of the full name is the guardian's name. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('children', function (Blueprint $table) {
            $table->dropColumn(['father_name', 'family_name']);
        });
    }

    public function down(): void
    {
        Schema::table('children', function (Blueprint $table) {
            $table->string('father_name', 50)->default('')->after('first_name');
            $table->string('family_name', 50)->default('')->after('father_name');
        });
    }
};
