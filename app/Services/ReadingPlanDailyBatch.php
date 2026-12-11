<?php

namespace App\Services;

use App\Enums\ReminderTiming;
use App\Models\ReadingPlan;
use App\Notifications\ReadingPlanReminder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

/**
 * 読書計画の日次バッチ（F-33）。期日を過ぎた計画を期限切れにして、リマインダー通知を出す。
 */
class ReadingPlanDailyBatch
{
    /**
     * バッチを実行する。
     *
     * 期限切れへの変更と通知は、1 つのトランザクションにまとめる。途中で失敗したら全部取り消し、
     * 例外はそのまま投げる（Q-119）。実行の途中で日付が変わっても、始めた日を基準にする。
     *
     * @return array{expired: int, notified: int} 期限切れにした計画の件数と、出した通知の件数
     */
    public function run(): array
    {
        $today = today();

        return DB::transaction(function () use ($today): array {
            $expired = ReadingPlan::expireOverdue($today);

            $notified = collect(ReminderTiming::cases())
                ->sum(fn (ReminderTiming $timing): int => $this->sendReminders($timing, $today));

            return ['expired' => $expired, 'notified' => $notified];
        });
    }

    /**
     * 1 種類のリマインダー通知を、対象の計画の計画者に出す。同じ通知を出し済みの計画は飛ばす（Q-113）。
     *
     * @param  ReminderTiming  $timing  通知の種類
     * @param  Carbon  $today  バッチを実行した日
     * @return int 出した通知の件数
     */
    private function sendReminders(ReminderTiming $timing, Carbon $today): int
    {
        return ReadingPlan::dueForReminder($timing, $today)
            ->reject(fn (ReadingPlan $plan): bool => $this->hasBeenSent($plan, $timing))
            ->each(fn (ReadingPlan $plan) => Notification::send($plan->user, new ReadingPlanReminder($plan, $timing)))
            ->count();
    }

    /**
     * 同じ計画・同じ種類・同じ期日の通知を、出し済みか（Q-113）。既読の通知も数える。
     *
     * @param  ReadingPlan  $plan  対象の読書計画
     * @param  ReminderTiming  $timing  通知の種類
     * @return bool 出し済みなら true
     */
    private function hasBeenSent(ReadingPlan $plan, ReminderTiming $timing): bool
    {
        return $plan->user->notifications()
            ->where('type', ReadingPlanReminder::class)
            ->where('data->reading_plan_id', $plan->id)
            ->where('data->timing', $timing->value)
            ->where('data->target_date', $plan->target_date->format('Y-m-d'))
            ->exists();
    }
}
