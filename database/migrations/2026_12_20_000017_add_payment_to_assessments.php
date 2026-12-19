<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Assessments are charged like consultations: the fee is copied on booking and the payment is recorded at the centre. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('assessments', function (Blueprint $table) {
            $table->decimal('fee', 10, 2)->nullable()->after('status');
            $table->string('currency', 3)->nullable()->after('fee');
            $table->string('payment_method', 10)->nullable()->after('currency');
            $table->timestamp('paid_at')->nullable()->after('payment_method');
            $table->foreignId('paid_by')->nullable()->after('paid_at')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('assessments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('paid_by');
            $table->dropColumn(['fee', 'currency', 'payment_method', 'paid_at']);
        });
    }
};
