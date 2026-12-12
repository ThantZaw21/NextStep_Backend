<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CompanyRegistrationRequest;
use App\Services\CompanyService;
use App\Http\Resources\CompanyResource;
use App\Models\Company;
use App\Http\Requests\CompanyUpdateRequest;

class CompanyController extends Controller
{
    protected CompanyService $companyService;

    public function __construct(CompanyService $companyService)
    {
        $this->companyService = $companyService;

        parent::__construct($this->companyService);
    }

    public function register(CompanyRegistrationRequest $request)
    {
        $company = $this->companyService->registerCompany(
            $request->validated(),
            $request->user()
        );

        return response()->json([
            'success' => true,
            'message' => 'Company registered successfully.',
            'data' => [
                'company' => new CompanyResource($company),
            ],
        ], 201);
    }


    public function index()
    {
        $companies = $this->companyService->getUserCompanies(
            request()->user()
        );

        return response()->json([
            'success' => true,
            'message' => 'Companies retrieved successfully.',
            'data' => [
                'companies' => CompanyResource::collection($companies),
            ],
        ]);
    }

    public function publicIndex()
    {
        $companies = Company::query()
            ->with([
                'address.country',
                'address.state',
                'address.district',
                'address.township',
            ])
            ->latest()
            ->get();

        return response()->json([
            'success' => true,
            'message' => 'Companies retrieved successfully.',
            'data' => [
                'companies' => CompanyResource::collection($companies)->resolve(),
            ],
        ]);
    }

    public function publicShow(int $companyId)
    {
        $company = Company::query()
            ->with([
                'address.country',
                'address.state',
                'address.district',
                'address.township',
            ])
            ->findOrFail($companyId);

        return response()->json([
            'success' => true,
            'message' => 'Company retrieved successfully.',
            'data' => [
                'company' => (new CompanyResource($company))->resolve(),
            ],
        ]);
    }

    public function recruiters(int $companyId)
    {
        $recruiters = $this->companyService->getCompanyRecruiters(
            $companyId,
            request()->user()
        );

        return response()->json([
            'success' => true,
            'data' => $recruiters,
        ]);
    }

    public function updateCompanyProfile(CompanyUpdateRequest $request, int $companyId)
    {
        $company = $this->companyService->updateCompany(
            $companyId,
            $request->user(),
            $request->validated()
        );

        return response()->json([
            'success' => true,
            'message' => 'Company profile updated successfully.',
            'data' => [
                'company' => (new CompanyResource($company))->resolve(),
            ],
        ]);
    }

}
