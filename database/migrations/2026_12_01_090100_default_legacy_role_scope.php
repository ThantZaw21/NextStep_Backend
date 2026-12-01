<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('roles', 'scope')) {
            Schema::table('roles', function (Blueprint $table) {
                $table->string('scope', 30)->default('global')->change();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('roles', 'scope')) {
            Schema::table('roles', function (Blueprint $table) {
                $table->string('scope', 30)->default(null)->change();
            });
        }
    }
};
