<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Services\AdminPostService;

class AdminPostController extends Controller
{
    public function __construct(AdminPostService $service)
    {
        $this->service = $service;
    }

    /**
     * Display all job and internship posts.
     */
    public function index()
    {
        return response()->json([
            'success' => true,
            'message' => 'Posts retrieved successfully.',
            'data' => $this->service->getPostsData(),
        ]);
    }
}
