<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    protected NotificationService $notificationService;

    public function __construct(NotificationService $notificationService)
    {
        $this->notificationService = $notificationService;
    }

    /**
     * Get notifications for the authenticated user.
     */
    public function getNotifications(Request $request): JsonResponse
    {
        $notifications = $this->notificationService
            ->getUserNotifications($request->user()->id);

        return response()->json([
            'success' => true,
            'message' => 'Notifications retrieved successfully.',
            'data' => $notifications,
        ]);
    }

    /**
     * Get unread notification count.
     */
    public function unreadCount(Request $request): JsonResponse
    {
        $count = $this->notificationService
            ->getUnreadCount($request->user()->id);

        return response()->json([
            'success' => true,
            'message' => 'Unread notification count retrieved successfully.',
            'data' => [
                'unread_count' => $count,
            ],
        ]);
    }

    public function unreadApplicationCount(Request $request): JsonResponse
    {
        $count = $this->notificationService
            ->getUnreadApplicationCount($request->user()->id);

        return response()->json([
            'success' => true,
            'message' => 'Unread application count retrieved successfully.',
            'data' => [
                'unread_count' => $count,
            ],
        ]);
    }

    /**
     * Mark a specific notification as read.
     */
    public function markAsRead(Request $request, int $notificationId): JsonResponse
    {
        $updated = $this->notificationService->markAsRead(
            $request->user()->id,
            $notificationId
        );

        if (!$updated) {
            return response()->json([
                'success' => false,
                'message' => 'Notification not found.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Notification marked as read successfully.',
        ]);
    }

    /**
     * Mark all notifications as read.
     */
    public function markAllAsRead(Request $request): JsonResponse
    {
        $updatedCount = $this->notificationService
            ->markAllAsRead($request->user()->id);

        return response()->json([
            'success' => true,
            'message' => 'All notifications marked as read successfully.',
            'data' => [
                'updated_count' => $updatedCount,
            ],
        ]);
    }
}
