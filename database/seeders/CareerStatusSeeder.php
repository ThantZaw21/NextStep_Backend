<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CareerStatusSeeder extends Seeder
{
    public function run(): void
    {
        $statuses = [
            ['label' => 'Employed', 'value' => 'employed'],
            ['label' => 'Unemployed', 'value' => 'unemployed'],
            ['label' => 'Student', 'value' => 'student'],
            ['label' => 'Self-employed', 'value' => 'self_employed'],
            ['label' => 'Open to opportunities', 'value' => 'open_to_opportunities'],
            ['label' => 'Freelance', 'value' => 'freelance'],
        ];

        foreach ($statuses as $index => $status) {
            DB::table('common_values')->updateOrInsert(
                ['category' => 'career_status', 'value' => $status['value']],
                [
                    'label' => $status['label'],
                    'sort_order' => $index + 1,
                    'is_active' => true,
                    'updated_at' => now(),
                    'created_at' => now(),
                ],
            );
        }
    }
}
