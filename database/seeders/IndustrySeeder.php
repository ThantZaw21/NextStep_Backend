<?php

namespace Database\Seeders;

use App\Models\Industry;
use App\Models\JobCategory;
use Illuminate\Database\Seeder;

class IndustrySeeder extends Seeder
{
    public function run(): void
    {
        $industries = [
            'Information Technology' => [
                'Web Development',
                'Mobile App Development',
                'Software Engineering',
                'UI/UX & Graphic Design',
                'Data Science & Analytics',
                'Artificial Intelligence & Machine Learning',
                'Cybersecurity',
                'Networking & System Administration',
                'Cloud Computing & DevOps',
                'Database Administration',
                'Software Testing & Quality Assurance',
                'IT Support & Helpdesk',
            ],

            'Finance & Banking' => [
                'Accounting',
                'Financial Analysis',
                'Banking',
                'Auditing',
                'Investment Management',
            ],

            'Healthcare' => [
                'Nursing',
                'Medical Services',
                'Pharmacy',
                'Healthcare Administration',
            ],

            'Education' => [
                'Teaching',
                'Academic Administration',
                'Educational Technology',
            ],

            'Engineering' => [
                'Civil Engineering',
                'Electrical Engineering',
                'Mechanical Engineering',
            ],

            'Marketing & Advertising' => [
                'Digital Marketing & SEO',
                'Content Marketing',
                'Social Media Marketing',
                'Brand Management',
            ],

            'Sales & Business' => [
                'Sales',
                'Business Development',
                'Business Analysis',
            ],

            'Manufacturing' => [
                'Production',
                'Quality Control',
                'Operations Management',
            ],

            'Hospitality & Tourism' => [
                'Hotel Management',
                'Travel & Tourism',
                'Food & Beverage Services',
            ],

            'Human Resources' => [
                'Recruitment',
                'HR Management',
                'Training & Development',
            ],

            'Other' => [
                'Other',
            ],
        ];

        foreach ($industries as $industryName => $categoryNames) {
            $industry = Industry::updateOrCreate(
                ['name' => $industryName],
                ['description' => $industryName . ' industry']
            );

            foreach ($categoryNames as $categoryName) {
                JobCategory::updateOrCreate(
                    ['name' => $categoryName],
                    [
                        'industry_id' => $industry->id,
                        'description' => $categoryName . ' related jobs',
                    ]
                );
            }
        }
    }
}
