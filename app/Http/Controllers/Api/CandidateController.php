<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Mail\CandidateContactMail;
use App\Models\Resume;
use App\Models\User;
use App\Services\CandidateService;
use App\Services\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

class CandidateController extends Controller
{
    protected CandidateService $candidateService;

    protected NotificationService $notificationService;

    public function __construct(
        CandidateService $candidateService,
        NotificationService $notificationService
    ) {
        $this->candidateService = $candidateService;
        $this->notificationService = $notificationService;
    }

    public function index(): JsonResponse
    {
        $candidates = $this->candidateService->getCandidates();

        $candidates->getCollection()->transform(function (User $candidate) {
            $candidate->setRelation(
                'resumes',
                $candidate->resumes->map(fn(Resume $resume) => [
                    'id' => $resume->id,
                    'file_name' => basename($resume->resume_file),
                ])
            );

            return $candidate;
        });

        return response()->json([
            'success' => true,
            'message' => 'Candidates retrieved successfully.',
            'data' => $candidates,
        ]);
    }

    public function photo(int $candidateId)
    {
        $candidate = User::query()
            ->role('job_seeker')
            ->where('is_active', true)
            ->whereNotNull('email_verified_at')
            ->findOrFail($candidateId);

        $media = $candidate->profileImage();

        if (!$media || !Storage::disk('private')->exists($media->url)) {
            abort(404, 'Candidate profile photo not found.');
        }

        return Storage::disk('private')->response(
            $media->url,
            $media->original_filename,
            ['Cache-Control' => 'private, no-store, no-cache, must-revalidate']
        );
    }

    public function downloadResume(Request $request, int $candidateId, int $resumeId)
    {
        if (!$request->user()->companies()->exists()) {
            abort(403, 'Only company members can download candidate resumes.');
        }

        $candidate = User::query()
            ->role('job_seeker')
            ->where('is_active', true)
            ->whereNotNull('email_verified_at')
            ->findOrFail($candidateId);

        $resume = Resume::query()
            ->where('user_id', $candidate->id)
            ->findOrFail($resumeId);

        if (!Storage::disk('private')->exists($resume->resume_file)) {
            abort(404, 'Candidate resume not found.');
        }

        return Storage::disk('private')->download(
            $resume->resume_file,
            basename($resume->resume_file)
        );
    }

    public function contact(Request $request, int $candidateId): JsonResponse
    {
        $request->validate([
            'company_id' => ['required', 'integer', 'exists:companies,id'],
        ]);

        // Verify that the authenticated recruiter belongs to this company.
        $company = $request->user()
            ->companies()
            ->where('companies.id', $request->company_id)
            ->first();

        if (!$company) {
            return response()->json([
                'success' => false,
                'message' => 'You are not authorized to contact candidates on behalf of this company.',
            ], 403);
        }

        // Retrieve an eligible candidate.
        $candidate = $this->candidateService
            ->findContactableCandidate($candidateId);

        // Queue the recruitment email.
        Mail::to($candidate->email)->queue(
            new CandidateContactMail(
                candidateName: $candidate->name,
                recruiterName: $request->user()->name,
                companyName: $company->name,
                companyEmail: $company->email ?: $request->user()->email,
            )
        );

        // Create an in-app notification for the candidate.
        $this->notificationService->notifyCandidateContact(
            $candidate,
            $company->name
        );

        return response()->json([
            'success' => true,
            'message' => 'Recruitment email has been queued and candidate notification has been created successfully.',
        ]);
    }
}
