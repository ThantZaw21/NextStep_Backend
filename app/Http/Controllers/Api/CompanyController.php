<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CompanyRegistrationRequest;
use App\Services\CompanyService;
use App\Http\Resources\CompanyResource;
use App\Models\Company;
use App\Http\Requests\CompanyUpdateRequest;
use App\Http\Requests\CompanyLogoUploadRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;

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

    public function recruiterPhoto(int $companyId, int $recruiterId)
    {
        $recruiter = $this->companyService->getCompanyRecruiterForPhoto(
            $companyId,
            $recruiterId,
            request()->user()
        );

        $media = $recruiter->profileImage();

        if (!$media || !Storage::disk('private')->exists($media->url)) {
            abort(404, 'Recruiter profile photo not found.');
        }
        return response()->stream(function () use ($media) {
            echo Storage::disk('private')->get($media->url);
        }, 200, [
            'Content-Type' => mime_content_type(
                Storage::disk('private')->path($media->url)
            ),
            'Cache-Control' => 'private, no-store, no-cache, must-revalidate',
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

    public function uploadLogo(
        CompanyLogoUploadRequest $request,
        int $companyId
    ): JsonResponse {
        $logo = $this->companyService->uploadCompanyLogo(
            $companyId,
            $request->user(),
            $request->file('logo')
        );

        return response()->json([
            'success' => true,
            'message' => 'Company logo uploaded successfully.',
            'data' => [
                'logo_url' => asset('storage/' . $logo->file_path),
            ],
        ]);
    }

    public function removeRecruiter(
        int $companyId,
        int $recruiterId
    ): JsonResponse {
        $this->companyService->removeCompanyRecruiter(
            $companyId,
            $recruiterId,
            request()->user()
        );

        return response()->json([
            'success' => true,
            'message' => 'Recruiter removed successfully.',
        ]);
    }

    public function overview(): JsonResponse
    {
        $overview = $this->companyService->getCompanyOverview(
            request()->user()
        );

        return response()->json([
            'success' => true,
            'message' => 'Company overview retrieved successfully.',
            'data' => $overview,
        ]);
    }

}
