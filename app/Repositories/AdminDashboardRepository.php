<?php

namespace App\Repositories;

use App\Models\User;
use App\Models\Company;
use App\Models\Job;

class AdminDashboardRepository
{
    public function getStatistics(): array
    {
        return [
            'total_users' => User::count(),
            'total_companies' => Company::count(),
            'total_jobs' => Job::count(),
            'active_jobs' => Job::where('status_id', 1)->count(),
        ];
    }

    public function getRecentUsers()
    {
        return User::latest()
            ->take(5)
            ->get(['id', 'first_name', 'last_name', 'email', 'created_at']);
    }

    public function getRecentCompanies()
    {
        return Company::latest()
            ->take(5)
            ->get();
    }
}