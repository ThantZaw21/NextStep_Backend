<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('countries', function (Blueprint $table) {
            if (! Schema::hasColumn('countries', 'iso2')) {
                $table->string('iso2', 2)->nullable()->unique();
            }
            if (! Schema::hasColumn('countries', 'iso3')) {
                $table->string('iso3', 3)->nullable()->unique();
            }
            if (! Schema::hasColumn('countries', 'name_local')) {
                $table->string('name_local')->nullable();
            }
        });

        if (Schema::hasColumn('countries', 'iso_code')) {
            DB::table('countries')->whereNull('iso2')->whereNotNull('iso_code')->update([
                'iso2' => DB::raw('UPPER(SUBSTRING(iso_code, 1, 2))'),
            ]);
            DB::table('countries')->whereNull('iso3')->whereNotNull('iso_code')->update([
                'iso3' => DB::raw('UPPER(SUBSTRING(iso_code, 1, 3))'),
            ]);
        }

        if (! Schema::hasTable('states')) {
            Schema::create('states', function (Blueprint $table) {
                $table->id();
                $table->foreignId('country_id')->constrained()->cascadeOnDelete();
                $table->string('source_id', 40)->unique();
                $table->string('name');
                $table->string('name_local')->nullable();
                $table->string('slug')->nullable();
                $table->decimal('latitude', 10, 7)->nullable();
                $table->decimal('longitude', 10, 7)->nullable();
                $table->timestamps();
                $table->index(['country_id', 'name']);
            });
        }

        if (! Schema::hasTable('districts')) {
            Schema::create('districts', function (Blueprint $table) {
                $table->id();
                $table->foreignId('state_id')->constrained()->cascadeOnDelete();
                $table->string('source_id', 40)->unique();
                $table->string('name');
                $table->string('name_local')->nullable();
                $table->string('slug')->nullable();
                $table->decimal('latitude', 10, 7)->nullable();
                $table->decimal('longitude', 10, 7)->nullable();
                $table->timestamps();
                $table->index(['state_id', 'name']);
            });
        }

        Schema::table('townships', function (Blueprint $table) {
            $table->foreignId('district_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('source_id', 40)->nullable()->unique();
            $table->string('name_local')->nullable()->after('name');
            $table->string('slug')->nullable()->after('name_local');
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->index(['district_id', 'name']);
        });

        Schema::table('wards', function (Blueprint $table) {
            $table->string('source_id', 48)->nullable()->unique()->after('township_id');
            $table->string('name_local')->nullable()->after('name');
            $table->string('slug')->nullable()->after('name_local');
            $table->string('postal_code', 20)->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->index(['township_id', 'name']);
        });
    }

    public function down(): void
    {
        // Imported administrative data should not be discarded automatically.
        throw new RuntimeException('The Myanmar location schema migration cannot be rolled back safely.');
    }
};
