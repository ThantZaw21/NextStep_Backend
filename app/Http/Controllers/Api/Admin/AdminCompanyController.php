<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Services\AdminCompanyService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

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

    public function updateStatus(Request $request, int $companyId): JsonResponse
    {
        $validated = $request->validate([
            'is_active' => ['required', 'boolean'],
        ]);

        $company = $this->service->updateCompanyStatus(
            $companyId,
            (bool) $validated['is_active']
        );

        return response()->json([
            'success' => true,
            'message' => 'Company status updated successfully.',
            'data' => [
                'company' => $company,
            ],
        ]);
    }
}