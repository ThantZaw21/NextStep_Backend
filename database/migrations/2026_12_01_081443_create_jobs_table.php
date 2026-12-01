<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jobs', function (Blueprint $table) {
            $table->id();

            $table->foreignId('company_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->foreignId('created_by')
                ->constrained('users')
                ->cascadeOnDelete();

            $table->string('title');

            $table->foreignId('job_type_id')
                ->constrained('common_values')
                ->restrictOnDelete();

            $table->foreignId('category_id')
                ->nullable()
                ->constrained('job_categories')
                ->nullOnDelete();

            $table->foreignId('assigned_recruiter_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->text('description');

            $table->string('location')->nullable();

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

            $table->unsignedInteger('vacancies')->default(1);

            $table->decimal('payment_min', 12, 2)->nullable();
            $table->decimal('payment_max', 12, 2)->nullable();

            $table->foreignId('payment_type_id')
                ->nullable()
                ->constrained('common_values')
                ->nullOnDelete();

            $table->foreignId('payment_period_id')
                ->nullable()
                ->constrained('common_values')
                ->nullOnDelete();

            $table->char('currency', 3)->nullable();

            $table->string('internship_duration')->nullable();

            $table->date('application_deadline')->nullable();

            $table->foreignId('status_id')
                ->constrained('common_values')
                ->restrictOnDelete();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jobs');
    }
};