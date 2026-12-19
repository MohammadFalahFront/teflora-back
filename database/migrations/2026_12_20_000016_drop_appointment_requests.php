<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\PermissionRegistrar;

/** Custom-time requests are no longer part of the system: their table and permissions go. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('appointment_requests');

        if (Schema::hasTable('permissions')) {
            DB::table('permissions')->where('name', 'like', 'appointment\_requests.%')->delete();
            app(PermissionRegistrar::class)->forgetCachedPermissions();
        }
    }

    public function down(): void
    {
        Schema::create('appointment_requests', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 20)->nullable()->unique();
            $table->foreignId('consultation_request_id')->constrained('consultation_requests')->restrictOnDelete();
            $table->foreignId('child_id')->constrained('children')->restrictOnDelete();
            $table->foreignId('guardian_id')->constrained('users')->restrictOnDelete();
            $table->text('preferred_times');
            $table->string('status', 20)->default('pending')->index();
            $table->foreignId('appointment_id')->nullable()->constrained('appointments')->nullOnDelete();
            $table->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('handled_at')->nullable();
            $table->timestamps();
        });
    }
};
