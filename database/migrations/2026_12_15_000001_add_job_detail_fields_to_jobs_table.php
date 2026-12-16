<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('jobs', function (Blueprint $table) {
            $table->text('learning_objectives')->nullable()->after('internship_duration');
            $table->text('responsibilities')->nullable()->after('learning_objectives');
            $table->text('qualifications')->nullable()->after('responsibilities');
        });
    }

    public function down(): void
    {
        Schema::table('jobs', function (Blueprint $table) {
            $table->dropColumn([
                'learning_objectives',
                'responsibilities',
                'qualifications',
            ]);
        });
    }
};
