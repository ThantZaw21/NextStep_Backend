<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreJobRequest;
use App\Http\Requests\UpdateJobRequest;
use App\Http\Resources\JobResource;
use App\Services\JobService;
use App\Services\ActivityLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class JobController extends Controller
{
    protected JobService $jobService;

    protected ActivityLogService $activityLogService;

    public function __construct(
        JobService $jobService,
        ActivityLogService $activityLogService
    ) {
        $this->jobService = $jobService;
        $this->activityLogService = $activityLogService;

        parent::__construct($this->jobService);
    }

    /**
     * Record a job-related activity.
     */
    private function logJobActivity(
        $job,
        int $userId,
        string $action,
        string $description
    ): void {
        $this->activityLogService->log([
            'company_id' => $job->company_id,
            'user_id' => $userId,
            'action' => $action,
            'module' => 'jobs',
            'description' => $description,
            'subject_type' => $job::class,
            'subject_id' => $job->id,
            'properties' => [
                'job_title' => $job->title,
            ],
        ]);
    }

    public function create(StoreJobRequest $request): JsonResponse
    {
        $isScheduled = $request->validated('action') === 'scheduled';

        $job = $this->jobService->createJob(
            $request->validated(),
            $request->user()
        );

        $this->logJobActivity(
            $job,
            $request->user()->id,
            'created',
            $isScheduled
            ? "Scheduled a job posting: {$job->title}"
            : "Created a job posting: {$job->title}"
        );

        return response()->json([
            'success' => true,
            'message' => $isScheduled
                ? 'Job scheduled successfully.'
                : 'Job created successfully.',
            'data' => $job,
        ], 201);
    }

    public function getPublishedJobs(Request $request): AnonymousResourceCollection
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'category_id' => ['nullable', 'integer'],
            'location' => ['nullable', 'string', 'max:255'],
            'employment_type_ids' => ['nullable', 'array'],
            'employment_type_ids.*' => ['integer'],
            'job_type_ids' => ['nullable', 'array'],
            'job_type_ids.*' => ['integer'],
            'experience_level_ids' => ['nullable', 'array'],
            'experience_level_ids.*' => ['integer'],
            'work_type_ids' => ['nullable', 'array'],
            'work_type_ids.*' => ['integer'],
            'date_posted' => ['nullable', 'integer', 'in:1,7,30'],
        ]);

        $jobs = $this->jobService->getPublishedJobs($filters);

        return JobResource::collection($jobs)->additional([
            'success' => true,
            'message' => 'Published jobs retrieved successfully.',
        ]);
    }

    public function getPublishedCompanyJobs(int $companyId): AnonymousResourceCollection
    {
        $jobs = $this->jobService->getPublishedCompanyJobs($companyId);

        return JobResource::collection($jobs)->additional([
            'success' => true,
            'message' => 'Company job postings retrieved successfully.',
        ]);
    }

    public function getPublishedJobById(int $id): JobResource
    {
        $job = $this->jobService->getPublishedJobById($id);

        abort_if(!$job, 404, 'Job not found.');

        return (new JobResource($job))->additional([
            'success' => true,
            'message' => 'Job details retrieved successfully.',
        ]);
    }

    public function getCompanyJobs(Request $request): JsonResponse
    {
        $jobs = $this->jobService->getCompanyJobs($request->user());

        $jobs->getCollection()->each(function ($job) {
            $company = $job->company;

            if ($company) {
                $company->setAttribute(
                    'logo_url',
                    $company->logo?->file_path
                    ? asset('storage/' . $company->logo->file_path)
                    : null,
                );
            }
        });

        return $this->apiResponse(
            $jobs,
            200,
            'Company jobs retrieved successfully.'
        );
    }

    public function getCompanyJob(int $id, Request $request): JsonResponse
    {
        $job = $this->jobService->getCompanyJob($id, $request->user());

        abort_if(!$job, 404, 'Job posting not found.');

        return $this->apiResponse($job);
    }

    public function deleteCompanyJob(int $id, Request $request): JsonResponse
    {
        // Retrieve the job before deletion for activity logging.
        $job = $this->jobService->getCompanyJob(
            $id,
            $request->user()
        );

        if (!$job) {
            return $this->apiResponse(
                null,
                404,
                'Job posting not found.'
            );
        }

        $deleted = $this->jobService->deleteCompanyJob(
            $id,
            $request->user()
        );

        if (!$deleted) {
            return $this->apiResponse(
                null,
                404,
                'Job posting not found.'
            );
        }

        $this->logJobActivity(
            $job,
            $request->user()->id,
            'deleted',
            "Deleted job posting: {$job->title}"
        );

        return $this->apiResponse(
            null,
            200,
            'Job posting deleted successfully.'
        );
    }

    public function updateCompanyJob(
        UpdateJobRequest $request,
        int $id
    ): JsonResponse {
        $job = $this->jobService->updateCompanyJob(
            $id,
            $request->validated(),
            $request->user()
        );

        $this->logJobActivity(
            $job,
            $request->user()->id,
            'updated',
            "Updated job posting: {$job->title}"
        );

        return response()->json([
            'success' => true,
            'message' => $job->scheduled_at
                ? 'Job schedule updated successfully.'
                : 'Job updated successfully.',
            'data' => $job,
        ]);
    }
}
