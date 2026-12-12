<?php

namespace App\Repositories;

use App\Contracts\CompanyInterface;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use App\Models\Company;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use App\Models\Image;

class CompanyRepository extends BaseRepository implements CompanyInterface
{
    public function __construct()
    {
        // Initialize BaseRepository with the Company model.
        parent::__construct('Company');
    }

    /**
     * Retrieve all companies associated with a user.
     */
    public function getUserCompanies(User $user): Collection
    {
        return $this->model->newQuery()
            ->whereHas('users', function ($query) use ($user) {
                $query->where('users.id', $user->id);
            })
            ->with([
                'logo',
                'address.country',
                'address.state',
                'address.district',
                'address.township',
                'address.ward',
            ])
            ->get();
    }

    /**
     * Retrieve recruiters belonging to a specific company.
     */
    public function getCompanyRecruiters(int $companyId): Collection
    {
        $recruiterRoleId = Role::query()
            ->where('name', 'recruiter')
            ->where('scope', 'company')
            ->where('guard_name', 'web')
            ->value('id');

        return $this->model->newQuery()
            ->findOrFail($companyId)
            ->users()
            ->wherePivot('role_id', $recruiterRoleId)
            ->get([
                'users.id',
                'users.first_name',
                'users.last_name',
                'users.email',
            ]);
    }

    public function getCompanyRecruiter(int $companyId, int $recruiterId): User
    {
        $recruiterRoleId = Role::query()
            ->where('name', 'recruiter')
            ->where('scope', 'company')
            ->where('guard_name', 'web')
            ->value('id');

        return $this->model->newQuery()
            ->findOrFail($companyId)
            ->users()
            ->wherePivot('role_id', $recruiterRoleId)
            ->where('users.id', $recruiterId)
            ->firstOrFail();
    }

    public function removeCompanyRecruiter(
        int $companyId,
        int $recruiterId,
        User $user
    ): bool {
        return DB::transaction(function () use ($companyId, $recruiterId, $user) {

            // Find the company only if the user is its owner.
            $ownerRoleId = Role::query()
                ->where('name', 'owner')
                ->where('scope', 'company')
                ->where('guard_name', 'web')
                ->value('id');

            $recruiterRoleId = Role::query()
                ->where('name', 'recruiter')
                ->where('scope', 'company')
                ->where('guard_name', 'web')
                ->value('id');

            $company = $this->model->newQuery()
                ->whereKey($companyId)
                ->whereHas('users', function ($query) use ($user, $ownerRoleId) {
                    $query->where('users.id', $user->id)
                        ->where('company_users.role_id', $ownerRoleId);
                })
                ->firstOrFail();

            // Find the recruiter membership.
            $recruiter = $company->users()
                ->where('users.id', $recruiterId)
                ->wherePivot('role_id', $recruiterRoleId)
                ->firstOrFail();

            // Remove only the company membership, not the user account.
            return $company->users()->detach($recruiter->id) > 0;
        });
    }

    public function updateCompany(int $companyId, User $user, array $data): Model
    {
        return DB::transaction(function () use ($companyId, $user, $data) {

            // Find the company only if the user is its owner.
            $ownerRoleId = Role::query()
                ->where('name', 'owner')
                ->where('scope', 'company')
                ->where('guard_name', 'web')
                ->value('id');

            $company = $this->model->newQuery()
                ->whereKey($companyId)
                ->whereHas('users', function ($query) use ($user, $ownerRoleId) {
                    $query->where('users.id', $user->id)
                        ->where('company_users.role_id', $ownerRoleId);
                })
                ->with('address')
                ->firstOrFail();

            // Separate address fields from company fields.
            $addressFields = [
                'country_id',
                'state_id',
                'district_id',
                'township_id',
                'ward_id',
                'address_line',
                'postal_code',
            ];

            $addressData = collect($data)
                ->only($addressFields)
                ->toArray();

            $companyData = collect($data)
                ->except($addressFields)
                ->toArray();

            // Update address only when address information is provided.
            if (!empty($addressData)) {
                if ($company->address) {
                    $company->address->update($addressData);
                } else {
                    $address = \App\Models\Address::create($addressData);
                    $company->address_id = $address->id;
                }
            }

            // Update company information.
            $company->fill($companyData);
            $company->save();

            return $company->fresh([
                'logo',
                'address.country',
                'address.state',
                'address.district',
                'address.township',
                'address.ward',
            ]);
        });
    }

    public function updateCompanyLogo(
        int $companyId,
        User $user,
        string $fileName,
        string $filePath
    ): Model {
        return DB::transaction(function () use ($companyId, $user, $fileName, $filePath) {
            $ownerRoleId = Role::query()
                ->where('name', 'owner')
                ->where('scope', 'company')
                ->where('guard_name', 'web')
                ->value('id');

            $company = $this->model->newQuery()
                ->whereKey($companyId)
                ->whereHas('users', function ($query) use ($user, $ownerRoleId) {
                    $query->where('users.id', $user->id)
                        ->where('company_users.role_id', $ownerRoleId);
                })
                ->firstOrFail();

            return Image::query()->updateOrCreate(
                [
                    'related_table' => 'companies',
                    'related_record_id' => $company->id,
                    'image_type' => 'logo',
                ],
                [
                    'file_name' => $fileName,
                    'file_path' => $filePath,
                ]
            );
        });
    }
}
