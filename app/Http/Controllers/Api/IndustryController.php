<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\IndustryService;
use Illuminate\Http\JsonResponse;

class IndustryController extends Controller
{
    protected IndustryService $industryService;

    public function __construct(IndustryService $industryService)
    {
        $this->industryService = $industryService;

        parent::__construct($this->industryService);
    }

    /**
     * Get all industries with their job categories.
     */
    public function index(): JsonResponse
    {
        $industries = $this->industryService->getAllIndustries();

        return response()->json([
            'industries' => $industries,
        ]);
    }
}
