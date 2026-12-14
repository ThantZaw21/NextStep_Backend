<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Services\AdminUserService;

class AdminUserController extends Controller
{
    public function __construct(AdminUserService $service)
    {
        $this->service = $service;
    }

    /**
     * Retrieve users and statistics for admin management.
     */
    public function index()
    {
        return response()->json([
            'success' => true,
            'message' => 'Users retrieved successfully.',
            'data' => $this->service->getUsersData(),
        ]);
    }
}
