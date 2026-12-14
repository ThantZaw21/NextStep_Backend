<?php

namespace App\Services;

use App\Repositories\AdminUserRepository;

class AdminUserService
{
    public function __construct(
        protected AdminUserRepository $repository
    ) {
    }

    /**
     * Retrieve all data required by the admin users page.
     */
    public function getUsersData(): array
    {
        return [
            'statistics' => $this->repository->getStatistics(),
            'users' => $this->repository->getAllUsers(),
        ];
    }
}
