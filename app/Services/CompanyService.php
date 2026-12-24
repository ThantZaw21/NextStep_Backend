<?php

namespace App\Services;

use App\Contracts\CompanyInterface;
use App\Models\Address;
use App\Models\Country;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class CompanyService extends Common
{
    protected $company;

    public function __construct(
        CompanyInterface $company,
        protected JobService $jobService,
        protected ApplicationService $applicationService,
        protected InterviewService $interviewService,
        protected ActivityLogService $activityLogService
    ) {
        parent::__construct($company);

        $this->company = $company;
    }

    /**
     * Record a company-related activity.
     */
    private function logCompanyActivity(
        int $companyId,
        User $actor,
        string $action,
        string $description,
        Model $subject,
        array $properties = []
    ): void {
        $this->activityLogService->log([
            'company_id' => $companyId,
            'user_id' => $actor->id,
            'action' => $action,
            'module' => 'company',
            'description' => $description,
            'subject_type' => $subject::class,
            'subject_id' => $subject->getKey(),
            'properties' => $properties,
        ]);
    }

    public function registerCompany(array $data, User $user): Model
    {
        return DB::transaction(function () use ($data, $user) {

            // 1. Extract address fields.
            $countryId = $data['country_id'] ?? null;
            $countryName = trim($data['country_name'] ?? '');

            if ($countryName !== '') {
                $country = Country::query()
                    ->whereRaw('LOWER(name) = ?', [
                        mb_strtolower($countryName),
                    ])
                    ->first();

                $countryId = (
                    $country ?? Country::firstOrCreate([
                        'name' => $countryName,
                    ])
                )->id;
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

            foreach ([
                'state_name',
                'district_name',
                'township_name',
                'ward_name',
            ] as $field) {
                if (!empty($data[$field])) {
                    $addressData[$field] = $data[$field];
                }
            }

            // 2. Remove address fields from company data.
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

            // 3. Create address only when address information is provided.
            $hasAddress = collect($addressData)->contains(
                fn($value) => !is_null($value) && $value !== ''
            );

            if ($hasAddress) {
                $address = Address::create($addressData);
                $companyData['address_id'] = $address->id;
            }

            // 4. Create company.
            $company = $this->company->create($companyData);

            // 5. Find company Owner role.
            $ownerRole = Role::query()
                ->where('name', 'owner')
                ->where('scope', 'company')
                ->where('guard_name', 'web')
                ->firstOrFail();

            // 6. Assign registering user as Company Owner.
            $company->users()->attach($user->id, [
                'role_id' => $ownerRole->id,
            ]);

            $company->load([
                'address.country',
                'address.state',
                'address.district',
                'address.township',
                'address.ward',
                'users',
            ]);

            // 7. Record company registration.
            $this->logCompanyActivity(
                $company->id,
                $user,
                'registered',
                "{$user->name} registered {$company->name} as a company.",
                $company,
                [
                    'company_name' => $company->name,
                ]
            );

            return $company;
        });
    }

    public function getUserCompanies(User $user)
    {
        return $this->company->getUserCompanies($user);
    }

    public function getCompanyOverview(User $user): array
    {
        return [
            'stats' => [
                'active_jobs' => $this->jobService->countActiveCompanyJobs($user),
                'total_applicants' => $this->applicationService->countCompanyApplications($user),
                'shortlisted_applicants' => $this->applicationService->countCompanyShortlistedApplications($user),
                'scheduled_interviews' => $this->interviewService->countScheduledCompanyInterviews($user),
            ],
        ];
    }

    public function getCompanyRecruiters(int $companyId, User $user)
    {
        $company = $user->companies()
            ->where('companies.id', $companyId)
            ->exists();

        if (!$company) {
            abort(403, 'You are not authorized to access this company.');
        }

        return $this->company->getCompanyRecruiters($companyId);
    }

    public function getCompanyRecruiterForPhoto(
        int $companyId,
        int $recruiterId,
        User $user
    ): User {
        $isCompanyMember = $user->companies()
            ->where('companies.id', $companyId)
            ->exists();

        if (!$isCompanyMember) {
            abort(403, 'You are not authorized to access this company.');
        }

        return $this->company->getCompanyRecruiter($companyId, $recruiterId);
    }

    public function removeCompanyRecruiter(
        int $companyId,
        int $recruiterId,
        User $user
    ): bool {
        $this->authorizeCompanyOwner($companyId, $user);

        // Retrieve recruiter details before removing membership.
        $recruiter = $this->company->getCompanyRecruiter(
            $companyId,
            $recruiterId
        );

        $removed = $this->company->removeCompanyRecruiter(
            $companyId,
            $recruiterId,
            $user
        );

        if ($removed) {
            $this->logCompanyActivity(
                $companyId,
                $user,
                'recruiter_removed',
                "{$user->name} removed {$recruiter->name} from the company.",
                $recruiter,
                [
                    'recruiter_id' => $recruiter->id,
                    'recruiter_name' => $recruiter->name,
                ]
            );
        }

        return $removed;
    }

    public function updateCompany(
        int $companyId,
        User $user,
        array $data
    ): Model {
        $this->authorizeCompanyOwner($companyId, $user);

        $company = $this->company->updateCompany(
            $companyId,
            $user,
            $data
        );

        $this->logCompanyActivity(
            $companyId,
            $user,
            'profile_updated',
            "{$user->name} updated the company profile.",
            $company,
            [
                'updated_fields' => array_keys($data),
            ]
        );

        return $company;
    }

    public function uploadCompanyLogo(
        int $companyId,
        User $user,
        UploadedFile $file
    ): Model {
        $ownerRoleId = Role::query()
            ->where('name', 'owner')
            ->where('scope', 'company')
            ->where('guard_name', 'web')
            ->value('id');

        $company = $user->companies()
            ->where('companies.id', $companyId)
            ->wherePivot('role_id', $ownerRoleId)
            ->with('logo')
            ->firstOrFail();

        $oldLogo = $company->logo;

        $fileName = $file->hashName();

        $filePath = $file->storeAs(
            'company-logos',
            $fileName,
            'public'
        );

        if (!$filePath) {
            throw new \RuntimeException('Failed to store company logo.');
        }

        try {
            $logo = $this->company->updateCompanyLogo(
                $companyId,
                $user,
                $fileName,
                $filePath
            );

            if ($oldLogo && $oldLogo->file_path !== $filePath) {
                Storage::disk('public')->delete($oldLogo->file_path);
            }

            $this->logCompanyActivity(
                $companyId,
                $user,
                'logo_updated',
                "{$user->name} updated the company logo.",
                $company,
                [
                    'logo_file' => $fileName,
                ]
            );

            return $logo;
        } catch (\Throwable $exception) {
            Storage::disk('public')->delete($filePath);

            throw $exception;
        }
    }

    private function authorizeCompanyOwner(
        int $companyId,
        User $user
    ): void {
        $ownerRoleId = Role::query()
            ->where('name', 'owner')
            ->where('scope', 'company')
            ->where('guard_name', 'web')
            ->value('id');

        $isOwner = $ownerRoleId && $user->companies()
            ->where('companies.id', $companyId)
            ->wherePivot('role_id', $ownerRoleId)
            ->exists();

        abort_unless(
            $isOwner,
            403,
            'Only company owners can perform this action.'
        );
    }
}
