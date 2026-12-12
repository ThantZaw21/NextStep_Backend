<?php

namespace App\Services;

use App\Models\SavedJob;
use App\Repositories\SavedJobRepository;
use App\Models\Job;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\ValidationException;

class SavedJobService
{
    protected SavedJobRepository $savedJobRepository;

    public function __construct(SavedJobRepository $savedJobRepository)
    {
        $this->savedJobRepository = $savedJobRepository;
    }

    /**
     * Retrieve all saved jobs belonging to a user.
     */
    public function getSavedJobs(int $userId): Collection
    {
        return $this->savedJobRepository->getByUser($userId);
    }

    /**
     * Save a job after checking that it exists.
     */
    public function saveJob(int $userId, int $jobId): SavedJob
    {
        // Check whether the job exists in the database.
        $jobExists = Job::where('id', $jobId)->exists();

        if (!$jobExists) {
            throw ValidationException::withMessages([
                'job_id' => ['This job is unavailable or no longer exists.'],
            ]);
        }

        // Save the job for the authenticated user.
        return $this->savedJobRepository->save($userId, $jobId);
    }

    /**
     * Remove a saved job belonging to the user.
     */
    public function removeSavedJob(int $userId, int $jobId): bool
    {
        return $this->savedJobRepository->remove($userId, $jobId);
    }

    /**
     * Check whether a job is saved by the user.
     */
    public function isSaved(int $userId, int $jobId): bool
    {
        return $this->savedJobRepository->exists($userId, $jobId);
    }
}
