<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ApplyJobRequest;
use App\Models\Job;
use App\Services\ApplicationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use App\Http\Resources\JobApplicationResource;
use Illuminate\Support\Facades\Storage;

class ApplicationController extends Controller
{
    public function __construct(ApplicationService $applicationService)
    {
        parent::__construct($applicationService);
    }

    // Submit an application for a job.
    public function apply(
        ApplyJobRequest $request,
        Job $job
    ): JsonResponse {
        $application = $this->service->applyForJob(
            $request->user(),
            $job,
            $request->validated()
        );

        return $this->apiResponse(
            new JobApplicationResource($application->load([
                'job.company',
                'status',
                'resume',
            ])),
            201,
            'Your application has been submitted successfully.'
        );
    }

    // Retrieve the authenticated user's applications.
    public function myApplications()
    {
        $applications = $this->service->getUserApplications(
            request()->user()
        );

        return $this->apiResponse(
            JobApplicationResource::collection($applications)
        );
    }

    // Let the applicant accept or decline an offer on their own application.
    public function respondToOffer(Request $request, int $applicationId): JsonResponse
    {
        $validated = $request->validate([
            'response' => ['required', 'string', 'in:accepted,rejected'],
        ]);

        $application = $this->service->respondToOffer(
            $request->user(),
            $applicationId,
            $validated['response']
        );

        if (!$application) {
            return $this->apiErrorResponse('Application not found.', 404);
        }

        return $this->apiResponse(
            new JobApplicationResource($application),
            200,
            'Your offer response was saved.'
        );
    }

    // Retrieve applicants for the authenticated user's company.
    public function companyApplicants(Request $request)
    {
        $applications = $this->service->getCompanyApplications(
            $request->user()
        );

        return $this->apiResponse(
            JobApplicationResource::collection($applications),
            200,
            'Company applicants retrieved successfully.'
        );
    }


    public function shortlistedApplicants(Request $request): JsonResponse
    {
        $applications = $this->service->getCompanyShortlistedApplications(
            $request->user()
        );

        return $this->apiResponse(
            JobApplicationResource::collection($applications),
            200,
            'Shortlisted applicants retrieved successfully.'
        );
    }


    // Retrieve one applicant's full details for the authenticated user's company.
    public function companyApplicantDetails(
        int $applicationId,
        Request $request
    ) {
        $application = $this->service->getCompanyApplication(
            $request->user(),
            $applicationId
        );

        if (!$application) {
            return $this->apiErrorResponse(
                'Applicant not found or you are not authorized to view this application.',
                404
            );
        }

        return $this->apiResponse(
            new JobApplicationResource($application),
            200,
            'Applicant details retrieved successfully.'
        );


    }

    // Stream an applicant's private profile photo after checking company access.
    public function companyApplicantPhoto(Request $request, int $applicationId)
    {
        $application = $this->service->getCompanyApplication(
            $request->user(),
            $applicationId
        );

        if (!$application?->user) {
            abort(404, 'Applicant not found.');
        }

        $media = $application->user->profileImage();
        if (!$media || !Storage::disk('private')->exists($media->url)) {
            abort(404, 'Applicant profile photo not found.');
        }

        return Storage::disk('private')->response(
            $media->url,
            $media->original_filename,
            ['Cache-Control' => 'private, no-store, no-cache, must-revalidate']
        );
    }

    // Download the resume submitted with a company application.
    public function downloadApplicantResume(
        Request $request,
        int $applicationId
    ) {
        // Retrieve the application after checking company and recruiter access.
        $application = $this->service->getCompanyApplication(
            $request->user(),
            $applicationId
        );

        // Ensure the application and its selected resume exist.
        if (
            !$application ||
            !$application->resume ||
            !Storage::disk('private')->exists(
                $application->resume->resume_file
            )
        ) {
            abort(404, 'Applicant resume not found.');
        }

        // Download the private resume file.
        return Storage::disk('private')->download(
            $application->resume->resume_file,
            basename($application->resume->resume_file)
        );
    }

    // Retrieve one application belonging to the authenticated user.
    public function applicationDetails(int $applicationId)
    {
        $application = $this->service->getUserApplication(
            request()->user(),
            $applicationId
        );

        if (!$application) {
            return $this->apiErrorResponse(
                'Application not found.',
                404
            );
        }

        return $this->apiResponse(
            new JobApplicationResource($application)
        );
    }

    // Shortlist an applicant for further recruitment consideration.
    public function shortlistApplicant(
        Request $request,
        int $applicationId
    ): JsonResponse {

        $application = $this->service->shortlistApplication(
            $request->user(),
            $applicationId
        );

        if (!$application) {
            return $this->apiErrorResponse(
                'Applicant not found or you are not authorized to shortlist this application.',
                404
            );
        }

        return $this->apiResponse(
            new JobApplicationResource($application),
            200,
            'Applicant shortlisted successfully.'
        );
    }


    // Reject an applicant's job application.
    public function rejectApplicant(
        Request $request,
        int $applicationId
    ): JsonResponse {

        // Ask the service to reject the application.
        $application = $this->service->rejectApplication(
            $request->user(),
            $applicationId
        );

        // The application was not found or the recruiter has no access.
        if (!$application) {
            return $this->apiErrorResponse(
                'Applicant not found or you are not authorized to reject this application.',
                404
            );
        }

        // Return the updated application.
        return $this->apiResponse(
            new JobApplicationResource($application),
            200,
            'Applicant rejected successfully.'
        );
    }

    // Move an application to a later recruitment stage.
    public function updateApplicantStatus(
        Request $request,
        int $applicationId
    ): JsonResponse {
        $validated = $request->validate([
            'status' => ['required', 'string', 'in:submitted,interview,offered'],
        ]);

        $application = $this->service->updateRecruitmentStatus(
            $request->user(),
            $applicationId,
            $validated['status']
        );

        if (!$application) {
            return $this->apiErrorResponse(
                'Applicant not found or you are not authorized to update this application.',
                404
            );
        }

        return $this->apiResponse(
            new JobApplicationResource($application),
            200,
            'Applicant status updated successfully.'
        );
    }

}
