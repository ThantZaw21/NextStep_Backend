<?php

namespace App\Services;

use App\Contracts\CompanyInterface;
use App\Models\Address;
use App\Models\Country;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Eloquent\Model;
class CompanyService extends Common
{
    protected $company;

    public function __construct(CompanyInterface $company)
    {
        parent::__construct($company);

        $this->company = $company;
    }

    public function registerCompany(array $data, User $user): Model
    {
        return DB::transaction(function () use ($data, $user) {

            // 1. Extract address fields
            $countryId = $data['country_id'] ?? null;
            $countryName = trim($data['country_name'] ?? '');
            if ($countryName !== '') {
                $country = Country::query()->whereRaw('LOWER(name) = ?', [mb_strtolower($countryName)])->first();
                $countryId = ($country ?? Country::firstOrCreate(['name' => $countryName]))->id;
            }

            $addressData = [
                'country_id' => $countryId,
                'state_id' => $data['state_id'] ?? null,
                'district_id' => $data['district_id'] ?? null,
                'township_id' => $data['township_id'] ?? null,
                'ward_id' => $data['ward_id'] ?? null,
                'address_line' => $data['address_line'] ?? null,
                'postal_code' => $data['postal_code'] ?? null,
            ];

            foreach (['state_name', 'district_name', 'township_name', 'ward_name'] as $field) {
                if (!empty($data[$field])) {
                    $addressData[$field] = $data[$field];
                }
            }
            // 2. Remove address fields from company data
            $companyData = collect($data)->except([
                'country_id',
                'country_name',
                'state_id',
                'district_id',
                'township_id',
                'ward_id',
                'state_name',
                'district_name',
                'township_name',
                'ward_name',
                'address_line',
                'postal_code',
            ])->toArray();

            // 3. Create address only when address information is provided
            $hasAddress = collect($addressData)->contains(
                fn($value) => !is_null($value) && $value !== ''
            );

            if ($hasAddress) {
                $address = Address::create($addressData);
                $companyData['address_id'] = $address->id;
            }

            // 5. Create company
            $company = $this->company->create($companyData);

            // 6. Find company Owner role
            $ownerRole = Role::query()
                ->where('name', 'owner')
                ->where('scope', 'company')
                ->where('guard_name', 'web')
                ->firstOrFail();

            // 7. Assign registering user as Company Owner
            $company->users()->attach($user->id, [
                'role_id' => $ownerRole->id,
            ]);

            return $company->load([
                'address.country',
                'address.state',
                'address.district',
                'address.township',
                'address.ward',
                'users',
            ]);
        });
    }


    public function getUserCompanies(User $user)
    {
        return $this->company->getUserCompanies($user);
    }

    public function getCompanyRecruiters(int $companyId, User $user)
    {
        // Ensure the authenticated user belongs to this company.
        $company = $user->companies()
            ->where('companies.id', $companyId)
            ->exists();

        if (!$company) {
            abort(403, 'You are not authorized to access this company.');
        }

        return $this->company->getCompanyRecruiters($companyId);
    }

    public function updateCompany(int $companyId, User $user, array $data): Model
    {
        return $this->company->updateCompany(
            $companyId,
            $user,
            $data
        );
    }
}
