<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CommonValue;
use Illuminate\Http\JsonResponse;

class JobOptionController extends Controller
{
    public function index(): JsonResponse
    {
        $categories = [
            'job_type',
            'employment_type',
            'work_type',
            'experience_level',
            'payment_type',
            'payment_period',
        ];

        $options = CommonValue::query()
            ->whereIn('category', $categories)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get(['id', 'category', 'label', 'value'])
            ->groupBy('category');

        return response()->json([
            'success' => true,
            'options' => $options,
        ]);
    }
}
