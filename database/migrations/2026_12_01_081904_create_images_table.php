<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('images', function (Blueprint $table) {
            $table->id();

            $table->string('related_table');
            $table->unsignedBigInteger('related_record_id');

            $table->string('image_type');
            $table->string('file_name');
            $table->string('file_path');

            $table->timestamps();

            $table->index(['related_table', 'related_record_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('images');
    }
};