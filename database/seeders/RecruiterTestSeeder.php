<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Company;
use App\Models\Role;
use Illuminate\Database\Seeder;

class RecruiterTestSeeder extends Seeder
{
    public function run(): void
    {
        $company = Company::findOrFail(5);
        $role = Role::firstOrCreate(
            [
                'name' => 'recruiter',
                'scope' => 'company',
                'guard_name' => 'web',
            ]
        );

        $recruiter = User::firstOrCreate(
            ['email' => 'recruiter.test@gmail.com'],
            [
                'first_name' => 'Test',
                'last_name' => 'Recruiter',
                'name' => 'Test Recruiter',
                'password' => 'LocalOnly!2026',
                'email_verified_at' => now(),
            ]
        );

        $company->users()->syncWithoutDetaching([
            $recruiter->id => [
                'role_id' => $role->id,
            ],
        ]);
    }
}