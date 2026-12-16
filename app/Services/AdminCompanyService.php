<?php

namespace App\Services;

use App\Repositories\AdminCompanyRepository;

class AdminCompanyService
{
    public function __construct(
        protected AdminCompanyRepository $repository
    ) {
    }

    public function getCompaniesData(): array
    {
        return [
            'statistics' => $this->repository->getStatistics(),
            'companies' => $this->repository->getAllCompanies(),
        ];
    }

    /**
     * Update company active status.
     */
    public function updateCompanyStatus(int $companyId, bool $isActive)
    {
        return $this->repository->updateCompanyStatus($companyId, $isActive);
    }
}