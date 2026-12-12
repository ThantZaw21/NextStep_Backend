<?php

namespace App\Repositories;

use App\Models\Candidate;

class CandidateRepository extends BaseRepository
{
    public function __construct()
    {
        // Use the candidate-specific model view over the users table.
        parent::__construct('Candidate');
    }

    public function allByRole(string $role)
    {
        // Candidate discovery is always scoped to eligible job seekers;
        // $role is part of the shared repository contract.
        $candidates = $this->model->newQuery()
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

        $candidates->getCollection()->transform(function (Candidate $candidate) {
            $candidate->setRelation(
                'resumes',
                $candidate->resumes->map(fn ($resume) => [
                    'id' => $resume->id,
                    'file_name' => basename($resume->resume_file),
                ])
            );

            return $candidate;
        });

        return $candidates;
    }

    public function findContactableCandidate(int $candidateId): Candidate
    {
        return $this->model->newQuery()
            ->role('job_seeker')
            ->where('is_active', true)
            ->whereNotNull('email_verified_at')
            ->findOrFail($candidateId);
    }
}
