<?php

namespace App\Http\Resources;

use App\Models\Role;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        // Get the user's company memberships.
        $companies = $this->companies;

        // Retrieve all company role names in one query.
        $roleIds = $companies
            ->pluck('pivot.role_id')
            ->filter()
            ->unique()
            ->values();

        $companyRoles = Role::whereIn('id', $roleIds)
            ->pluck('name', 'id');

        return [
            'id' => $this->id,
            'first_name' => $this->first_name,
            'middle_name' => $this->middle_name,
            'last_name' => $this->last_name,
            'name' => $this->name,
            'email' => $this->email,
            'email_verified_at' => $this->email_verified_at,

            // Global user roles
            'roles' => $this->getRoleNames(),

            // Company memberships and their roles
            'companies' => $companies->map(function ($company) use ($companyRoles) {
                return [
                    'id' => $company->id,
                    'name' => $company->name,
                    'role' => $companyRoles->get($company->pivot->role_id),
                ];
            })->values(),
        ];
    }
}
