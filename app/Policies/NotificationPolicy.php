<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Notifications\DatabaseNotification;

/**
 * 通知の認可。受信者本人だけに許す。
 */
class NotificationPolicy
{
    /**
     * 通知を既読にできるか（F-35、Q-116）。
     *
     * @param  User  $user  操作するユーザー
     * @param  DatabaseNotification  $notification  対象の通知
     * @return bool 本人あての通知なら true
     */
    public function read(User $user, DatabaseNotification $notification): bool
    {
        return $notification->notifiable_type === $user->getMorphClass()
            && (int) $notification->notifiable_id === $user->id;
    }
}
