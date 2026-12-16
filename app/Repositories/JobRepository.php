<?php

namespace App\Repositories;

use App\Contracts\JobInterface;
use App\Models\Job;
use App\Models\Role;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class JobRepository extends BaseRepository implements JobInterface
{
    public function __construct()
    {
        // Initialize BaseRepository with the Job model.
        parent::__construct('Job');
    }

    /**
     * Retrieve published jobs using the provided filters.
     */
    public function getPublishedJobs(array $filters): LengthAwarePaginator
    {
        return $this->model->newQuery()
            ->with([
                'company.logo',
                'category',
                'jobType',
                'employmentType',
                'workType',
                'experienceLevel',
                'paymentType',
                'paymentPeriod',
                'status',
                'recruiter',
            ])
            ->withCount('applications')

            // Only published jobs.
            ->whereHas('status', function ($query) {
                $query->where('category', 'job_status')
                    ->where('value', 'published');
            })

            // Search by title, description, or company name.
            ->when(!empty($filters['search']), function ($query) use ($filters) {
                $search = $filters['search'];

                $query->where(function ($query) use ($search) {
                    $query->where('title', 'LIKE', "%{$search}%")
                        ->orWhere('description', 'LIKE', "%{$search}%")
                        ->orWhereHas('company', function ($companyQuery) use ($search) {
                            $companyQuery->where('name', 'LIKE', "%{$search}%");
                        });
                });
            })

            // Filter by category.
            ->when(!empty($filters['category_id']), function ($query) use ($filters) {
                $query->where('category_id', $filters['category_id']);
            })

            // Filter by location.
            ->when(!empty($filters['location']), function ($query) use ($filters) {
                $query->where('location', 'LIKE', "%{$filters['location']}%");
            })

            // Filter by employment types.
            ->when(!empty($filters['employment_type_ids']), function ($query) use ($filters) {
                $query->whereIn('employment_type_id', $filters['employment_type_ids']);
            })

            // Filter by job types.
            ->when(!empty($filters['job_type_ids']), function ($query) use ($filters) {
                $query->whereIn('job_type_id', $filters['job_type_ids']);
            })

            // Filter by experience levels.
            ->when(!empty($filters['experience_level_ids']), function ($query) use ($filters) {
                $query->whereIn('experience_level_id', $filters['experience_level_ids']);
            })

            // Filter by workplace types.
            ->when(!empty($filters['work_type_ids']), function ($query) use ($filters) {
                $query->whereIn('work_type_id', $filters['work_type_ids']);
            })

            // Filter by date posted.
            ->when(!empty($filters['date_posted']), function ($query) use ($filters) {
                $days = (int) $filters['date_posted'];

                $query->where('created_at', '>=', now()->subDays($days));
            })

            // Show newest jobs first.
            ->latest()

            // Paginate results and preserve query parameters.
            ->paginate(10)
            ->withQueryString();
    }

    /**
     * Retrieve one published job by its ID.
     */
    public function getPublishedJobById(int $id): ?Job
    {
        return $this->model->newQuery()
            ->with([
                'company.logo',
                'category',
                'jobType',
                'employmentType',
                'workType',
                'experienceLevel',
                'paymentType',
                'paymentPeriod',
                'jobRequirements',
            ])
            ->whereHas('status', function ($query) {
                $query->where('category', 'job_status')
                    ->where('value', 'published');
            })
            ->where('id', $id)
            ->first();
    }


    /**
     * Retrieve jobs belonging to a company.
     * Owners see all company jobs.
     * Recruiters see only their assigned jobs.
     */
    private function getCompanyJobsQuery(int $companyId, User $user)
    {
        $roles = Role::query()
            ->whereIn('name', ['owner', 'recruiter'])
            ->where('scope', 'company')
            ->where('guard_name', 'web')
            ->pluck('id', 'name');

        $ownerRoleId = $roles->get('owner');
        $recruiterRoleId = $roles->get('recruiter');

        $companyRoleId = $user->companies()
            ->where('companies.id', $companyId)
            ->value('company_users.role_id');

        $isOwner = $ownerRoleId
            && (int) $companyRoleId === (int) $ownerRoleId;

        $isRecruiter = $recruiterRoleId
            && (int) $companyRoleId === (int) $recruiterRoleId;

        abort_unless(
            $isOwner || $isRecruiter,
            403,
            'You are not authorized to view these job posts.'
        );

        return $this->model->newQuery()
            ->where('company_id', $companyId)
            ->when($isRecruiter, function ($query) use ($user) {
                $query->where('assigned_recruiter_id', $user->id);
            });
    }

    public function getCompanyJobs(
        int $companyId,
        User $user
    ): LengthAwarePaginator {
        return $this->getCompanyJobsQuery($companyId, $user)
            ->with([
                'company.logo',
                'category',
                'jobType',
                'employmentType',
                'workType',
                'experienceLevel',
                'paymentType',
                'paymentPeriod',
                'status',
                'recruiter',
            ])
            ->withCount('applications')
            ->latest()
            ->paginate(10)
            ->withQueryString();
    }

    public function getCompanyJob(
        int $jobId,
        int $companyId,
        User $user
    ): ?Job {
        return $this->getCompanyJobsQuery($companyId, $user)
            ->with([
                'category',
                'jobType',
                'employmentType',
                'workType',
                'experienceLevel',
                'paymentType',
                'paymentPeriod',
                'status',
            ])
            ->find($jobId);
    }

    public function countCompanyJobs(int $companyId, User $user): int
    {
        $query = $this->getCompanyJobsQuery($companyId, $user);

        return $query->count();
    }

    public function countActiveCompanyJobs(int $companyId, User $user): int
    {
        return $this->getCompanyJobsQuery($companyId, $user)
            ->whereHas('status', function ($query) {
                $query->where('category', 'job_status')
                    ->where('value', 'published');
            })
            ->count();
    }

    /**
     * Delete a job only if it belongs to the specified company.
     */
    public function deleteCompanyJob(int $jobId, int $companyId): bool
    {
        $deleted = $this->model->newQuery()
            ->where('id', $jobId)
            ->where('company_id', $companyId)
            ->delete();

        return $deleted > 0;
    }

    /**
     * Retrieve published jobs and internships belonging to a company.
     */
    public function getPublishedCompanyJobs(int $companyId): LengthAwarePaginator
    {
        return $this->model->newQuery()
            ->with([
                'company',
                'category',
                'jobType',
                'employmentType',
                'workType',
                'experienceLevel',
                'paymentType',
                'paymentPeriod',
            ])

            // Only retrieve postings belonging to this company.
            ->where('company_id', $companyId)

            // Only show published jobs and internships.
            ->whereHas('status', function ($query) {
                $query->where('category', 'job_status')
                    ->where('value', 'published');
            })

            // Show newest postings first.
            ->latest()

            // Display 10 postings per page.
            ->paginate(10)
            ->withQueryString();
    }

    public function updateCompanyJob(
        int $jobId,
        int $companyId,
        array $data
    ): ?Job {
        // Find the job belonging to the specified company.
        $job = $this->model
            ->where('company_id', $companyId)
            ->find($jobId);

        // Return null if the job does not exist.
        if (!$job) {
            return null;
        }

        // Update the job information.
        $job->update($data);

        return $job->fresh();
    }
}
