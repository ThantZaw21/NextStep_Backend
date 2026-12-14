<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Services\AdminCompanyService;
use Illuminate\Http\JsonResponse;

class AdminCompanyController extends Controller
{
    public function __construct(AdminCompanyService $service)
    {
        $this->service = $service;
    }

    public function index(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => 'Companies retrieved successfully.',
            'data' => $this->service->getCompaniesData(),
        ]);
    }
}