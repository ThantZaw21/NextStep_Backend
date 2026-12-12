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
                'name' => 'Mobile Development',
                'description' => 'Android, iOS, and cross-platform mobile applications.',
            ],
            [
                'name' => 'Cybersecurity',
                'description' => 'Information security, network security, and penetration testing.',
            ],
            [
                'name' => 'Data Science',
                'description' => 'Data analysis, machine learning, and data engineering.',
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
