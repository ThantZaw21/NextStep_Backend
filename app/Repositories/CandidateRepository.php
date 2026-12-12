<?php

namespace App\Repositories;

use App\Models\User;

class CandidateRepository extends BaseRepository
{
    public function __construct()
    {
        // Tell BaseRepository to use the User model.
        parent::__construct('User');
    }

    public function getCandidates()
    {
        return $this->model->newQuery()
            ->with([
                'userProfile',
                'educations',
                'experiences',
                'skills',
                'resumes',
            ])
            ->role('job_seeker')
            ->where('is_active', true)
            ->whereNotNull('email_verified_at')
            ->latest()
            ->paginate(12);
    }

    public function findContactableCandidate(int $candidateId): User
    {
        return $this->model->newQuery()
            ->role('job_seeker')
            ->where('is_active', true)
            ->whereNotNull('email_verified_at')
            ->findOrFail($candidateId);
    }
}
