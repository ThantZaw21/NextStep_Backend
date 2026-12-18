<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreJobRequest;
use App\Services\JobService;
use Illuminate\Http\JsonResponse;
use App\Http\Resources\JobResource;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Request;
use App\Http\Requests\UpdateJobRequest;

class JobController extends Controller
{
    protected JobService $jobService;

    public function __construct(JobService $jobService)
    {
        $this->jobService = $jobService;

        parent::__construct($this->jobService);
    }

    public function create(StoreJobRequest $request): JsonResponse
    {
        $isScheduled = $request->validated('action') === 'scheduled';
        $job = $this->jobService->createJob(
            $request->validated(),
            $request->user()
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
            // Search
            'search' => ['nullable', 'string', 'max:255'],

            // Category and location
            'category_id' => ['nullable', 'integer'],
            'location' => ['nullable', 'string', 'max:255'],

            // Employment Type
            'employment_type_ids' => ['nullable', 'array'],
            'employment_type_ids.*' => ['integer'],

            // Job Type
            'job_type_ids' => ['nullable', 'array'],
            'job_type_ids.*' => ['integer'],

            // Experience Level
            'experience_level_ids' => ['nullable', 'array'],
            'experience_level_ids.*' => ['integer'],

            // Workplace
            'work_type_ids' => ['nullable', 'array'],
            'work_type_ids.*' => ['integer'],

            // Date Posted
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
        // Retrieve published jobs and internships for the selected company.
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
        // Get jobs and internships belonging to the authenticated user's company.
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
        // Delete the posting through the service.
        $deleted = $this->jobService->deleteCompanyJob(
            $id,
            $request->user()
        );

        // Return 404 if the job doesn't exist or doesn't belong to the user's company.
        if (!$deleted) {
            return $this->apiResponse(
                null,
                404,
                'Job posting not found.'
            );
        }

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

        return response()->json([
            'success' => true,
            'message' => $job->scheduled_at
                ? 'Job schedule updated successfully.'
                : 'Job updated successfully.',
            'data' => $job,
        ]);
    }
}