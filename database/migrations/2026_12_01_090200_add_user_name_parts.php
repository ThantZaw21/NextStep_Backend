<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'first_name')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('first_name')->nullable();
                $table->string('middle_name')->nullable();
                $table->string('last_name')->nullable();
            });

            DB::table('users')->whereNotNull('name')->update([
                'first_name' => DB::raw("SUBSTRING_INDEX(name, ' ', 1)"),
                'last_name' => DB::raw("CASE WHEN INSTR(name, ' ') > 0 THEN SUBSTRING(name, INSTR(name, ' ') + 1) ELSE '' END"),
            ]);
        }

        Schema::table('users', function (Blueprint $table) {
            $table->string('name')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('name')->nullable(false)->change();
            $table->dropColumn(['first_name', 'middle_name', 'last_name']);
        });
    }
};
