<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('townships', 'city_id')) {
            Schema::table('townships', function (Blueprint $table) {
                $table->foreignId('city_id')->nullable()->change();
            });
        }
    }

    public function down(): void
    {
        // Existing district-linked townships cannot be converted back to city links safely.
        throw new RuntimeException('The township hierarchy migration cannot be rolled back safely.');
    }
};
