<?php

namespace Database\Seeders;

use App\Models\CommonValue;
use Illuminate\Database\Seeder;

class InterviewTypeSeeder extends Seeder
{
    public function run(): void
    {
        $types = [
            [
                'label' => 'Online',
                'value' => 'online',
                'description' => 'Online interview conducted remotely.',
                'sort_order' => 1,
            ],
            [
                'label' => 'In-Person',
                'value' => 'inperson',
                'description' => 'Face-to-face interview at a physical location.',
                'sort_order' => 2,
            ],
        ];

        foreach ($types as $type) {
            CommonValue::updateOrCreate(
                [
                    'category' => 'interview_type',
                    'value' => $type['value'],
                ],
                [
                    'label' => $type['label'],
                    'description' => $type['description'],
                    'sort_order' => $type['sort_order'],
                    'is_active' => true,
                ]
            );
        }
    }
}
