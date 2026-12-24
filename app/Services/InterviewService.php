<?php

namespace App\Services;

use App\Models\CommonValue;
use App\Models\JobApplication;
use App\Models\User;
use App\Mail\ApplicantInterviewMail;
use App\Repositories\InterviewRepository;
use App\Repositories\ApplicationRepository;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InterviewService
{
    protected InterviewRepository $interviewRepository;
    protected ApplicationRepository $applicationRepository;
    protected ApplicationService $applicationService;
    protected NotificationService $notificationService;
    protected ActivityLogService $activityLogService;

    public function __construct(
        InterviewRepository $interviewRepository,
        ApplicationRepository $applicationRepository,
        ApplicationService $applicationService,
        NotificationService $notificationService,
        ActivityLogService $activityLogService
    ) {
        $this->interviewRepository = $interviewRepository;
        $this->applicationRepository = $applicationRepository;
        $this->applicationService = $applicationService;
        $this->notificationService = $notificationService;
        $this->activityLogService = $activityLogService;
    }

    /**
     * Record an interview-related activity.
     */
    private function logInterviewActivity(
        $application,
        $interview,
        User $actor,
        string $action,
        string $description
    ): void {
        $application->loadMissing(['job', 'user']);

        $interview->loadMissing([
            'interviewType',
            'status',
        ]);

        $this->activityLogService->log([
            'company_id' => $application->job->company_id,
            'user_id' => $actor->id,
            'action' => $action,
            'module' => 'interviews',
            'description' => $description,
            'subject_type' => $interview::class,
            'subject_id' => $interview->id,
            'properties' => [
                'application_reference' => $application->application_reference,
                'applicant_name' => $application->user->name,
                'job_title' => $application->job->title,
                'interview_type' => $interview->interviewType?->label,
                'scheduled_at' => $interview->scheduled_at,
            ],
        ]);
    }

    /**
     * Schedule an interview for a company applicant.
     */
    public function scheduleInterview(
        User $user,
        int $applicationId,
        array $data
    ) {
        $application = $this->applicationService
            ->getCompanyApplication($user, $applicationId);

        if (!$application) {
            throw ValidationException::withMessages([
                'application' => 'Applicant not found or access denied.',
            ]);
        }

        $interviewType = CommonValue::where('id', $data['interview_type_id'])
            ->where('category', 'interview_type')
            ->where('is_active', true)
            ->first();

        if (!$interviewType) {
            throw ValidationException::withMessages([
                'interview_type_id' => 'Invalid interview type.',
            ]);
        }

        $scheduledStatus = CommonValue::where('category', 'interview_status')
            ->where('value', 'scheduled')
            ->where('is_active', true)
            ->first();

        if (!$scheduledStatus) {
            throw ValidationException::withMessages([
                'status' => 'Scheduled interview status is not configured.',
            ]);
        }

        $interview = DB::transaction(function () use ($application, $user, $applicationId, $data, $scheduledStatus) {
            $interview = $this->interviewRepository->createForApplication(
                $application,
                [
                    ...$data,
                    'scheduled_by' => $user->id,
                    'status_id' => $scheduledStatus->id,
                ]
            );

            $updatedApplication = $this->applicationService
                ->updateRecruitmentStatus(
                    $user,
                    $applicationId,
                    'interview'
                );

            if (!$updatedApplication) {
                throw ValidationException::withMessages([
                    'status' => 'Unable to move applicant to Interview stage.',
                ]);
            }

            $interview->load([
                'scheduler',
                'interviewer',
                'interviewType',
                'status',
            ]);

            $this->logInterviewActivity(
                $application,
                $interview,
                $user,
                'scheduled',
                "Scheduled an interview with {$application->user->name} for {$application->job->title}."
            );

            return $interview;
        });

        $this->notifyCandidate($application, $interview, 'scheduled');

        return $interview;
    }

    /**
     * Retrieve all interviews for a company applicant.
     */
    public function getInterviews(
        User $user,
        int $applicationId
    ) {
        $application = $this->applicationService
            ->getCompanyApplication($user, $applicationId);

        if (!$application) {
            throw ValidationException::withMessages([
                'application' => 'Applicant not found or access denied.',
            ]);
        }

        return $this->interviewRepository
            ->getByApplication($application);
    }

    /**
     * Reschedule an existing interview.
     */
    public function rescheduleInterview(
        User $user,
        int $applicationId,
        int $interviewId,
        array $data
    ) {
        $application = $this->applicationService
            ->getCompanyApplication($user, $applicationId);

        if (!$application) {
            throw ValidationException::withMessages([
                'application' => 'Applicant not found or access denied.',
            ]);
        }

        $interview = $this->interviewRepository
            ->findByApplication($application, $interviewId);

        if (!$interview) {
            throw ValidationException::withMessages([
                'interview' => 'Interview not found.',
            ]);
        }

        if ($interview->status?->value !== 'scheduled') {
            throw ValidationException::withMessages([
                'interview' => 'Only scheduled interviews can be rescheduled.',
            ]);
        }

        if (isset($data['interview_type_id'])) {
            $validType = CommonValue::where('id', $data['interview_type_id'])
                ->where('category', 'interview_type')
                ->where('is_active', true)
                ->exists();

            if (!$validType) {
                throw ValidationException::withMessages([
                    'interview_type_id' => 'Invalid interview type.',
                ]);
            }
        }

        $updatedInterview = DB::transaction(function () use ($interview, $application, $data, $user) {
            $updated = $this->interviewRepository->updateInterview(
                $interview,
                $data
            );

            $this->logInterviewActivity(
                $application,
                $updated,
                $user,
                'rescheduled',
                "Rescheduled the interview with {$application->user->name} for {$application->job->title}."
            );

            return $updated;
        });

        $this->notifyCandidate(
            $application,
            $updatedInterview,
            'rescheduled'
        );

        return $updatedInterview;
    }

    /**
     * Cancel an interview and return the application to Shortlisted
     * when its current status is Interview.
     */
    public function cancelInterview(
        User $user,
        int $applicationId,
        int $interviewId
    ) {
        $application = $this->applicationService
            ->getCompanyApplication($user, $applicationId);

        if (!$application) {
            throw ValidationException::withMessages([
                'application' => 'Applicant not found or access denied.',
            ]);
        }

        $interview = $this->interviewRepository
            ->findByApplication($application, $interviewId);

        if (!$interview) {
            throw ValidationException::withMessages([
                'interview' => 'Interview not found.',
            ]);
        }

        if ($interview->status?->value !== 'scheduled') {
            throw ValidationException::withMessages([
                'interview' => 'Only scheduled interviews can be cancelled.',
            ]);
        }

        $cancelledStatus = CommonValue::where('category', 'interview_status')
            ->where('value', 'cancelled')
            ->where('is_active', true)
            ->first();

        if (!$cancelledStatus) {
            throw ValidationException::withMessages([
                'status' => 'Cancelled interview status is not configured.',
            ]);
        }

        $shortlistedStatus = CommonValue::where('category', 'application_status')
            ->where('value', 'shortlisted')
            ->where('is_active', true)
            ->first();

        if (!$shortlistedStatus) {
            throw ValidationException::withMessages([
                'status' => 'Shortlisted application status is not configured.',
            ]);
        }

        // Update the interview and application in one transaction.
        [$cancelledInterview, $updatedApplication] = DB::transaction(
            function () use ($interview, $application, $applicationId, $user, $cancelledStatus, $shortlistedStatus) {
                // 1. Lock and retrieve the latest application.
                $lockedApplication = JobApplication::query()
                    ->lockForUpdate()
                    ->find($applicationId);

                if (!$lockedApplication) {
                    throw ValidationException::withMessages([
                        'application' => 'Application not found.',
                    ]);
                }

                // 2. Cancel the interview.
                $updatedInterview = $this->interviewRepository
                    ->updateInterview(
                        $interview,
                        ['status_id' => $cancelledStatus->id]
                    );

                // 3. Only return the application to Shortlisted
                //    if its current status is Interview.
                $currentStatus = CommonValue::find(
                    $lockedApplication->status_id
                );

                if (
                    $currentStatus?->category === 'application_status'
                    && $currentStatus->value === 'interview'
                ) {
                    $updatedApplication = $this->applicationRepository
                        ->updateStatusWithHistory(
                            $lockedApplication,
                            $shortlistedStatus->id,
                            $user,
                            'Interview cancelled. Applicant returned to Shortlisted.'
                        );
                } else {
                    $updatedApplication = $lockedApplication;
                }

                // 4. Record the cancellation.
                $this->logInterviewActivity(
                    $application,
                    $updatedInterview,
                    $user,
                    'cancelled',
                    "Cancelled the interview with {$application->user->name} for {$application->job->title}."
                );

                return [
                    $updatedInterview,
                    $updatedApplication,
                ];
            }
        );

        // 5. Reload application relationships for notifications.
        $application = $this->applicationService
            ->getCompanyApplication($user, $applicationId);

        // 6. Notify candidate after the transaction commits.
        $this->notifyCandidate(
            $application,
            $cancelledInterview,
            'cancelled'
        );

        return $cancelledInterview;
    }

    /**
     * Send interview change email and notification.
     */
    private function notifyCandidate(
        $application,
        $interview,
        string $change
    ): void {
        $interview->loadMissing([
            'interviewType',
            'scheduler',
        ]);

        $company = $application->job?->company;

        $scheduledAt = $interview->scheduled_at
            ? $interview->scheduled_at
                ->timezone(config('app.timezone'))
                ->format('l, F j, Y \\a\\t g:i A T')
            : 'To be confirmed';

        Mail::to($application->user->email)->queue(
            new ApplicantInterviewMail(
                candidateName: $application->user->name,
                jobTitle: $application->job?->title ?? 'the position',
                companyName: $company?->name ?? 'the company',
                recruiterName: $interview->scheduler?->name ?? 'Recruitment team',
                recruiterEmail: $interview->scheduler?->email ?? '',
                scheduledAt: $scheduledAt,
                interviewType: $interview->interviewType?->label ?? 'Interview',
                meetingLink: $interview->meeting_link,
                location: $interview->location,
                notes: $interview->notes,
                change: $change,
            )
        );

        $this->notificationService->notifyInterviewChange(
            $application,
            $interview,
            $change
        );
    }

    /**
     * Retrieve all interviews belonging to the authenticated candidate.
     */
    public function getMyInterviews(User $user)
    {
        return $this->interviewRepository->getByCandidate($user);
    }

    /**
     * Retrieve all interviews belonging to the authenticated company.
     */
    public function getCompanyInterviews(User $user)
    {
        $company = $user->companies()->firstOrFail();

        $applicationIds = $this->applicationRepository
            ->getCompanyApplicationIds($company->id, $user);

        return $this->interviewRepository
            ->getByApplicationIds($applicationIds);
    }

    // Count scheduled interviews accessible to the company member.
    public function countScheduledCompanyInterviews(User $user): int
    {
        $company = $user->companies()->firstOrFail();

        $applicationIds = $this->applicationRepository
            ->getCompanyApplicationIds($company->id, $user);

        return $this->interviewRepository
            ->countScheduledByApplicationIds($applicationIds);
    }
}
