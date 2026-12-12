<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class CompanyRoleSeeder extends Seeder
{
    public function run(): void
    {
        $roles = ['owner', 'recruiter'];

        foreach ($roles as $name) {
            Role::query()->firstOrCreate(
                [
                    'name' => $name,
                    'guard_name' => 'web',
                ],
                [
                    'scope' => 'company',
                ]
            );
        }
    }
}