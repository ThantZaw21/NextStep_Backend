<?php

namespace App\Contracts;

use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;


interface CompanyInterface extends BaseInterface
{
    public function getUserCompanies(User $user): Collection;

    public function getCompanyRecruiters(int $companyId): Collection;

    public function getCompanyRecruiter(int $companyId, int $recruiterId): User;

    public function removeCompanyRecruiter(
        int $companyId,
        int $recruiterId,
        User $user
    ): bool;

    public function updateCompany(int $companyId, User $user, array $data): Model;

    public function updateCompanyLogo(
        int $companyId,
        User $user,
        string $fileName,
        string $filePath
    ): Model;
}
