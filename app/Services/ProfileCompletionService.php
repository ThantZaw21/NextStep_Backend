<?php

namespace App\Services;

use App\Models\User;

class ProfileCompletionService
{
    public function check(User $user): array
    {
        $user->loadMissing([
            'userProfile',
            'educations',
            'skills',
            'careerInterests',
            'customCareerInterests',
            'companies',
        ]);

        $sections = [];

        // Basic profile
        $profile = $user->userProfile;

        $sections['Basic Information'] = $profile
            && filled($profile->phone)
            && filled($profile->location)
            && filled($profile->headline)
            && filled($profile->bio)
            && $profile->career_status_id !== null;

        // Job Seeker requirements
        if ($user->hasRole('Job Seeker')) {
            $sections['Education'] = $user->educations->isNotEmpty();
            $sections['Skills'] = $user->skills->isNotEmpty();

            $sections['Career Interests'] =
                $user->careerInterests->isNotEmpty()
                || $user->customCareerInterests->isNotEmpty();
        }

        // Recruiter requirements
        if ($user->hasRole('Recruiter')) {
            $sections['Organization'] = $user->companies->contains(
                fn($company) => filled($company->name)
            );
        }

        $completed = count(array_filter($sections));
        $total = count($sections);

        $percentage = $total > 0
            ? (int) round(($completed / $total) * 100)
            : 0;

        return [
            'is_complete' => $completed === $total,
            'completion_percentage' => $percentage,
            'missing_sections' => array_keys(
                array_filter($sections, fn($complete) => !$complete)
            ),
        ];
    }
}
