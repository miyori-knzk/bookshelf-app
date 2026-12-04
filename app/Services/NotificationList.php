<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Collection;

/**
 * 通知一覧に出す通知を、一覧の順で用意する（F-34）。
 */
class NotificationList
{
    /**
     * 利用者の通知を、既読も含めて全件、一覧の順に返す（Q-115）。
     *
     * 未読を上、既読を下に分ける。未読は通知の日時の新しい順、既読は既読にした日時の新しい順。
     * 日時が同じなら読了期日の早い順、それも同じなら ID の降順にする。既読にした日時が同じ通知は、
     * 先に通知の日時の新しい順で比べる。読了期日は `data` の中にあるため、全件を読んで Collection で並べる。
     *
     * @param  User  $user  受信者
     * @return Collection<int, DatabaseNotification> 一覧の順の通知
     */
    public function for(User $user): Collection
    {
        return $user->notifications()
            ->get()
            ->sortBy([
                fn (DatabaseNotification $a, DatabaseNotification $b): int => $a->read() <=> $b->read(),
                // 未読どうしは、どちらも null で同じになり、次の条件に進む
                fn (DatabaseNotification $a, DatabaseNotification $b): int => $b->read_at <=> $a->read_at,
                fn (DatabaseNotification $a, DatabaseNotification $b): int => $b->created_at <=> $a->created_at,
                fn (DatabaseNotification $a, DatabaseNotification $b): int => ($a->data['target_date'] ?? '') <=> ($b->data['target_date'] ?? ''),
                fn (DatabaseNotification $a, DatabaseNotification $b): int => $b->id <=> $a->id,
            ])
            ->values();
    }
}
