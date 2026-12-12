<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\JobCategoryService;
use Illuminate\Http\JsonResponse;

class JobCategoryController extends Controller
{
    protected JobCategoryService $jobCategoryService;

    public function __construct(JobCategoryService $jobCategoryService)
    {
        $this->jobCategoryService = $jobCategoryService;

        // Keep the parent constructor for shared controller functionality.
        parent::__construct($this->jobCategoryService);
    }

    /**
     * Get all available job categories.
     */
    public function index(): JsonResponse
    {
        // Retrieve categories through the Service layer.
        $categories = $this->jobCategoryService->getAllCategories();

        // Return categories using the standard API response format.
        return response()->json([
            'data' => $categories,
        ]);
    }
}
