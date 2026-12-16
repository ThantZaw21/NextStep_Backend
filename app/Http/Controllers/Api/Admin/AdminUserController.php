<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AdminUserService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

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

    public function photo(int $userId)
    {
        $user = User::findOrFail($userId);
        $media = $user->profileImage();

        if (! $media || ! Storage::disk('private')->exists($media->url)) {
            abort(404, 'User profile photo not found.');
        }

        return Storage::disk('private')->response(
            $media->url,
            $media->original_filename,
            ['Cache-Control' => 'private, no-store, no-cache, must-revalidate']
        );
    }

    public function updateStatus(Request $request, int $userId): JsonResponse
    {
        $validated = $request->validate([
            'is_active' => ['required', 'boolean'],
        ]);

        $user = $this->service->updateUserStatus(
            $userId,
            (bool) $validated['is_active']
        );

        return response()->json([
            'success' => true,
            'message' => 'User status updated successfully.',
            'data' => [
                'user' => $user,
            ],
        ]);
    }
}
