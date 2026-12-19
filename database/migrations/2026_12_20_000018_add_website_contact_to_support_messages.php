<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The public «تواصل معنا» form lands in «رسائل الدعم» too: a visitor has no account, so the message keeps their
 * name, phone and email, and `source` tells it apart (portal | website).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('support_messages', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->change();
            $table->string('source', 10)->default('portal')->after('reference');
            $table->string('guest_name', 100)->nullable()->after('user_id');
            $table->string('guest_phone', 20)->nullable()->after('guest_name');
            $table->string('guest_email')->nullable()->after('guest_phone');
            $table->string('ip', 45)->nullable()->after('guest_email');
            $table->index('source');
        });
    }

    public function down(): void
    {
        DB::table('support_messages')->whereNull('user_id')->delete();
        Schema::table('support_messages', function (Blueprint $table) {
            $table->dropIndex(['source']);
            $table->dropColumn(['source', 'guest_name', 'guest_phone', 'guest_email', 'ip']);
            $table->foreignId('user_id')->nullable(false)->change();
        });
    }
};
