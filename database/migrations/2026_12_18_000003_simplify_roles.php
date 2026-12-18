<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * A role is just a name (any language), an optional description and its permissions.
 * The readable Arabic name of each custom role becomes its name; the system role keeps
 * its fixed key (super_admin) and is shown with a translated label.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (DB::table('roles')->where('is_system', false)->get(['id', 'name', 'display_name']) as $role) {
            $label = trim((string) (json_decode((string) $role->display_name, true)['ar'] ?? ''));
            $taken = $label === '' || DB::table('roles')->where('name', $label)->where('id', '!=', $role->id)->exists();
            if (! $taken) {
                DB::table('roles')->where('id', $role->id)->update(['name' => mb_substr($label, 0, 100)]);
            }
        }

        Schema::table('roles', function (Blueprint $table) {
            $table->dropColumn('display_name');
        });
    }

    public function down(): void
    {
        Schema::table('roles', function (Blueprint $table) {
            $table->json('display_name')->nullable()->after('guard_name');
        });
    }
};
