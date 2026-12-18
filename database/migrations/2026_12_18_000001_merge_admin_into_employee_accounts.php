<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Cycle v2: an admin is an employee whose roles carry admin permissions,
 * so the "admin" account type goes away. Staff accounts also get their specialization.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('users')->where('type', 'admin')->update(['type' => 'employee']);

        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('specialization_id')->nullable()->after('type')->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('specialization_id');
        });
    }
};
