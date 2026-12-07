<?php

namespace App\Notifications;

use App\Enums\ReminderTiming;
use App\Models\ReadingPlan;
use App\Models\User;
use App\Notifications\Channels\ReadingPlanChannel;
use Illuminate\Notifications\Notification;

/**
 * 読書計画のリマインダー通知（F-33、★DR10）。データベースにだけ保存する。
 *
 * 件名と本文は、通知を出した時点の内容を保存する。後で計画を読了にしたり期日を変えたりしても、出した通知は変えない。
 * 計画を削除すると、通知も消える（Q-117）。
 */
class ReadingPlanReminder extends Notification
{
    /**
     * @param  ReadingPlan  $plan  対象の読書計画
     * @param  ReminderTiming  $timing  通知の種類
     */
    public function __construct(
        private readonly ReadingPlan $plan,
        private readonly ReminderTiming $timing,
    ) {}

    /**
     * 通知を送る経路。
     *
     * @param  User  $notifiable  受信者
     * @return array<int, string> 経路（データベースだけ。読書計画の ID を列にも入れるチャンネル）
     */
    public function via(User $notifiable): array
    {
        return [ReadingPlanChannel::class];
    }

    /**
     * `notifications.data` に保存する内容。
     *
     * `timing`・`title`・`body` は通知一覧のビューが表示に使う。`reading_plan_id`・`timing`・`target_date` は、
     * 同じ通知を二度出さないための確認に使う（Q-113）。
     *
     * @param  User  $notifiable  受信者
     * @return array{reading_plan_id: int, timing: string, target_date: string, title: string, body: string} 保存する内容
     */
    public function toArray(User $notifiable): array
    {
        return [
            'reading_plan_id' => $this->plan->id,
            'timing' => $this->timing->value,
            'target_date' => $this->plan->target_date->format('Y-m-d'),
            'title' => $this->timing->title(),
            'body' => $this->timing->body($this->plan->book->title, $this->plan->target_date),
        ];
    }
}
