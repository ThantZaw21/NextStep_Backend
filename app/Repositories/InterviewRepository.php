<?php

namespace App\Repositories;

use App\Models\Interview;
use App\Models\JobApplication;
use App\Models\User;

class InterviewRepository extends BaseRepository
{
    public function __construct()
    {
        parent::__construct('Interview');
    }

    public function createForApplication(
        JobApplication $application,
        array $data
    ): Interview {
        return $application->interviews()->create($data);
    }

    public function getByApplication(JobApplication $application)
    {
        return $application->interviews()
            ->with([
                'scheduler',
                'interviewer',
                'interviewType',
                'status',
            ])
            ->orderByDesc('scheduled_at')
            ->get();
    }

    public function findByApplication(
        JobApplication $application,
        int $interviewId
    ): ?Interview {
        return $application->interviews()
            ->with([
                'scheduler',
                'interviewer',
                'interviewType',
                'status',
            ])
            ->find($interviewId);
    }

    public function updateInterview(
        Interview $interview,
        array $data
    ): Interview {
        $interview->update($data);

        return $interview->fresh([
            'scheduler',
            'interviewer',
            'interviewType',
            'status',
        ]);
    }

    /**
     * Cancel all scheduled interviews belonging to an application.
     */
    public function cancelScheduledByApplication(
        JobApplication $application,
        int $cancelledStatusId
    ): int {
        return $application->interviews()
            ->whereHas('status', function ($query) {
                $query->where('value', 'scheduled');
            })
            ->update([
                'status_id' => $cancelledStatusId,
            ]);
    }

    public function getByCandidate(User $user)
    {
        return JobApplication::query()
            ->where('user_id', $user->id)
            ->with([
                'job.company',
                'interviews.scheduler',
                'interviews.interviewer',
                'interviews.interviewType',
                'interviews.status',
            ])
            ->get()
            ->flatMap(fn($application) => $application->interviews)
            ->sortByDesc('scheduled_at')
            ->values();
    }

    public function getByCompany(int $companyId)
    {
        return Interview::query()
            ->whereHas('application.job', function ($query) use ($companyId) {
                $query->where('company_id', $companyId);
            })
            ->with([
                'application.user',
                'application.status',
                'application.job.company',
                'scheduler',
                'interviewer',
                'interviewType',
                'status',
            ])
            ->orderByDesc('scheduled_at')
            ->get();
    }


    public function getByApplicationIds($applicationIds)
    {
        return Interview::query()
            ->whereIn('job_application_id', $applicationIds)
            ->with([
                'application.user',
                'application.status',
                'application.job.company',
                'scheduler',
                'interviewer',
                'interviewType',
                'status',
            ])
            ->orderByDesc('scheduled_at')
            ->get();
    }


    public function countScheduledByApplicationIds($applicationIds): int
    {
        return Interview::query()
            ->whereIn('job_application_id', $applicationIds)
            ->whereHas('status', function ($query) {
                $query->where('category', 'interview_status')
                    ->where('value', 'scheduled');
            })
            ->count();
    }

}