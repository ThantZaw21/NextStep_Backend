<?php

namespace App\Repositories;

use App\Models\User;

class AdminUserRepository
{
    /**
     * Retrieve user management statistics.
     */
    public function getStatistics(): array
    {
        return [
            'total_users' => User::count(),

            'job_seekers' => User::whereHas('roles', function ($query) {
                $query->where('name', 'job_seeker')
                    ->where('guard_name', 'web');
            })->count(),

            'recruiters' => User::whereHas('roles', function ($query) {
                $query->where('name', 'recruiter')
                    ->where('guard_name', 'web');
            })->count(),

            'suspended_users' => User::where('is_active', false)->count(),
        ];
    }

    /**
     * Retrieve all users with their assigned roles.
     */
    public function getAllUsers()
    {
        return User::with('roles:id,name,guard_name')
            ->latest()
            ->get([
                'id',
                'first_name',
                'middle_name',
                'last_name',
                'email',
                'is_active',
                'created_at',
            ]);
    }
}
