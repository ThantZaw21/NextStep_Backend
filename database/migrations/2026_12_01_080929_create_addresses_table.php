<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('addresses', function (Blueprint $table) {
            $table->id();

            $table->foreignId('country_id')
                ->nullable()
                ->constrained()
                ->nullOnDelete();

            $table->foreignId('region_state_id')
                ->nullable()
                ->constrained('regions_states')
                ->nullOnDelete();

            $table->foreignId('city_id')
                ->nullable()
                ->constrained()
                ->nullOnDelete();

            $table->foreignId('township_id')
                ->nullable()
                ->constrained()
                ->nullOnDelete();

            $table->foreignId('ward_id')
                ->nullable()
                ->constrained()
                ->nullOnDelete();

            $table->foreignId('street_id')
                ->nullable()
                ->constrained()
                ->nullOnDelete();

            $table->string('address_line', 255)->nullable();
            $table->string('postal_code', 20)->nullable();

            $table->timestamps();

            $table->index('country_id');
            $table->index('region_state_id');
            $table->index('city_id');
            $table->index('township_id');
            $table->index('ward_id');
            $table->index('street_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('addresses');
    }
};