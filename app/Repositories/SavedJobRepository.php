<?php

namespace App\Repositories;

use App\Models\SavedJob;
use Illuminate\Database\Eloquent\Collection;

class SavedJobRepository extends BaseRepository
{
    public function __construct()
    {
        // Initialize BaseRepository with the SavedJob model.
        parent::__construct('SavedJob');
    }

    /**
     * Get all jobs saved by a specific user.
     */
    public function getByUser(int $userId): Collection
    {
        return $this->model->newQuery()
            ->with(['job.company.logo'])
            ->where('user_id', $userId)
            ->latest('created_at')
            ->get();
    }

    /**
     * Save a job for a user.
     * firstOrCreate prevents duplicate saved records.
     *
     * @return SavedJob
     */
    public function save(int $userId, int $jobId): SavedJob
    {
        /** @var SavedJob $savedJob */
        $savedJob = $this->model->newQuery()->firstOrCreate(
            [
                'user_id' => $userId,
                'job_id' => $jobId,
            ],
            [
                'created_at' => now(),
            ]
        );

        return $savedJob;
    }

    /**
     * Remove a saved job.
     */
    public function remove(int $userId, int $jobId): bool
    {
        $deleted = $this->model->newQuery()
            ->where('user_id', $userId)
            ->where('job_id', $jobId)
            ->delete();

        return $deleted > 0;
    }

    /**
     * Check whether a user has saved a job.
     */
    public function exists(int $userId, int $jobId): bool
    {
        return $this->model->newQuery()
            ->where('user_id', $userId)
            ->where('job_id', $jobId)
            ->exists();
    }
}
