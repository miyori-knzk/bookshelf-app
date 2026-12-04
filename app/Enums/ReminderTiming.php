<?php

namespace App\Enums;

use Illuminate\Support\Carbon;

/**
 * 読書計画のリマインダー通知の種類（Q-112・Q-114）。
 *
 * 値は通知の `data` の `timing` に入れる。通知一覧のビューが、この値で色とアイコンを分ける。
 */
enum ReminderTiming: string
{
    case ThreeDaysBefore = 'three_days_before';
    case OnDueDate = 'on_due_date';
    case ThreeDaysAfter = 'three_days_after';

    /**
     * この通知の対象になる期日（Q-112）。
     *
     * @param  Carbon  $today  バッチを実行した日
     * @return Carbon 対象の期日（3 日後・当日・3 日前）
     */
    public function targetDate(Carbon $today): Carbon
    {
        return match ($this) {
            self::ThreeDaysBefore => $today->copy()->addDays(3),
            self::OnDueDate => $today->copy(),
            self::ThreeDaysAfter => $today->copy()->subDays(3),
        };
    }

    /**
     * この通知の対象になる読書計画の状態（Q-112）。3 日後の通知は、読了していない計画が対象。
     *
     * @return array<int, ReadingPlanStatus> 対象の状態
     */
    public function statuses(): array
    {
        return match ($this) {
            self::ThreeDaysBefore, self::OnDueDate => [ReadingPlanStatus::InProgress],
            self::ThreeDaysAfter => [ReadingPlanStatus::InProgress, ReadingPlanStatus::Expired],
        };
    }

    /**
     * 通知の件名（Q-114）。
     *
     * @return string 件名
     */
    public function title(): string
    {
        return match ($this) {
            self::ThreeDaysBefore => '読了期日の3日前です',
            self::OnDueDate => '今日が読了期日です',
            self::ThreeDaysAfter => '読了期日を3日過ぎました',
        };
    }

    /**
     * 通知の本文（Q-114）。
     *
     * @param  string  $bookTitle  書籍のタイトル
     * @param  Carbon  $targetDate  読書計画の期日
     * @return string 本文
     */
    public function body(string $bookTitle, Carbon $targetDate): string
    {
        $date = $targetDate->format('Y-m-d');

        return match ($this) {
            self::ThreeDaysBefore => "「{$bookTitle}」の読了期日（{$date}）まで、あと3日です。",
            self::OnDueDate => "「{$bookTitle}」の読了期日は今日（{$date}）です。",
            self::ThreeDaysAfter => "「{$bookTitle}」の読了期日（{$date}）を3日過ぎました。期日を見直して、読書を続けませんか。",
        };
    }
}
