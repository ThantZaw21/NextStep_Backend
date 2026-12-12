<?php

namespace Database\Seeders;

use App\Models\CommonValue;
use Illuminate\Database\Seeder;

class ApplicationStatusSeeder extends Seeder
{
    public function run(): void
    {
        $statuses = [
            [
                'label' => 'Submitted',
                'value' => 'submitted',
                'sort_order' => 1,
            ],
            [
                'label' => 'Under Review',
                'value' => 'under_review',
                'sort_order' => 2,
            ],
            [
                'label' => 'Shortlisted',
                'value' => 'shortlisted',
                'sort_order' => 3,
            ],
            [
                'label' => 'Interview',
                'value' => 'interview',
                'sort_order' => 4,
            ],
            [
                'label' => 'Offered',
                'value' => 'offered',
                'sort_order' => 5,
            ],
            [
                'label' => 'Hired',
                'value' => 'hired',
                'sort_order' => 6,
            ],
            [
                'label' => 'Rejected',
                'value' => 'rejected',
                'sort_order' => 7,
            ],
            [
                'label' => 'Withdrawn',
                'value' => 'withdrawn',
                'sort_order' => 8,
            ],
        ];

        foreach ($statuses as $status) {
            CommonValue::updateOrCreate(
                [
                    'category' => 'application_status',
                    'value' => $status['value'],
                ],
                [
                    'label' => $status['label'],
                    'sort_order' => $status['sort_order'],
                    'is_active' => true,
                ]
            );
        }
    }
}
