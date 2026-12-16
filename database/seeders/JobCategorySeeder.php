<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class JobCategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            [
                'name' => 'Web Development',
                'description' => 'Frontend, backend, and full-stack web development.',
            ],
            [
                'name' => 'Mobile App Development',
                'description' => 'Android, iOS, and cross-platform mobile applications.',
            ],
            [
                'name' => 'Software Engineering',
                'description' => 'Software architecture, application development, and engineering.',
            ],
            [
                'name' => 'UI/UX & Graphic Design',
                'description' => 'User interface, user experience, and graphic design.',
            ],
            [
                'name' => 'Data Science & Analytics',
                'description' => 'Data analysis, data engineering, and business intelligence.',
            ],
            [
                'name' => 'Artificial Intelligence & Machine Learning',
                'description' => 'AI development, machine learning, and deep learning.',
            ],
            [
                'name' => 'Cybersecurity',
                'description' => 'Information security, network security, and penetration testing.',
            ],
            [
                'name' => 'Networking & System Administration',
                'description' => 'Network infrastructure, server administration, and IT operations.',
            ],
            [
                'name' => 'Cloud Computing & DevOps',
                'description' => 'Cloud infrastructure, deployment, and DevOps engineering.',
            ],
            [
                'name' => 'Database Administration',
                'description' => 'Database design, administration, optimization, and maintenance.',
            ],
            [
                'name' => 'Software Testing & Quality Assurance',
                'description' => 'Manual testing, automated testing, and software quality assurance.',
            ],
            [
                'name' => 'IT Support & Helpdesk',
                'description' => 'Technical support, troubleshooting, and IT helpdesk services.',
            ],
            [
                'name' => 'Project Management & Business Analysis',
                'description' => 'IT project coordination, business analysis, and requirements management.',
            ],
            [
                'name' => 'Digital Marketing & SEO',
                'description' => 'Digital marketing, search engine optimization, and online advertising.',
            ],
            [
                'name' => 'Other',
                'description' => 'Other technology and related professional fields.',
            ],
        ];

        foreach ($categories as $category) {
            DB::table('job_categories')->updateOrInsert(
                ['name' => $category['name']],
                [
                    'description' => $category['description'],
                    'updated_at' => now(),
                    'created_at' => now(),
                ]
            );
        }
    }
}
