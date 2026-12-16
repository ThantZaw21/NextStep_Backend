<?php

namespace App\Repositories;

use App\Models\Notification;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class NotificationRepository extends BaseRepository
{
    public function __construct()
    {
        parent::__construct('Notification');
    }

    /**
     * Create an in-app notification.
     */
    public function create(array $data): Notification
    {
        /** @var Notification $notification */
        $notification = $this->model->newQuery()->create($data);

        return $notification;
    }

    /**
     * Get paginated notifications belonging to a user.
     */
    public function getByUser(int $userId): LengthAwarePaginator
    {
        return $this->model->newQuery()
            ->with('notificationType')
            ->where('user_id', $userId)
            ->latest()
            ->paginate(15);
    }

    /**
     * Get the number of unread notifications.
     */
    public function getUnreadCount(int $userId): int
    {
        return $this->model->newQuery()
            ->where('user_id', $userId)
            ->where('is_read', false)
            ->count();
    }


    /**
     * Get unread new-application notifications for a user.
     */
    public function getUnreadApplicationCount(int $userId): int
    {
        return $this->model->newQuery()
            ->where('user_id', $userId)
            ->where('is_read', false)
            ->where('related_table', 'job_applications')
            ->whereHas('notificationType', function ($query) {
                $query->where('category', 'notification_type')
                    ->where('value', 'new_application');
            })
            ->count();
    }


    /**
     * Mark a specific user's notification as read.
     */
    public function markAsRead(int $userId, int $notificationId): bool
    {
        $notification = $this->model->newQuery()
            ->where('user_id', $userId)
            ->find($notificationId);

        if (!$notification) {
            return false;
        }

        if (!$notification->is_read) {
            $notification->update(['is_read' => true]);
        }

        return true;
    }

    /**
     * Mark all notifications belonging to a user as read.
     */
    public function markAllAsRead(int $userId): int
    {
        return $this->model->newQuery()
            ->where('user_id', $userId)
            ->where('is_read', false)
            ->update(['is_read' => true]);
    }
}
