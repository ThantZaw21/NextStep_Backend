<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('job_offers', function (Blueprint $table) {
            $table->id();

            // One offer belongs to one job application.
            $table->foreignId('application_id')
                ->unique()
                ->constrained('job_applications')
                ->cascadeOnDelete();

            // Salary information.
            $table->decimal('salary_min', 12, 2)->nullable();
            $table->decimal('salary_max', 12, 2)->nullable();
            $table->string('currency', 10)->default('MMK');
            $table->foreignId('salary_period_id')
                ->nullable()
                ->constrained('common_values')
                ->restrictOnDelete();

            // Offer details.
            $table->string('location')->nullable();
            $table->date('response_deadline')->nullable();
            $table->date('expected_start_date')->nullable();
            $table->text('employer_message')->nullable();

            // Date when the recruiter sends the offer.
            $table->timestamp('offered_at');

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('job_offers');
    }
};