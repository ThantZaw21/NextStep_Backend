<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\SavedJobService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SavedJobController extends Controller
{
    protected SavedJobService $savedJobService;

    public function __construct(SavedJobService $savedJobService)
    {
        $this->savedJobService = $savedJobService;
    }

    /**
     * Get all saved jobs belonging to the authenticated user.
     */
    public function listSavedJobs(Request $request): JsonResponse
    {
        $savedJobs = $this->savedJobService->getSavedJobs(
            $request->user()->id
        );

        $savedJobs->each(function ($savedJob) {
            $company = $savedJob->job?->company;

            if ($company) {
                $company->setAttribute(
                    'logo_url',
                    $company->logo?->file_path
                        ? asset('storage/' . $company->logo->file_path)
                        : null,
                );
            }
        });

        return response()->json([
            'success' => true,
            'message' => 'Saved jobs retrieved successfully.',
            'data' => $savedJobs,
        ]);
    }

    /**
     * Save a job.
     */
    public function save(Request $request, int $jobId): JsonResponse
    {
        $savedJob = $this->savedJobService->saveJob(
            $request->user()->id,
            $jobId
        );

        return response()->json([
            'success' => true,
            'message' => 'Job saved successfully.',
            'data' => $savedJob,
        ], 201);
    }

    /**
     * Remove a saved job.
     */
    public function remove(Request $request, int $jobId): JsonResponse
    {
        $removed = $this->savedJobService->removeSavedJob(
            $request->user()->id,
            $jobId
        );

        if (!$removed) {
            return response()->json([
                'success' => false,
                'message' => 'Saved job not found.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Job removed from saved jobs.',
        ]);
    }

    /**
     * Check whether a specific job is saved.
     */
    public function check(Request $request, int $jobId): JsonResponse
    {
        $isSaved = $this->savedJobService->isSaved(
            $request->user()->id,
            $jobId
        );

        return response()->json([
            'success' => true,
            'is_saved' => $isSaved,
        ]);
    }
}
