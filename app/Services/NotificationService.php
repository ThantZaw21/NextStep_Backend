<?php

namespace App\Services;

use App\Models\User;
use App\Models\CommonValue;
use App\Models\CompanyInvitation;
use App\Models\Interview;
use App\Models\JobApplication;
use App\Repositories\NotificationRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use App\Models\Role;

class NotificationService
{
    protected NotificationRepository $notificationRepository;

    public function __construct(NotificationRepository $notificationRepository)
    {
        $this->notificationRepository = $notificationRepository;
    }

    /**
     * Notify a candidate when a recruiter contacts them.
     */
    public function notifyCandidateContact(User $candidate, string $companyName): void
    {
        $this->notificationRepository->create([
            'user_id' => $candidate->id,
            'notification_type_id' => 47,
            'related_table' => null,
            'related_record_id' => null,
            'title' => 'New career opportunity',
            'message' => "{$companyName} has contacted you regarding a potential career opportunity. Please check your email for more details.",
            'is_read' => false,
        ]);
    }

    public function notifyRecruiterInvitation(
        User $recipient,
        CompanyInvitation $invitation,
        User $inviter
    ): void {
        $invitation->loadMissing('company');

        $companyName = $invitation->company?->name ?? 'the company';

        $this->notificationRepository->create([
            'user_id' => $recipient->id,
            'notification_type_id' => $this->notificationTypeId(
                'company_recruiter_invitation',
                'Company Recruiter Invitation',
                5
            ),
            'related_table' => 'company_invitations',
            'related_record_id' => $invitation->id,
            'title' => 'Recruiter team invitation',
            'message' => "You were invited to join {$companyName} by {$inviter->name} ({$inviter->email}). The invitation was sent to {$invitation->email}; check that inbox for the acceptance link.",
            'is_read' => false,
        ]);
    }

    public function notifyApplicationShortlisted(JobApplication $application): void
    {
        $jobTitle = $application->job?->title ?? 'the position';
        $companyName = $application->job?->company?->name ?? 'the company';

        $this->notificationRepository->create([
            'user_id' => $application->user_id,
            'notification_type_id' => $this->notificationTypeId(
                'application_shortlisted',
                'Application Shortlisted',
                2
            ),
            'related_table' => 'job_applications',
            'related_record_id' => $application->id,
            'title' => 'Your application was shortlisted',
            'message' => "Your application for {$jobTitle} at {$companyName} was shortlisted. The employer may contact you about the next step.",
            'is_read' => false,
        ]);
    }

    public function notifyOfferReceived(JobApplication $application): void
    {
        $jobTitle = $application->job?->title ?? 'the position';
        $companyName = $application->job?->company?->name ?? 'the company';

        $this->notificationRepository->create([
            'user_id' => $application->user_id,
            'notification_type_id' => $this->notificationTypeId(
                'application_offer_received',
                'Job Offer Received',
                4
            ),
            'related_table' => 'job_applications',
            'related_record_id' => $application->id,
            'title' => 'A job offer is waiting for your response',
            'message' => "{$companyName} has offered you {$jobTitle}. Accept or reject the offer from your Offers page.",
            'is_read' => false,
        ]);
    }

    public function notifyApplicationOutcome(
        JobApplication $application,
        string $outcome
    ): void {
        $jobTitle = $application->job?->title ?? 'the position';
        $companyName = $application->job?->company?->name ?? 'the company';

        $isHired = $outcome === 'hired';
        $label = $isHired ? 'Application Hired' : 'Application Rejected';
        $value = $isHired ? 'application_hired' : 'application_rejected';
        $title = $isHired ? 'You were marked as hired' : 'Application update';
        $message = $isHired
            ? "Congratulations! Your application for {$jobTitle} at {$companyName} has been marked as hired."
            : "Your application for {$jobTitle} at {$companyName} was not selected to move forward.";

        $this->notificationRepository->create([
            'user_id' => $application->user_id,
            'notification_type_id' => $this->notificationTypeId($value, $label, 4),
            'related_table' => 'job_applications',
            'related_record_id' => $application->id,
            'title' => $title,
            'message' => $message,
            'is_read' => false,
        ]);
    }

    public function notifyInterviewChange(
        JobApplication $application,
        Interview $interview,
        string $change
    ): void {
        $jobTitle = $application->job?->title ?? 'the position';
        $companyName = $application->job?->company?->name ?? 'the company';
        $when = $interview->scheduled_at?->format('D, M j, Y \\a\\t g:i A T') ?? 'a time to be confirmed';

        $messages = [
            'scheduled' => "An interview for {$jobTitle} at {$companyName} is scheduled for {$when}.",
            'rescheduled' => "Your interview for {$jobTitle} at {$companyName} has been rescheduled to {$when}.",
            'cancelled' => "Your interview for {$jobTitle} at {$companyName}, scheduled for {$when}, has been cancelled.",
        ];

        $labels = [
            'scheduled' => 'Interview scheduled',
            'rescheduled' => 'Interview rescheduled',
            'cancelled' => 'Interview cancelled',
        ];

        $this->notificationRepository->create([
            'user_id' => $application->user_id,
            'notification_type_id' => $this->notificationTypeId(
                'interview_' . $change,
                'Interview ' . ucfirst($change),
                3
            ),
            'related_table' => 'interviews',
            'related_record_id' => $interview->id,
            'title' => $labels[$change] ?? 'Interview updated',
            'message' => $messages[$change] ?? "Your interview details for {$jobTitle} at {$companyName} have changed.",
            'is_read' => false,
        ]);
    }


    /**
     * Notify company members when a new job application is submitted.
     */

    public function notifyCompanyNewApplication(JobApplication $application): void
    {
        $application->loadMissing(['user', 'job.company.users']);

        $job = $application->job;
        $company = $job?->company;

        if (!$company) {
            return;
        }

        $roles = Role::query()
            ->whereIn('name', ['owner', 'recruiter'])
            ->where('scope', 'company')
            ->where('guard_name', 'web')
            ->pluck('id', 'name');

        $ownerRoleId = $roles->get('owner');
        $recruiterRoleId = $roles->get('recruiter');

        $recipients = $company->users->filter(function ($member) use ($ownerRoleId, $recruiterRoleId, $job) {
            $roleId = (int) $member->pivot->role_id;

            $isOwner = $ownerRoleId
                && $roleId === (int) $ownerRoleId;

            $isAssignedRecruiter = $recruiterRoleId
                && $roleId === (int) $recruiterRoleId
                && (int) $member->id === (int) $job->assigned_recruiter_id;

            return $isOwner || $isAssignedRecruiter;
        });

        $notificationTypeId = $this->notificationTypeId(
            'new_application',
            'New Job Application',
            1
        );

        foreach ($recipients as $recipient) {
            $this->notificationRepository->create([
                'user_id' => $recipient->id,
                'notification_type_id' => $notificationTypeId,
                'related_table' => 'job_applications',
                'related_record_id' => $application->id,
                'title' => 'New job application',
                'message' => ($application->user?->name ?? 'A candidate')
                    . " applied for {$job->title}.",
                'is_read' => false,
            ]);
        }
    }

    private function notificationTypeId(
        string $value,
        string $label,
        int $sortOrder
    ): int {
        return CommonValue::firstOrCreate(
            ['category' => 'notification_type', 'value' => $value],
            [
                'label' => $label,
                'sort_order' => $sortOrder,
                'is_active' => true,
            ]
        )->id;
    }

    /**
     * Get paginated notifications for a user.
     */
    public function getUserNotifications(int $userId): LengthAwarePaginator
    {
        return $this->notificationRepository->getByUser($userId);
    }

    /**
     * Get unread notification count.
     */
    public function getUnreadCount(int $userId): int
    {
        return $this->notificationRepository->getUnreadCount($userId);
    }

    public function getUnreadApplicationCount(int $userId): int
    {
        return $this->notificationRepository
            ->getUnreadApplicationCount($userId);
    }

    /**
     * Mark one notification as read.
     */
    public function markAsRead(int $userId, int $notificationId): bool
    {
        return $this->notificationRepository->markAsRead(
            $userId,
            $notificationId
        );
    }

    /**
     * Mark all notifications as read.
     */
    public function markAllAsRead(int $userId): int
    {
        return $this->notificationRepository->markAllAsRead($userId);
    }
}
