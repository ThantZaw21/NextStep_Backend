<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class NotificationTypeSeeder extends Seeder
{
    public function run(): void
    {
        $types = [
            [
                'category' => 'notification_type',
                'label' => 'Candidate Contact',
                'value' => 'candidate_contact',
                'sort_order' => 1,
            ],
            [
                'category' => 'notification_type',
                'label' => 'Company Recruiter Invitation',
                'value' => 'company_recruiter_invitation',
                'sort_order' => 5,
            ],
        ];

        foreach ($types as $type) {
            DB::table('common_values')->updateOrInsert(
                [
                    'category' => $type['category'],
                    'value' => $type['value'],
                ],
                [
                    'label' => $type['label'],
                    'sort_order' => $type['sort_order'],
                    'is_active' => true,
                    'updated_at' => now(),
                    'created_at' => now(),
                ]
            );
        }
    }
}
