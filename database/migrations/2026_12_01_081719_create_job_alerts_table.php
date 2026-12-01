<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('job_alerts', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->string('keyword')->nullable();
            $table->string('location')->nullable();

            $table->foreignId('category_id')
                ->nullable()
                ->constrained('job_categories')
                ->nullOnDelete();

            $table->foreignId('job_type_id')
                ->nullable()
                ->constrained('common_values')
                ->nullOnDelete();

            $table->foreignId('employment_type_id')
                ->nullable()
                ->constrained('common_values')
                ->nullOnDelete();

            $table->foreignId('work_type_id')
                ->nullable()
                ->constrained('common_values')
                ->nullOnDelete();

            $table->foreignId('experience_level_id')
                ->nullable()
                ->constrained('common_values')
                ->nullOnDelete();

            $table->boolean('is_active')->default(true);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('job_alerts');
    }
};