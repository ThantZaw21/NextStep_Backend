<?php

namespace App\Repositories;

use App\Models\Company;

class AdminCompanyRepository
{
    /**
     * Get company statistics.
     */
    public function getStatistics(): array
    {
        return [
            'total_companies' => Company::count(),
            'information_technology' => Company::where('industry', 'Information Technology')->count(),
            'software_development' => Company::where('industry', 'Software Development')->count(),
            'other_industries' => Company::whereNotIn('industry', [
                'Information Technology',
                'Software Development',
            ])->count(),
        ];
    }

    /**
     * Get all companies with their related address.
     */
    public function getAllCompanies()
    {
        return Company::with('address')
            ->latest()
            ->get();
    }
}