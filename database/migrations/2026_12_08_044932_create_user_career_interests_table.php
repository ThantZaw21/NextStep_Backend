
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_career_interests', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->foreignId('master_data_item_id')
                ->constrained('master_data_items')
                ->cascadeOnDelete();

            $table->timestamps();

            $table->unique(['user_id', 'master_data_item_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_career_interests');
    }
};
