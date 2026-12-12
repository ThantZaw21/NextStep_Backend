<?php

namespace App\Services;

use App\Models\CommonValue;
use App\Models\Job;
use App\Models\JobApplication;
use App\Models\User;
use App\Repositories\ApplicationRepository;
use App\Repositories\InterviewRepository;
use App\Services\NotificationService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use App\Mail\ApplicantShortlistedMail;
use Illuminate\Support\Facades\Mail;
use App\Mail\ApplicantRejectedMail;

class ApplicationService
{
    protected ApplicationRepository $applicationRepository;
    protected NotificationService $notificationService;

    protected InterviewRepository $interviewRepository;

    public function __construct(
        ApplicationRepository $applicationRepository,
        NotificationService $notificationService,
        InterviewRepository $interviewRepository
    ) {
        $this->applicationRepository = $applicationRepository;
        $this->notificationService = $notificationService;
        $this->interviewRepository = $interviewRepository;
    }

    // Submit an application for an internal job.
    public function applyForJob(
        User $user,
        Job $job,
        array $data
    ): JobApplication {

        // 1. Retrieve the active Published job status.
        $publishedStatus = CommonValue::where('category', 'job_status')
            ->where('value', 'published')
            ->where('is_active', true)
            ->first();

        if (!$publishedStatus) {
            throw new \LogicException(
                'Published job status is missing from common_values.'
            );
        }

        // 2. Retrieve the active Submitted application status.
        $submittedStatus = CommonValue::where('category', 'application_status')
            ->where('value', 'submitted')
            ->where('is_active', true)
            ->first();

        if (!$submittedStatus) {
            throw new \LogicException(
                'Submitted application status is missing from common_values.'
            );
        }

        // 3. Only published jobs can receive applications.
        if ($job->status_id !== $publishedStatus->id) {
            throw ValidationException::withMessages([
                'job' => ['This job is not currently accepting applications.'],
            ]);
        }

        // 4. Prevent applications after the deadline.
        if (
            $job->application_deadline &&
            $job->application_deadline->endOfDay()->isPast()
        ) {
            throw ValidationException::withMessages([
                'job' => ['The application deadline for this job has passed.'],
            ]);
        }

        // 5. Prevent duplicate applications.
        if ($this->applicationRepository->hasApplied($user, $job)) {
            throw ValidationException::withMessages([
                'job' => ['You have already applied for this job.'],
            ]);
        }

        // 6. Require the applicant to select a resume.
        $resumeId = $data['resume_id'] ?? null;

        if (!$resumeId) {
            throw ValidationException::withMessages([
                'resume_id' => [
                    'Please select a resume before applying.',
                ],
            ]);
        }

        // 7. Ensure the selected resume belongs to this user.
        $resumeExists = $user->resumes()
            ->where('id', $resumeId)
            ->exists();

        if (!$resumeExists) {
            throw ValidationException::withMessages([
                'resume_id' => [
                    'The selected resume does not belong to your account.',
                ],
            ]);
        }

        // 8. Create the application inside a database transaction.
        return DB::transaction(function () use ($user, $job, $data, $resumeId, $submittedStatus) {
            return $this->applicationRepository->createApplication([
                'application_reference' => 'APP-' . strtoupper(Str::random(12)),
                'job_id' => $job->id,
                'user_id' => $user->id,
                'resume_id' => $resumeId,
                'cover_letter' => $data['cover_letter'] ?? null,
                'status_id' => $submittedStatus->id,
                'applied_at' => now(),
            ]);
        });
    }

    // Retrieve all applications submitted by the user.
    public function getUserApplications(User $user)
    {
        return $this->applicationRepository->getUserApplications($user);
    }

    // Retrieve applications submitted to the user's company jobs.
    public function getCompanyApplications(User $user)
    {
        $company = $user->companies()->firstOrFail();

        return $this->applicationRepository->getCompanyApplications(
            $company->id,
            $user
        );
    }


    public function getCompanyShortlistedApplications(User $user)
    {
        // Get the company associated with the authenticated user.
        $company = $user->companies()->firstOrFail();

        // Retrieve shortlisted applications for this company.
        return $this->applicationRepository
            ->getCompanyShortlistedApplications($company->id, $user);
    }


    // Retrieve one applicant's details for the user's company.
    public function getCompanyApplication(
        User $user,
        int $applicationId
    ): ?JobApplication {

        // Find the user's company.
        $company = $user->companies()->firstOrFail();

        // Retrieve the application with company and recruiter access checks.
        return $this->applicationRepository->findCompanyApplication(
            $company->id,
            $user,
            $applicationId
        );
    }

    // Retrieve one application belonging to the user.
    public function getUserApplication(
        User $user,
        int $applicationId
    ): ?JobApplication {
        return $this->applicationRepository->findUserApplication(
            $user,
            $applicationId
        );
    }

    /** Save the candidate's decision on an offer they received. */
    public function respondToOffer(
        User $user,
        int $applicationId,
        string $response
    ): ?JobApplication {
        $application = $this->getUserApplication($user, $applicationId);

        if (!$application) {
            return null;
        }

        if ($application->status?->value !== 'offered') {
            throw ValidationException::withMessages([
                'response' => ['This application is not waiting for an offer response.'],
            ]);
        }

        $newValue = $response === 'accepted' ? 'hired' : 'rejected';
        $newStatus = CommonValue::where('category', 'application_status')
            ->where('value', $newValue)
            ->where('is_active', true)
            ->first();

        if (!$newStatus) {
            throw new \LogicException("The {$newValue} application status is missing from common_values.");
        }

        return DB::transaction(function () use ($application, $newStatus, $user, $response, $newValue) {
            $updatedApplication = $this->applicationRepository->updateStatusWithHistory(
                $application,
                $newStatus->id,
                $user,
                $response === 'accepted'
                ? 'Candidate accepted the offer.'
                : 'Candidate declined the offer.'
            );

            // Cancel any remaining scheduled interviews.
            $cancelledStatus = CommonValue::where('category', 'interview_status')
                ->where('value', 'cancelled')
                ->where('is_active', true)
                ->first();

            if (!$cancelledStatus) {
                throw new \LogicException(
                    'Cancelled interview status is missing from common_values.'
                );
            }

            $this->interviewRepository->cancelScheduledByApplication(
                $application,
                $cancelledStatus->id
            );

            return $updatedApplication;
        });
    }


    // Shortlist an applicant for further recruitment consideration.
    public function shortlistApplication(
        User $user,
        int $applicationId
    ): ?JobApplication {

        // 1. Verify the recruiter can access this application.
        $application = $this->getCompanyApplication(
            $user,
            $applicationId
        );

        if (!$application) {
            return null;
        }

        // 2. Only submitted or under-review applications can be shortlisted.
        if (
            !in_array($application->status?->value, [
                'submitted',
                'under_review',
            ])
        ) {
            throw ValidationException::withMessages([
                'status' => [
                    'This application cannot be shortlisted in its current status.',
                ],
            ]);
        }

        // 3. Retrieve the active Shortlisted status.
        $shortlistedStatus = CommonValue::where('category', 'application_status')
            ->where('value', 'shortlisted')
            ->where('is_active', true)
            ->first();

        if (!$shortlistedStatus) {
            throw new \LogicException(
                'Shortlisted application status is missing from common_values.'
            );
        }

        // 4. Update status and record history in one transaction.
        $updatedApplication = DB::transaction(function () use ($application, $shortlistedStatus, $user) {
            return $this->applicationRepository->updateStatusWithHistory(
                $application,
                $shortlistedStatus->id,
                $user,
                'Applicant shortlisted by recruiter.'
            );
        });

        // 5. Queue the email after the transaction commits.
        Mail::to($updatedApplication->user->email)
            ->queue(new ApplicantShortlistedMail($updatedApplication));

        $this->notificationService->notifyApplicationShortlisted(
            $updatedApplication
        );

        return $updatedApplication;
    }


    /**
     * Reject an applicant's job application.
     */
    public function rejectApplication(
        User $user,
        int $applicationId
    ): ?JobApplication {

        // 1. Verify that the recruiter can access this application.
        $application = $this->getCompanyApplication(
            $user,
            $applicationId
        );

        if (!$application) {
            return null;
        }

        // 2. Only active recruitment stages can be rejected.
        if (
            !in_array($application->status?->value, [
                'submitted',
                'under_review',
                'shortlisted',
                'interview',
            ])
        ) {
            throw ValidationException::withMessages([
                'status' => [
                    'This application cannot be rejected in its current status.',
                ],
            ]);
        }

        // 3. Retrieve the active Rejected status.
        $rejectedStatus = CommonValue::where('category', 'application_status')
            ->where('value', 'rejected')
            ->where('is_active', true)
            ->first();

        if (!$rejectedStatus) {
            throw new \LogicException(
                'Rejected application status is missing from common_values.'
            );
        }

        // 4. Update status and record history in one transaction.
        $updatedApplication = DB::transaction(function () use ($application, $rejectedStatus, $user) {
            $updatedApplication = $this->applicationRepository->updateStatusWithHistory(
                $application,
                $rejectedStatus->id,
                $user,
                'Applicant rejected by recruiter.'
            );

            // Cancel any remaining scheduled interviews.
            $cancelledStatus = CommonValue::where('category', 'interview_status')
                ->where('value', 'cancelled')
                ->where('is_active', true)
                ->first();

            if (!$cancelledStatus) {
                throw new \LogicException(
                    'Cancelled interview status is missing from common_values.'
                );
            }

            $this->interviewRepository->cancelScheduledByApplication(
                $application,
                $cancelledStatus->id
            );

            return $updatedApplication;
        });

        // 5. Queue the rejection email after the transaction commits.
        Mail::to($updatedApplication->user->email)
            ->queue(new ApplicantRejectedMail($updatedApplication));

        $this->notificationService->notifyApplicationOutcome(
            $updatedApplication,
            'rejected'
        );

        return $updatedApplication;
    }

    /** Update later recruitment stages and record the change in status history. */
    public function updateRecruitmentStatus(
        User $user,
        int $applicationId,
        string $newValue
    ): ?JobApplication {
        $application = $this->getCompanyApplication($user, $applicationId);

        if (!$application) {
            return null;
        }

        // Always check the latest database status, not a previously loaded relation.
        $application->refresh()->load('status');

        $currentValue = $application->status?->value;

        $transitions = [
            'shortlisted' => ['submitted', 'interview'],
            'interview' => ['shortlisted', 'interview'],
            'offered' => ['interview'],
        ];

        if (!in_array($currentValue, $transitions[$newValue] ?? [], true)) {
            throw ValidationException::withMessages([
                'status' => [
                    'This application cannot move to that status from its current status.',
                ],
            ]);
        }

        $newStatus = CommonValue::where('category', 'application_status')
            ->where('value', $newValue)
            ->where('is_active', true)
            ->first();

        if (!$newStatus) {
            throw new \LogicException(
                "The {$newValue} application status is missing from common_values."
            );
        }

        $updatedApplication = DB::transaction(
            fn() => $this->applicationRepository->updateStatusWithHistory(
                $application,
                $newStatus->id,
                $user,
                "Application status changed to {$newValue}."
            )
        );

        if ($newValue === 'offered') {
            $this->notificationService->notifyOfferReceived($updatedApplication);
        }

        return $updatedApplication;
    }


}
