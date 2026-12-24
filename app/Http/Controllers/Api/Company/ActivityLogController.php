<?php

namespace App\Http\Controllers\Api\Company;

use App\Http\Controllers\Controller;
use App\Models\CommonValue;
use App\Services\ActivityLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ActivityLogController extends Controller
{
    public function __construct(
        protected ActivityLogService $activityLogService
    ) {
    }

    public function history(Request $request, int $companyId)
    {
        $isMember = DB::table('company_users')
            ->where('company_id', $companyId)
            ->where('user_id', auth()->id())
            ->exists();

        if (!$isMember) {
            return response()->json([
                'message' => 'You are not authorized to access this company.',
            ], 403);
        }

        $filters = $request->validate([
            'module' => ['nullable', 'string'],
            'action' => ['nullable', 'string'],
            'status_id' => ['nullable', 'integer', 'exists:common_values,id'],
            'user_id' => ['nullable', 'integer'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $activities = $this->activityLogService
            ->getCompanyActivities($companyId, $filters);
        $statuses = CommonValue::query()
            ->whereIn('category', [
                'job_status',
                'application_status',
                'interview_status',
            ])
            ->where('is_active', true)
            ->orderBy('category')
            ->orderBy('sort_order')
            ->get(['id', 'category', 'label']);

        return response()->json([
            'message' => 'Activity history retrieved successfully.',
            'data' => $activities,
            'statuses' => $statuses,
        ]);
    }
}
