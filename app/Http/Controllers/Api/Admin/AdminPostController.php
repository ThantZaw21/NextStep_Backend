<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Services\AdminPostService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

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

    public function updateStatus(Request $request, int $postId): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'string', 'in:draft,published'],
        ]);

        $post = $this->service->updatePostStatus(
            $postId,
            $validated['status']
        );

        return response()->json([
            'success' => true,
            'message' => 'Post status updated successfully.',
            'data' => [
                'post' => [
                    'id' => $post->id,
                    'status' => [
                        'label' => $post->status?->label,
                        'value' => $post->status?->value,
                    ],
                ],
            ],
        ]);
    }
}
