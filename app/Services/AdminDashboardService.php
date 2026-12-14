<?php

namespace App\Services;

use App\Repositories\AdminDashboardRepository;

class AdminDashboardService
{
    public function __construct(
        protected AdminDashboardRepository $repository
    ) {
    }

    public function getDashboardData(): array
    {
        return [
            'statistics' => $this->repository->getStatistics(),
            'recent_users' => $this->repository->getRecentUsers(),
            'recent_companies' => $this->repository->getRecentCompanies(),
        ];
    }
}