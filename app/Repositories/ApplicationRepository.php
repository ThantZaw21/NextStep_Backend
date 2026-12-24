<?php

namespace App\Repositories;

use App\Models\Job;
use App\Models\JobApplication;
use App\Models\Role;
use App\Models\User;
use App\Models\JobOffer;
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
            ->with([
                'job.company.logo',
                'status',
                'resume',
                'offer.salaryPeriod',
            ])
            ->latest('applied_at')
            ->get();
    }

    // Find an application belonging to a specific user.
    public function findUserApplication(
        User $user,
        int $applicationId
    ): ?JobApplication {
        return $user->jobApplications()
            ->with([
                'job.company.logo',
                'status',
                'resume',
                'offer.salaryPeriod',
            ])
            ->find($applicationId);
    }

    // Retrieve applications for jobs owned by a company.
    // Recruiters can only view applications for jobs assigned to them.
    public function getCompanyApplications(
        int $companyId,
        User $user
    ): LengthAwarePaginator {

        // Get company-scoped owner and recruiter role IDs.
        $roles = Role::query()
            ->whereIn('name', ['owner', 'recruiter'])
            ->where('scope', 'company')
            ->where('guard_name', 'web')
            ->pluck('id', 'name');

        $ownerRoleId = $roles->get('owner');
        $recruiterRoleId = $roles->get('recruiter');

        // Get the user's role in this company.
        $companyRoleId = $user->companies()
            ->where('companies.id', $companyId)
            ->value('company_users.role_id');

        $isOwner = $ownerRoleId
            && (int) $companyRoleId === (int) $ownerRoleId;

        $isRecruiter = $recruiterRoleId
            && (int) $companyRoleId === (int) $recruiterRoleId;

        // Reject unauthorized company members.
        abort_unless(
            $isOwner || $isRecruiter,
            403,
            'You are not authorized to view company applicants.'
        );

        return $this->model->newQuery()
            ->whereHas('job', function ($query) use ($companyId, $isRecruiter, $user) {
                $query->where('company_id', $companyId);

                // Recruiters only see applications for assigned jobs.
                if ($isRecruiter) {
                    $query->where('assigned_recruiter_id', $user->id);
                }
            })
            ->with([
                'job',
                'user.userProfile.careerStatus',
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

        // Get company-scoped owner and recruiter role IDs.
        $roles = Role::query()
            ->whereIn('name', ['owner', 'recruiter'])
            ->where('scope', 'company')
            ->where('guard_name', 'web')
            ->pluck('id', 'name');

        $ownerRoleId = $roles->get('owner');
        $recruiterRoleId = $roles->get('recruiter');

        // Get the user's role in this company.
        $companyRoleId = $user->companies()
            ->where('companies.id', $companyId)
            ->value('company_users.role_id');

        $isOwner = $ownerRoleId
            && (int) $companyRoleId === (int) $ownerRoleId;

        $isRecruiter = $recruiterRoleId
            && (int) $companyRoleId === (int) $recruiterRoleId;

        // Reject unauthorized users.
        abort_unless(
            $isOwner || $isRecruiter,
            403,
            'You are not authorized to view shortlisted applicants.'
        );

        return $this->model->newQuery()
            ->whereHas('job', function ($query) use ($companyId, $isRecruiter, $user) {
                $query->where('company_id', $companyId);

                // Recruiters only see their assigned jobs.
                if ($isRecruiter) {
                    $query->where('assigned_recruiter_id', $user->id);
                }
            })
            ->whereHas('status', function ($query) {
                $query->where('value', 'shortlisted');
            })
            ->with([
                'job',
                'user.userProfile.careerStatus',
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
        // Get company-scoped owner and recruiter role IDs.
        $roles = Role::query()
            ->whereIn('name', ['owner', 'recruiter'])
            ->where('scope', 'company')
            ->where('guard_name', 'web')
            ->pluck('id', 'name');

        $ownerRoleId = $roles->get('owner');
        $recruiterRoleId = $roles->get('recruiter');

        // Get the user's role in this company.
        $companyRoleId = $user->companies()
            ->where('companies.id', $companyId)
            ->value('company_users.role_id');

        $isOwner = $ownerRoleId
            && (int) $companyRoleId === (int) $ownerRoleId;

        $isRecruiter = $recruiterRoleId
            && (int) $companyRoleId === (int) $recruiterRoleId;

        // Reject unauthorized users.
        abort_unless(
            $isOwner || $isRecruiter,
            403,
            'You are not authorized to access this applicant.'
        );

        return $this->model->newQuery()
            ->where('id', $applicationId)
            ->whereHas('job', function ($query) use ($companyId, $isRecruiter, $user) {
                $query->where('company_id', $companyId);

                // Recruiters can only access applicants for assigned jobs.
                if ($isRecruiter) {
                    $query->where('assigned_recruiter_id', $user->id);
                }
            })
            ->with([
                'job.company',
                'job.category',
                'user.userProfile.careerStatus',
                'user.educations',
                'user.experiences',
                'user.skills',
                'user.certifications',
                'user.resumes',
                'resume',
                'status',
                'offer.salaryPeriod',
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

    /**
     * Create a formal job offer for an application.
     */
    public function createOffer(
        JobApplication $application,
        array $data
    ): JobOffer {
        return $application->offer()->create([
            ...$data,
            'offered_at' => now(),
        ]);
    }

    public function getCompanyApplicationIds(int $companyId, User $user)
    {
        $roles = Role::query()
            ->whereIn('name', ['owner', 'recruiter'])
            ->where('scope', 'company')
            ->where('guard_name', 'web')
            ->pluck('id', 'name');

        $companyRoleId = $user->companies()
            ->where('companies.id', $companyId)
            ->value('company_users.role_id');

        $isOwner = $roles->get('owner')
            && (int) $companyRoleId === (int) $roles->get('owner');

        $isRecruiter = $roles->get('recruiter')
            && (int) $companyRoleId === (int) $roles->get('recruiter');

        abort_unless($isOwner || $isRecruiter, 403);

        return $this->model->newQuery()
            ->whereHas('job', function ($query) use ($companyId, $isRecruiter, $user) {
                $query->where('company_id', $companyId);

                if ($isRecruiter) {
                    $query->where('assigned_recruiter_id', $user->id);
                }
            })
            ->pluck('id');
    }

    public function countCompanyApplications(int $companyId, User $user): int
    {
        // Reuse the existing company application IDs and permission checks.
        return $this->getCompanyApplicationIds($companyId, $user)->count();
    }

    public function countCompanyShortlistedApplications(
        int $companyId,
        User $user
    ): int {
        return $this->model->newQuery()
            ->whereIn(
                'id',
                $this->getCompanyApplicationIds($companyId, $user)
            )
            ->whereHas('status', function ($query) {
                $query->where('value', 'shortlisted');
            })
            ->count();
    }
}
