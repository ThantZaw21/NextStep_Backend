<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notifications', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->foreignId('notification_type_id')
                ->constrained('common_values')
                ->restrictOnDelete();

            $table->string('related_table')->nullable();
            $table->unsignedBigInteger('related_record_id')->nullable();

            $table->string('title');
            $table->text('message');

            $table->boolean('is_read')->default(false);

            $table->timestamps();

            $table->index(['user_id', 'is_read']);
            $table->index(['related_table', 'related_record_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifications');
    }
};