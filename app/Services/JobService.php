<?php

namespace App\Services;

use App\Contracts\JobInterface;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use App\Models\CommonValue;
use Illuminate\Validation\ValidationException;
use App\Models\Role;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use App\Models\Job;

class JobService
{
    public function __construct(
        protected JobInterface $jobRepository
    ) {
    }

    public function createJob(array $data, User $user): Model
    {
        $company = $user->companies()->firstOrFail();

        // Ensure the assigned recruiter belongs to this company.
        if (!empty($data['assigned_recruiter_id'])) {
            $recruiterRoleId = Role::query()
                ->where('name', 'recruiter')
                ->where('scope', 'company')
                ->where('guard_name', 'web')
                ->value('id');

            $isCompanyRecruiter = $recruiterRoleId
                && $company->users()
                    ->where('users.id', $data['assigned_recruiter_id'])
                    ->wherePivot('role_id', $recruiterRoleId)
                    ->exists();

            if (!$isCompanyRecruiter) {
                throw ValidationException::withMessages([
                    'assigned_recruiter_id' => [
                        'The selected recruiter does not belong to your company.',
                    ],
                ]);
            }
        }

        // Get the requested job status.
        $status = CommonValue::query()
            ->where('category', 'job_status')
            ->where('value', $data['action'])
            ->where('is_active', true)
            ->first();

        if (!$status) {
            throw ValidationException::withMessages([
                'action' => ['The selected job status is invalid.'],
            ]);
        }

        // Remove frontend-only field.
        unset($data['action']);

        return $this->jobRepository->create([
            ...$data,
            'company_id' => $company->id,
            'created_by' => $user->id,
            'status_id' => $status->id,
        ]);
    }
    public function getPublishedJobs(array $filters): LengthAwarePaginator
    {
        return $this->jobRepository->getPublishedJobs($filters);
    }

    public function getPublishedJobById(int $id): ?Job
    {
        return $this->jobRepository->getPublishedJobById($id);
    }

    public function getPublishedCompanyJobs(int $companyId): LengthAwarePaginator
    {
        // Retrieve only published jobs and internships for this company.
        return $this->jobRepository->getPublishedCompanyJobs($companyId);
    }
    public function getCompanyJobs(User $user): LengthAwarePaginator
    {
        // Get the company associated with the authenticated user.
        $company = $user->companies()->firstOrFail();

        // Pass company and user information to the repository.
        return $this->jobRepository->getCompanyJobs(
            $company->id,
            $user
        );
    }

    public function deleteCompanyJob(int $jobId, User $user): bool
    {
        // Get the company associated with the authenticated user.
        $company = $user->companies()->firstOrFail();

        // Delete the job only if it belongs to this company.
        return $this->jobRepository->deleteCompanyJob(
            $jobId,
            $company->id
        );
    }
}