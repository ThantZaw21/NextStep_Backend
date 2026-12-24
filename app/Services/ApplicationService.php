<?php

namespace App\Services;

use App\Models\CommonValue;
use App\Models\Job;
use App\Models\JobApplication;
use App\Models\User;
use App\Repositories\ApplicationRepository;
use App\Repositories\InterviewRepository;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use App\Mail\ApplicantShortlistedMail;
use App\Mail\ApplicantRejectedMail;
use Illuminate\Support\Facades\Mail;

class ApplicationService
{
    protected ApplicationRepository $applicationRepository;
    protected NotificationService $notificationService;
    protected InterviewRepository $interviewRepository;
    protected ActivityLogService $activityLogService;

    public function __construct(
        ApplicationRepository $applicationRepository,
        NotificationService $notificationService,
        InterviewRepository $interviewRepository,
        ActivityLogService $activityLogService
    ) {
        $this->applicationRepository = $applicationRepository;
        $this->notificationService = $notificationService;
        $this->interviewRepository = $interviewRepository;
        $this->activityLogService = $activityLogService;
    }

    /**
     * Record an application-related activity.
     */
    private function logApplicationActivity(
        JobApplication $application,
        User $actor,
        string $action,
        string $description
    ): void {
        $application->loadMissing(['job', 'user']);

        $this->activityLogService->log([
            'company_id' => $application->job->company_id,
            'user_id' => $actor->id,
            'action' => $action,
            'module' => 'applicants',
            'description' => $description,
            'subject_type' => $application::class,
            'subject_id' => $application->id,
            'properties' => [
                'application_reference' => $application->application_reference,
                'applicant_name' => $application->user->name,
                'job_title' => $application->job->title,
            ],
        ]);
    }

    // Submit an application for an internal job.
    public function applyForJob(
        User $user,
        Job $job,
        array $data
    ): JobApplication {

        $publishedStatus = CommonValue::where('category', 'job_status')
            ->where('value', 'published')
            ->where('is_active', true)
            ->first();

        if (!$publishedStatus) {
            throw new \LogicException(
                'Published job status is missing from common_values.'
            );
        }

        $submittedStatus = CommonValue::where('category', 'application_status')
            ->where('value', 'submitted')
            ->where('is_active', true)
            ->first();

        if (!$submittedStatus) {
            throw new \LogicException(
                'Submitted application status is missing from common_values.'
            );
        }

        if ((int) $job->status_id !== (int) $publishedStatus->id) {
            throw ValidationException::withMessages([
                'job' => ['This job is not currently accepting applications.'],
            ]);
        }

        if (
            $job->application_deadline &&
            $job->application_deadline->endOfDay()->isPast()
        ) {
            throw ValidationException::withMessages([
                'job' => ['The application deadline for this job has passed.'],
            ]);
        }

        if ($this->applicationRepository->hasApplied($user, $job)) {
            throw ValidationException::withMessages([
                'job' => ['You have already applied for this job.'],
            ]);
        }

        $resumeId = $data['resume_id'] ?? null;

        if (!$resumeId) {
            throw ValidationException::withMessages([
                'resume_id' => ['Please select a resume before applying.'],
            ]);
        }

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

        return DB::transaction(function () use ($user, $job, $data, $resumeId, $submittedStatus) {
            $application = $this->applicationRepository->createApplication([
                'application_reference' => 'APP-' . strtoupper(Str::random(12)),
                'job_id' => $job->id,
                'user_id' => $user->id,
                'resume_id' => $resumeId,
                'cover_letter' => $data['cover_letter'] ?? null,
                'status_id' => $submittedStatus->id,
                'applied_at' => now(),
            ]);

            $this->logApplicationActivity(
                $application,
                $user,
                'applied',
                "{$user->name} applied for {$job->title}."
            );

            $this->notificationService->notifyCompanyNewApplication($application);

            return $application;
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

    // Retrieve shortlisted applications for the user's company.
    public function getCompanyShortlistedApplications(User $user)
    {
        $company = $user->companies()->firstOrFail();

        return $this->applicationRepository
            ->getCompanyShortlistedApplications($company->id, $user);
    }

    // Count all applications for the user's company.
    public function countCompanyApplications(User $user): int
    {
        $company = $user->companies()->firstOrFail();

        return $this->applicationRepository->countCompanyApplications(
            $company->id,
            $user
        );
    }

    // Count shortlisted applications for the user's company.
    public function countCompanyShortlistedApplications(User $user): int
    {
        $company = $user->companies()->firstOrFail();

        return $this->applicationRepository->countCompanyShortlistedApplications(
            $company->id,
            $user
        );
    }

    // Retrieve one applicant's details for the user's company.
    public function getCompanyApplication(
        User $user,
        int $applicationId
    ): ?JobApplication {

        $company = $user->companies()->firstOrFail();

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

    // Save the candidate's decision on an offer.
    public function respondToOffer(
        User $user,
        int $applicationId,
        string $response
    ): ?JobApplication {

        return DB::transaction(function () use ($user, $applicationId, $response) {
            $application = $user->jobApplications()
                ->whereKey($applicationId)
                ->lockForUpdate()
                ->first();

            if (!$application) {
                return null;
            }

            $application->load(['status', 'offer', 'job', 'user']);

            if ($application->status?->value !== 'offered') {
                throw ValidationException::withMessages([
                    'response' => [
                        'This application is not waiting for an offer response.',
                    ],
                ]);
            }

            if (!$application->offer) {
                throw ValidationException::withMessages([
                    'response' => [
                        'No formal offer was found for this application.',
                    ],
                ]);
            }

            $newValue = $response === 'accepted' ? 'hired' : 'rejected';

            $newStatus = CommonValue::where('category', 'application_status')
                ->where('value', $newValue)
                ->where('is_active', true)
                ->first();

            if (!$newStatus) {
                throw new \LogicException(
                    "The {$newValue} application status is missing from common_values."
                );
            }

            $updatedApplication = $this->applicationRepository
                ->updateStatusWithHistory(
                    $application,
                    $newStatus->id,
                    $user,
                    $response === 'accepted'
                    ? 'Candidate accepted the offer.'
                    : 'Candidate declined the offer.'
                );

            $this->logApplicationActivity(
                $updatedApplication,
                $user,
                $response === 'accepted' ? 'offer_accepted' : 'offer_declined',
                $response === 'accepted'
                ? "{$user->name} accepted the job offer for {$application->job->title}."
                : "{$user->name} declined the job offer for {$application->job->title}."
            );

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

        $application = $this->getCompanyApplication($user, $applicationId);

        if (!$application) {
            return null;
        }

        if (
            !in_array($application->status?->value, [
                'submitted',
                'under_review',
            ], true)
        ) {
            throw ValidationException::withMessages([
                'status' => [
                    'This application cannot be shortlisted in its current status.',
                ],
            ]);
        }

        $shortlistedStatus = CommonValue::where('category', 'application_status')
            ->where('value', 'shortlisted')
            ->where('is_active', true)
            ->first();

        if (!$shortlistedStatus) {
            throw new \LogicException(
                'Shortlisted application status is missing from common_values.'
            );
        }

        $updatedApplication = DB::transaction(function () use ($application, $shortlistedStatus, $user) {
            $updated = $this->applicationRepository->updateStatusWithHistory(
                $application,
                $shortlistedStatus->id,
                $user,
                'Applicant shortlisted by recruiter.'
            );

            $this->logApplicationActivity(
                $updated,
                $user,
                'shortlisted',
                "Shortlisted {$updated->user->name} for {$updated->job->title}."
            );

            return $updated;
        });

        Mail::to($updatedApplication->user->email)
            ->queue(new ApplicantShortlistedMail($updatedApplication));

        $this->notificationService->notifyApplicationShortlisted(
            $updatedApplication
        );

        return $updatedApplication;
    }

    // Reject an applicant's job application.
    public function rejectApplication(
        User $user,
        int $applicationId
    ): ?JobApplication {

        $application = $this->getCompanyApplication($user, $applicationId);

        if (!$application) {
            return null;
        }

        if (
            !in_array($application->status?->value, [
                'submitted',
                'under_review',
                'shortlisted',
                'interview',
            ], true)
        ) {
            throw ValidationException::withMessages([
                'status' => [
                    'This application cannot be rejected in its current status.',
                ],
            ]);
        }

        $rejectedStatus = CommonValue::where('category', 'application_status')
            ->where('value', 'rejected')
            ->where('is_active', true)
            ->first();

        if (!$rejectedStatus) {
            throw new \LogicException(
                'Rejected application status is missing from common_values.'
            );
        }

        $updatedApplication = DB::transaction(function () use ($application, $rejectedStatus, $user) {
            $updated = $this->applicationRepository->updateStatusWithHistory(
                $application,
                $rejectedStatus->id,
                $user,
                'Applicant rejected by recruiter.'
            );

            $this->logApplicationActivity(
                $updated,
                $user,
                'rejected',
                "Rejected {$updated->user->name} for {$updated->job->title}."
            );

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

            return $updated;
        });

        Mail::to($updatedApplication->user->email)
            ->queue(new ApplicantRejectedMail($updatedApplication));

        $this->notificationService->notifyApplicationOutcome(
            $updatedApplication,
            'rejected'
        );

        return $updatedApplication;
    }

    // Update later recruitment stages.
    public function updateRecruitmentStatus(
        User $user,
        int $applicationId,
        string $newValue
    ): ?JobApplication {

        $application = $this->getCompanyApplication($user, $applicationId);

        if (!$application) {
            return null;
        }

        $application->refresh()->load('status');

        $transitions = [
            'submitted' => ['under_review'],
            'under_review' => ['submitted'],
            'shortlisted' => ['submitted', 'interview'],
            'interview' => ['shortlisted'],
        ];

        $currentValue = $application->status?->value;

        if (
            !in_array(
                $currentValue,
                $transitions[$newValue] ?? [],
                true
            )
        ) {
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

        return DB::transaction(function () use ($application, $newStatus, $user, $newValue) {
            $updated = $this->applicationRepository->updateStatusWithHistory(
                $application,
                $newStatus->id,
                $user,
                "Application status changed to {$newValue}."
            );

            $this->logApplicationActivity(
                $updated,
                $user,
                'status_updated',
                "Changed {$updated->user->name}'s application status to {$newValue}."
            );

            return $updated;
        });
    }

    // Send a formal job offer to an applicant.
    public function sendOffer(
        User $user,
        int $applicationId,
        array $offerData
    ): ?JobApplication {

        $application = $this->getCompanyApplication($user, $applicationId);

        if (!$application) {
            return null;
        }

        if ($application->status?->value !== 'interview') {
            throw ValidationException::withMessages([
                'application' => [
                    'An offer can only be sent to an applicant at the interview stage.',
                ],
            ]);
        }

        if ($application->offer()->exists()) {
            throw ValidationException::withMessages([
                'application' => [
                    'An offer has already been sent for this application.',
                ],
            ]);
        }

        $offeredStatus = CommonValue::where('category', 'application_status')
            ->where('value', 'offered')
            ->where('is_active', true)
            ->first();

        if (!$offeredStatus) {
            throw new \LogicException(
                'The offered application status could not be found.'
            );
        }

        $updatedApplication = DB::transaction(function () use ($application, $offerData, $offeredStatus, $user) {
            $this->applicationRepository->createOffer(
                $application,
                $offerData
            );

            $updated = $this->applicationRepository->updateStatusWithHistory(
                $application,
                $offeredStatus->id,
                $user,
                'Formal job offer sent.'
            );

            $this->logApplicationActivity(
                $updated,
                $user,
                'offered',
                "Sent a job offer to {$updated->user->name} for {$updated->job->title}."
            );

            return $updated;
        });

        $updatedApplication->load([
            'offer.salaryPeriod',
            'job.company',
            'status',
            'user',
        ]);

        $this->notificationService->notifyOfferReceived(
            $updatedApplication
        );

        return $updatedApplication;
    }
}
