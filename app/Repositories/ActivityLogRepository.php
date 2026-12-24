<?php

namespace App\Repositories;

use App\Models\ActivityLog;
use App\Models\Interview;
use App\Models\Job;
use App\Models\JobApplication;

class ActivityLogRepository
{
    public function getCompanyActivities(int $companyId, array $filters = [])
    {
        return ActivityLog::with(['user', 'subject'])
            ->where('company_id', $companyId)
            ->when($filters['module'] ?? null, function ($query, $module) {
                $query->where('module', $module);
            })
            ->when($filters['action'] ?? null, function ($query, $action) {
                $query->where('action', $action);
            })
            ->when($filters['status_id'] ?? null, function ($query, $statusId) {
                $query->whereHasMorph(
                    'subject',
                    [Job::class, JobApplication::class, Interview::class],
                    function ($subjectQuery) use ($statusId) {
                        $subjectQuery->where('status_id', $statusId);
                    }
                );
            })
            ->when($filters['user_id'] ?? null, function ($query, $userId) {
                $query->where('user_id', $userId);
            })
            ->when($filters['from'] ?? null, function ($query, $from) {
                $query->whereDate('created_at', '>=', $from);
            })
            ->when($filters['to'] ?? null, function ($query, $to) {
                $query->whereDate('created_at', '<=', $to);
            })
            ->latest()
            ->paginate($filters['per_page'] ?? 15);
    }

    public function createActivity(array $data): ActivityLog
    {
        return ActivityLog::create($data);
    }
}
