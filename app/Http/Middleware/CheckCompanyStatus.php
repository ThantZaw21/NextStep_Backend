<?php

namespace App\Http\Middleware;

use App\Models\Company;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckCompanyStatus
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        // Get the company from the route parameter.
        $companyRoute = $request->route('companyId')
            ?? $request->route('company');

        // Support both route IDs and Laravel model binding.
        $companyId = $companyRoute instanceof Company
            ? $companyRoute->id
            : $companyRoute;

        // If a specific company is provided, verify membership.
        if ($companyId) {
            $company = $user->companies()
                ->where('companies.id', $companyId)
                ->first();

            // Reject access if the user does not belong to the company.
            if (!$company) {
                return response()->json([
                    'success' => false,
                    'message' => 'You are not authorized to access this company.',
                    'code' => 'COMPANY_ACCESS_DENIED',
                ], 403);
            }

            // Reject access if the company is suspended.
            if (!$company->is_active) {
                return response()->json([
                    'success' => false,
                    'message' => 'Your account is suspended.',
                    'code' => 'COMPANY_SUSPENDED',
                ], 403);
            }
        } else {
            // For routes without a company ID, require an active company.
            $hasActiveCompany = $user->companies()
                ->where('companies.is_active', true)
                ->exists();

            if (!$hasActiveCompany) {
                $hasCompany = $user->companies()->exists();

                if ($hasCompany) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Your account is suspended.',
                        'code' => 'COMPANY_SUSPENDED',
                    ], 403);
                }

                return response()->json([
                    'success' => false,
                    'message' => 'You do not belong to an active company.',
                    'code' => 'COMPANY_ACCESS_DENIED',
                ], 403);
            }
        }

        return $next($request);
    }
}
