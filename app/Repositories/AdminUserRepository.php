<?php

namespace App\Repositories;

use App\Models\User;
use App\Models\Role;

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
        $users = User::with([
            'roles:id,name,guard_name',
            'companies:id,name',
        ])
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

        $companyRoles = Role::where('scope', 'company')
            ->pluck('name', 'id');

        return $users->map(function ($user) use ($companyRoles) {
            $company = $user->companies->first();

            $user->display_role = $company
                ? match ($companyRoles[$company->pivot->role_id] ?? null) {
                    'owner' => 'Company Owner',
                    'recruiter' => 'Recruiter',
                    default => 'Company Member',
                }
                : ($user->roles->first()?->name ?? 'No Role');

            return $user;
        });
    }


    /**
     * Update a user's active status.
     */
    public function updateUserStatus(int $userId, bool $isActive): User
    {
        $user = User::findOrFail($userId);
        $user->is_active = $isActive;
        $user->save();

        return $user->fresh();
    }
}
