<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The short form a visitor (no account) sends about themself and their child.
 * No workflow: the dashboard shows it, and staff only mark it as contacted.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('visitor_requests', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 20)->nullable()->unique(); // V-00001, set from the id
            $table->string('visitor_name', 100);
            $table->string('phone', 20);
            $table->string('email')->nullable();
            $table->string('child_name', 150);
            $table->date('child_date_of_birth');
            $table->string('child_gender', 10); // male | female
            $table->text('notes')->nullable();
            $table->timestamp('contacted_at')->nullable()->index();
            $table->foreignId('contacted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('contact_note')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('visitor_requests');
    }
};
