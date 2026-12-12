<?php

namespace App\Repositories;

use App\Models\Job;
use App\Models\JobApplication;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class ApplicationRepository extends BaseRepository
{
    public function __construct()
    {
        // Initialize BaseRepository with the JobApplication model.
        parent::__construct('JobApplication');
    }

    // Check whether the user has already applied for this job.
    public function hasApplied(User $user, Job $job): bool
    {
        return $user->jobApplications()
            ->where('job_id', $job->id)
            ->exists();
    }

    // Create a new job application.
    public function createApplication(array $data): JobApplication
    {
        return $this->model->create($data);
    }

    // Retrieve all applications submitted by a user.
    public function getUserApplications(User $user): Collection
    {
        return $user->jobApplications()
            ->with(['job.company', 'status', 'resume'])
            ->latest('applied_at')
            ->get();
    }

    // Find an application belonging to a specific user.
    public function findUserApplication(
        User $user,
        int $applicationId
    ): ?JobApplication {
        return $user->jobApplications()
            ->with(['job.company', 'status', 'resume'])
            ->find($applicationId);
    }

    // Retrieve applications for jobs owned by a company.
    // Recruiters can only view applications for jobs assigned to them.
    public function getCompanyApplications(
        int $companyId,
        User $user
    ): LengthAwarePaginator {

        // Get the company-level recruiter role ID.
        $recruiterRoleId = Role::query()
            ->where('name', 'recruiter')
            ->where('scope', 'company')
            ->where('guard_name', 'web')
            ->value('id');

        // Check whether the authenticated user is a recruiter
        // in this specific company.
        $isRecruiter = $recruiterRoleId
            && $user->companies()
                ->where('companies.id', $companyId)
                ->wherePivot('role_id', $recruiterRoleId)
                ->exists();

        return $this->model->newQuery()
            ->whereHas('job', function ($query) use ($companyId, $isRecruiter, $user) {

                $query->where('company_id', $companyId);

                // Recruiters only see applications for their assigned jobs.
                if ($isRecruiter) {
                    $query->where('assigned_recruiter_id', $user->id);
                }
            })
            ->with([
                'job',
                'user.userProfile',
                'user.educations',
                'user.experiences',
                'user.skills',
                'user.certifications',
                'user.resumes',
                'resume',
                'status',
            ])
            ->latest('applied_at')
            ->paginate(15);
    }


    // Retrieve shortlisted applicants for a company.
    public function getCompanyShortlistedApplications(
        int $companyId,
        User $user
    ): LengthAwarePaginator {

        // Get the company-level recruiter role ID.
        $recruiterRoleId = Role::query()
            ->where('name', 'recruiter')
            ->where('scope', 'company')
            ->where('guard_name', 'web')
            ->value('id');

        // Check whether the authenticated user is a recruiter
        // in this specific company.
        $isRecruiter = $recruiterRoleId
            && $user->companies()
                ->where('companies.id', $companyId)
                ->wherePivot('role_id', $recruiterRoleId)
                ->exists();

        return $this->model->newQuery()
            ->whereHas('job', function ($query) use ($companyId, $isRecruiter, $user) {

                $query->where('company_id', $companyId);

                // Recruiters only see applications for their assigned jobs.
                if ($isRecruiter) {
                    $query->where('assigned_recruiter_id', $user->id);
                }
            })
            ->whereHas('status', function ($query) {
                $query->where('value', 'shortlisted');
            })
            ->with([
                'job',
                'user.userProfile',
                'user.educations',
                'user.experiences',
                'user.skills',
                'user.certifications',
                'user.resumes',
                'resume',
                'status',
            ])
            ->latest('applied_at')
            ->paginate(15);
    }


    // Retrieve one applicant's details for a company application.
    public function findCompanyApplication(
        int $companyId,
        User $user,
        int $applicationId
    ): ?JobApplication {

        // Get the company-level recruiter role ID.
        $recruiterRoleId = Role::query()
            ->where('name', 'recruiter')
            ->where('scope', 'company')
            ->where('guard_name', 'web')
            ->value('id');

        // Check whether the user is a recruiter in this company.
        $isRecruiter = $recruiterRoleId
            && $user->companies()
                ->where('companies.id', $companyId)
                ->wherePivot('role_id', $recruiterRoleId)
                ->exists();

        return $this->model->newQuery()
            ->where('id', $applicationId)
            ->whereHas('job', function ($query) use ($companyId, $isRecruiter, $user) {

                $query->where('company_id', $companyId);

                // Recruiters can only access their assigned jobs.
                if ($isRecruiter) {
                    $query->where('assigned_recruiter_id', $user->id);
                }
            })
            ->with([
                'job.company',
                'job.category',
                'user.userProfile',
                'user.educations',
                'user.experiences',
                'user.skills',
                'user.certifications',
                'user.resumes',
                'resume',
                'status',
            ])
            ->first();
    }

    // Update an application's status and record its history.
    public function updateStatusWithHistory(
        JobApplication $application,
        int $newStatusId,
        User $changedBy,
        ?string $note = null
    ): JobApplication {

        // Remember the previous status before updating.
        $oldStatusId = $application->status_id;

        // Update the application's current status.
        $application->update([
            'status_id' => $newStatusId,
        ]);

        // Record who changed the status and when.
        DB::table('application_status_histories')->insert([
            'job_application_id' => $application->id,
            'changed_by' => $changedBy->id,
            'old_status_id' => $oldStatusId,
            'new_status_id' => $newStatusId,
            'note' => $note,
            'created_at' => now(),
        ]);

        return $application->fresh([
            'job.company',
            'status',
            'user',
            'resume',
        ]);
    }
}
