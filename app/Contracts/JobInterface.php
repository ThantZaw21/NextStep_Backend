<?php

namespace App\Contracts;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use App\Models\Job;
use App\Models\User;

interface JobInterface extends BaseInterface
{
    public function getPublishedJobs(array $filters): LengthAwarePaginator;

    // Retrieve published jobs and internships for a specific company.
    public function getPublishedCompanyJobs(int $companyId): LengthAwarePaginator;
    public function getPublishedJobById(int $id): ?Job;

    // Retrieve jobs and internships belonging to a specific company.
    public function getCompanyJobs(
        int $companyId,
        User $user
    ): LengthAwarePaginator;
    public function getCompanyJob(int $jobId, int $companyId, User $user): ?Job;
    // Delete a job only when it belongs to the specified company.
    public function deleteCompanyJob(int $jobId, int $companyId): bool;
    public function updateCompanyJob(int $jobId, int $companyId, array $data): ?Job;
    public function countCompanyJobs(int $companyId, User $user): int;

    public function countActiveCompanyJobs(int $companyId, User $user): int;
}