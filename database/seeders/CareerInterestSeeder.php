<?php

namespace Database\Seeders;

use App\Models\MasterDataCategory;
use App\Models\MasterDataItem;
use Illuminate\Database\Seeder;

class CareerInterestSeeder extends Seeder
{
    public function run(): void
    {
        $category = MasterDataCategory::firstOrCreate(
            ['key' => 'career-interest'],
            [
                'name' => 'Career Interests',
                'description' => 'Available career interest areas.',
                'sort_order' => 10,
                'is_active' => true,
            ]
        );

        $interests = [
            'web-development' => 'Web Development',
            'mobile-development' => 'Mobile Development',
            'ui-ux-design' => 'UI/UX Design',
            'cybersecurity' => 'Cybersecurity',
            'data-science' => 'Data Science',
            'cloud-computing' => 'Cloud Computing',
            'artificial-intelligence' => 'Artificial Intelligence',
            'software-engineering' => 'Software Engineering',
            'devops' => 'DevOps',
            'game-development' => 'Game Development',
        ];

        foreach ($interests as $key => $label) {
            MasterDataItem::firstOrCreate(
                [
                    'master_data_category_id' => $category->id,
                    'key' => $key,
                ],
                [
                    'value' => $label,
                    'label' => $label,
                    'sort_order' => 0,
                    'is_active' => true,
                ]
            );
        }
    }
}
