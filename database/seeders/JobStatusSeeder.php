<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class JobStatusSeeder extends Seeder
{
    public function run(): void
    {
        $statuses = [
            [
                'category' => 'job_status',
                'label' => 'Draft',
                'value' => 'draft',
                'sort_order' => 1,
            ],
            [
                'category' => 'job_status',
                'label' => 'Published',
                'value' => 'published',
                'sort_order' => 2,
            ],
        ];

        foreach ($statuses as $status) {
            DB::table('common_values')->updateOrInsert(
                [
                    'category' => $status['category'],
                    'value' => $status['value'],
                ],
                [
                    'label' => $status['label'],
                    'sort_order' => $status['sort_order'],
                    'is_active' => true,
                    'updated_at' => now(),
                    'created_at' => now(),
                ]
            );
        }
    }
}