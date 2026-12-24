<?php

namespace App\Services;

use App\Repositories\ActivityLogRepository;

class ActivityLogService
{
    public function __construct(
        protected ActivityLogRepository $activityLogRepository
    ) {
    }

    public function log(array $data)
    {
        return $this->activityLogRepository->createActivity($data);
    }

    public function getCompanyActivities(int $companyId, array $filters = [])
    {
        return $this->activityLogRepository->getCompanyActivities(
            $companyId,
            $filters
        );
    }
}
