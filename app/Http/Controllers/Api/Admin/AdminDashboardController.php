<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Services\AdminDashboardService;
use Illuminate\Http\JsonResponse;

class AdminDashboardController extends Controller
{
    public function __construct(
        AdminDashboardService $service
    ) {
        $this->service = $service;
    }

    public function index(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => 'Admin dashboard data retrieved successfully.',
            'data' => $this->service->getDashboardData(),
        ]);
    }
}