<?php

namespace App\Services;

use App\Contracts\JobInterface;
use App\Models\User;
use App\Models\CommonValue;
use App\Models\Role;
use App\Models\Job;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class JobService
{
    public function __construct(
        protected JobInterface $jobRepository
    ) {
    }

    public function createJob(array $data, User $user): Model
    {
        // Get the company associated with the authenticated user.
        $company = $user->companies()->firstOrFail();

        // Get the user's role directly from the company pivot.
        $companyRoleId = (int) $company->pivot->role_id;

        // Get company-scoped owner and recruiter role IDs.
        $roles = Role::query()
            ->whereIn('name', ['owner', 'recruiter'])
            ->where('scope', 'company')
            ->where('guard_name', 'web')
            ->pluck('id', 'name');

        $ownerRoleId = (int) $roles->get('owner');
        $recruiterRoleId = (int) $roles->get('recruiter');

        $isOwner = $companyRoleId === $ownerRoleId;
        $isRecruiter = $companyRoleId === $recruiterRoleId;

        // Only company owners and recruiters can create job posts.
        if (!$isOwner && !$isRecruiter) {
            throw ValidationException::withMessages([
                'company' => [
                    'You are not authorized to create job posts for this company.',
                ],
            ]);
        }

        // Recruiters can only assign posts to themselves.
        if ($isRecruiter) {
            if (
                !empty($data['assigned_recruiter_id'])
                && (int) $data['assigned_recruiter_id'] !== (int) $user->id
            ) {
                throw ValidationException::withMessages([
                    'assigned_recruiter_id' => [
                        'Recruiters can only assign posts to themselves.',
                    ],
                ]);
            }

            // Automatically assign the post to the authenticated recruiter.
            $data['assigned_recruiter_id'] = $user->id;
        }

        // Owners may assign posts to recruiters belonging to their company.
        if ($isOwner && !empty($data['assigned_recruiter_id'])) {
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

        // Scheduled jobs remain drafts until the scheduler publishes them.
        $statusValue = $data['action'] === 'scheduled'
            ? 'draft'
            : $data['action'];

        $status = CommonValue::query()
            ->where('category', 'job_status')
            ->where('value', $statusValue)
            ->where('is_active', true)
            ->first();

        if (!$status) {
            throw ValidationException::withMessages([
                'action' => [
                    'The selected job status is invalid.',
                ],
            ]);
        }

        if ($data['action'] !== 'scheduled') {
            $data['scheduled_at'] = null;
        }

        // Remove the frontend-only action field.
        unset($data['action']);

        // Create the job post.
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
        return $this->jobRepository->getPublishedCompanyJobs($companyId);
    }

    public function getCompanyJobs(User $user): LengthAwarePaginator
    {
        // Get the company associated with the authenticated user.
        $company = $user->companies()->firstOrFail();

        // Get the user's company role.
        $companyRoleId = (int) $company->pivot->role_id;

        // Get allowed company role IDs.
        $roles = Role::query()
            ->whereIn('name', ['owner', 'recruiter'])
            ->where('scope', 'company')
            ->where('guard_name', 'web')
            ->pluck('id', 'name');

        $ownerRoleId = (int) $roles->get('owner');
        $recruiterRoleId = (int) $roles->get('recruiter');

        // Reject users without an authorized company role.
        if (!in_array($companyRoleId, [$ownerRoleId, $recruiterRoleId], true)) {
            throw ValidationException::withMessages([
                'company' => ['You are not authorized to view company job posts.'],
            ]);
        }

        return $this->jobRepository->getCompanyJobs(
            $company->id,
            $user
        );
    }

    public function getCompanyJob(int $jobId, User $user): ?Job
    {
        $company = $user->companies()->firstOrFail();

        return $this->jobRepository->getCompanyJob(
            $jobId,
            $company->id,
            $user
        );
    }

    // Count all jobs visible to the company member.
    public function countCompanyJobs(User $user): int
    {
        $company = $user->companies()->firstOrFail();

        return $this->jobRepository->countCompanyJobs(
            $company->id,
            $user
        );
    }

    // Count published jobs visible to the company member.
    public function countActiveCompanyJobs(User $user): int
    {
        $company = $user->companies()->firstOrFail();

        return $this->jobRepository->countActiveCompanyJobs(
            $company->id,
            $user
        );
    }

    public function updateCompanyJob(
        int $jobId,
        array $data,
        User $user
    ): Job {
        // Get the company associated with the authenticated user.
        $company = $user->companies()->firstOrFail();

        // Get company-scoped roles.
        $roles = Role::query()
            ->whereIn('name', ['owner', 'recruiter'])
            ->where('scope', 'company')
            ->where('guard_name', 'web')
            ->pluck('id', 'name');

        $ownerRoleId = (int) $roles->get('owner');
        $recruiterRoleId = (int) $roles->get('recruiter');

        // Get the user's role in this company.
        $companyRoleId = (int) $company->pivot->role_id;

        $isOwner = $companyRoleId === $ownerRoleId;
        $isRecruiter = $companyRoleId === $recruiterRoleId;

        if (!$isOwner && !$isRecruiter) {
            throw ValidationException::withMessages([
                'company' => ['You are not authorized to edit job posts.'],
            ]);
        }

        // Find the job within this company.
        $job = Job::where('company_id', $company->id)
            ->findOrFail($jobId);

        // Recruiters can edit only their assigned posts.
        if (
            $isRecruiter &&
            (int) $job->assigned_recruiter_id !== (int) $user->id
        ) {
            throw ValidationException::withMessages([
                'job' => ['You can only edit job posts assigned to you.'],
            ]);
        }

        // Recruiters cannot change the assigned recruiter.
        if ($isRecruiter) {
            unset($data['assigned_recruiter_id']);
        }

        // Owners can assign only recruiters belonging to this company.
        if ($isOwner && !empty($data['assigned_recruiter_id'])) {
            $isCompanyRecruiter = $company->users()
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

        // Update job status when an action is provided.
        if (!empty($data['action'])) {
            $statusValue = $data['action'] === 'scheduled'
                ? 'draft'
                : $data['action'];

            $status = CommonValue::query()
                ->where('category', 'job_status')
                ->where('value', $statusValue)
                ->where('is_active', true)
                ->first();

            if (!$status) {
                throw ValidationException::withMessages([
                    'action' => ['The selected job status is invalid.'],
                ]);
            }

            $data['status_id'] = $status->id;

            if ($data['action'] !== 'scheduled') {
                $data['scheduled_at'] = null;
            }
        }

        unset($data['action']);
        // Update the job through the repository.
        $updatedJob = $this->jobRepository->updateCompanyJob(
            $jobId,
            $company->id,
            $data
        );

        if (!$updatedJob) {
            throw ValidationException::withMessages([
                'job' => ['Job posting not found.'],
            ]);
        }

        return $updatedJob;
    }

    public function deleteCompanyJob(int $jobId, User $user): bool
    {
        // Get the company associated with the authenticated user.
        $company = $user->companies()->firstOrFail();

        // Get the user's role in this company.
        $companyRoleId = (int) $company->pivot->role_id;

        // Get the company owner role ID.
        $ownerRoleId = (int) Role::query()
            ->where('name', 'owner')
            ->where('scope', 'company')
            ->where('guard_name', 'web')
            ->value('id');

        // Only company owners can delete job posts.
        if (!$ownerRoleId || $companyRoleId !== $ownerRoleId) {
            throw ValidationException::withMessages([
                'job' => ['Only company owners can delete job posts.'],
            ]);
        }

        return $this->jobRepository->deleteCompanyJob(
            $jobId,
            $company->id
        );
    }
}
