<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('interviews', function (Blueprint $table) {
            $table->id();

            $table->foreignId('job_application_id')
                ->constrained('job_applications')
                ->cascadeOnDelete();

            $table->foreignId('scheduled_by')
                ->constrained('users')
                ->cascadeOnDelete();

            $table->foreignId('interviewer_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->foreignId('interview_type_id')
                ->constrained('common_values')
                ->restrictOnDelete();

            $table->timestamp('scheduled_at');

            $table->string('meeting_link')->nullable();
            $table->string('location')->nullable();

            $table->foreignId('status_id')
                ->constrained('common_values')
                ->restrictOnDelete();

            $table->text('notes')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('interviews');
    }
};