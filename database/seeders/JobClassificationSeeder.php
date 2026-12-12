<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class JobClassificationSeeder extends Seeder
{
    public function run(): void
    {
        $classifications = [
            'job_type' => [
                ['label' => 'Job', 'value' => 'job'],
                ['label' => 'Internship', 'value' => 'internship'],
            ],
            'employment_type' => [
                ['label' => 'Full-time', 'value' => 'full_time'],
                ['label' => 'Part-time', 'value' => 'part_time'],
                ['label' => 'Contract', 'value' => 'contract'],
                ['label' => 'Temporary', 'value' => 'temporary'],
            ],
            'work_type' => [
                ['label' => 'On-site', 'value' => 'on_site'],
                ['label' => 'Remote', 'value' => 'remote'],
                ['label' => 'Hybrid', 'value' => 'hybrid'],
            ],
            'experience_level' => [
                ['label' => 'Entry Level', 'value' => 'entry_level'],
                ['label' => 'Junior Level', 'value' => 'junior_level'],
                ['label' => 'Mid Level', 'value' => 'mid_level'],
                ['label' => 'Senior Level', 'value' => 'senior_level'],
                ['label' => 'Manager', 'value' => 'manager'],
            ],
            'payment_type' => [
                ['label' => 'Salary', 'value' => 'salary'],
                ['label' => 'Hourly Rate', 'value' => 'hourly_rate'],
                ['label' => 'Negotiable', 'value' => 'negotiable'],
                ['label' => 'Unpaid', 'value' => 'unpaid'],
            ],
            'payment_period' => [
                ['label' => 'Per Month', 'value' => 'per_month'],
                ['label' => 'Per Year', 'value' => 'per_year'],
                ['label' => 'Per Hour', 'value' => 'per_hour'],
                ['label' => 'Per Day', 'value' => 'per_day'],
            ],
        ];

        foreach ($classifications as $category => $options) {
            foreach ($options as $index => $option) {
                DB::table('common_values')->updateOrInsert(
                    ['category' => $category, 'value' => $option['value']],
                    [
                        'label' => $option['label'],
                        'sort_order' => $index + 1,
                        'is_active' => true,
                        'updated_at' => now(),
                        'created_at' => now(),
                    ],
                );
            }
        }

        // Repair rows written by the old frontend, which submitted fixed IDs
        // that could point at unrelated common values such as job statuses.
        $legacyMappings = [
            'job_type_id' => [1 => 'job', 2 => 'internship'],
            'employment_type_id' => [
                1 => 'full_time',
                2 => 'part_time',
                3 => 'contract',
                4 => 'temporary',
            ],
            'work_type_id' => [1 => 'on_site', 2 => 'remote', 3 => 'hybrid'],
            'experience_level_id' => [
                3 => 'entry_level',
                4 => 'junior_level',
                5 => 'mid_level',
                6 => 'senior_level',
                7 => 'manager',
            ],
            'payment_type_id' => [1 => 'salary', 2 => 'hourly_rate', 3 => 'negotiable'],
            'payment_period_id' => [
                1 => 'per_month',
                2 => 'per_year',
                3 => 'per_hour',
                4 => 'per_day',
            ],
        ];

        foreach ($legacyMappings as $column => $mapping) {
            $category = str_replace('_id', '', $column);

            foreach ($mapping as $legacyId => $value) {
                $correctId = DB::table('common_values')
                    ->where('category', $category)
                    ->where('value', $value)
                    ->value('id');

                DB::table('jobs')
                    ->where($column, $legacyId)
                    ->whereExists(function ($query) use ($column, $category) {
                        $query->selectRaw('1')
                            ->from('common_values')
                            ->whereColumn('common_values.id', 'jobs.' . $column)
                            ->where('common_values.category', '!=', $category);
                    })
                    ->update([$column => $correctId]);
            }
        }
    }
}
