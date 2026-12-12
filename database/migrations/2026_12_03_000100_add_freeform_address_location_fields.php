<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('addresses', function (Blueprint $table) {
            $table->string('state_name')->nullable();
            $table->string('district_name')->nullable();
            $table->string('township_name')->nullable();
            $table->string('ward_name')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('addresses', function (Blueprint $table) {
            $table->dropColumn(['state_name', 'district_name', 'township_name', 'ward_name']);
        });
    }
};
