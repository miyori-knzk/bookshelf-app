<?php

namespace App\Models;

use App\Enums\ReadingPlanStatus;
use App\Enums\ReminderTiming;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * 読書計画。
 */
class ReadingPlan extends Model
{
    use HasFactory;

    /**
     * 一括代入できる属性。
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'user_id',
        'book_id',
        'target_date',
        'status',
        'completed_at',
    ];

    /**
     * 型を変換する属性。
     *
     * 期日と完了日は、ビューが `format()` を呼ぶため日付にする。状態は Enum にする。
     * Laravel 10 には `casts()` メソッドが無いため、プロパティに書く（Q-110）。
     *
     * @var array<string, string>
     */
    protected $casts = [
        'target_date' => 'date',
        'completed_at' => 'datetime',
        'status' => ReadingPlanStatus::class,
    ];

    /**
     * 計画者。
     *
     * @return BelongsTo 計画者との関連
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * 計画の対象の書籍。
     *
     * @return BelongsTo 書籍との関連
     */
    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class);
    }

    /**
     * 状態で絞り込む（読書計画一覧の絞り込み、F-28）。
     *
     * @param  Builder<ReadingPlan>  $query  条件を足すクエリ
     * @param  ?ReadingPlanStatus  $status  絞り込む状態。`null` なら絞り込まない
     * @return Builder<ReadingPlan> 条件を足したクエリ
     */
    public function scopeWithStatus(Builder $query, ?ReadingPlanStatus $status): Builder
    {
        return $query->when($status !== null, fn (Builder $q): Builder => $q->where('status', $status));
    }

    /**
     * 期日を過ぎた進行中の計画に絞り込む（日次バッチの期限切れの対象、F-33、Q-112）。期日が今日の計画は含めない。
     *
     * @param  Builder<ReadingPlan>  $query  条件を足すクエリ
     * @param  Carbon  $today  基準にする日
     * @return Builder<ReadingPlan> 条件を足したクエリ
     */
    public function scopeOverdue(Builder $query, Carbon $today): Builder
    {
        return $query
            ->where('status', ReadingPlanStatus::InProgress)
            ->where('target_date', '<', $today->toDateString());
    }

    /**
     * リマインダー通知の対象の計画に絞り込む（F-33、Q-112）。状態と期日は、通知の種類で決まる。
     *
     * @param  Builder<ReadingPlan>  $query  条件を足すクエリ
     * @param  ReminderTiming  $timing  通知の種類
     * @param  Carbon  $today  基準にする日
     * @return Builder<ReadingPlan> 条件を足したクエリ
     */
    public function scopeForReminder(Builder $query, ReminderTiming $timing, Carbon $today): Builder
    {
        return $query
            ->whereIn('status', $timing->statuses())
            ->where('target_date', $timing->targetDate($today)->toDateString());
    }

    /**
     * 利用者の読書計画を、一覧の順に返す（F-28）。
     *
     * 状態（進行中・期限切れ・読了）の順、同じ状態は期日の早い順、期日も同じなら ID の小さい順（Q-103）。
     * 状態の列の並びは、この順と違うため、全件を読んで Collection で並べる。書籍はまとめて読み込む。
     *
     * @param  User  $user  計画者
     * @param  ?ReadingPlanStatus  $status  絞り込む状態。`null` ならすべて
     * @return Collection<int, self> 一覧の順の読書計画
     */
    public static function listFor(User $user, ?ReadingPlanStatus $status): Collection
    {
        return $user->readingPlans()
            ->with('book')
            ->withStatus($status)
            ->get()
            ->sortBy([
                fn (self $a, self $b): int => $a->status->sortOrder() <=> $b->status->sortOrder(),
                fn (self $a, self $b): int => $a->target_date <=> $b->target_date,
                fn (self $a, self $b): int => $a->id <=> $b->id,
            ])
            ->values();
    }

    /**
     * 期日を過ぎた進行中の計画を、すべて期限切れにする（F-33、Q-112）。期日が今日の計画は変えない。
     *
     * @param  Carbon  $today  バッチを実行した日
     * @return int 期限切れにした件数
     */
    public static function expireOverdue(Carbon $today): int
    {
        return static::query()
            ->overdue($today)
            ->update(['status' => ReadingPlanStatus::Expired]);
    }

    /**
     * リマインダー通知の対象の計画を返す（F-33、Q-112）。計画者と書籍はまとめて読み込む。
     *
     * @param  ReminderTiming  $timing  通知の種類
     * @param  Carbon  $today  バッチを実行した日
     * @return Collection<int, self> 対象の読書計画（ID の小さい順）
     */
    public static function dueForReminder(ReminderTiming $timing, Carbon $today): Collection
    {
        return static::query()
            ->with(['user', 'book'])
            ->forReminder($timing, $today)
            ->orderBy('id')
            ->get();
    }

    /**
     * 期日を変える（F-30）。
     *
     * 入力できる期日は今日以降のため、期限切れの計画は進行中に戻る（Q-102・Q-106）。
     *
     * @param  string  $targetDate  新しい期日（`YYYY-MM-DD`）
     */
    public function reschedule(string $targetDate): void
    {
        $this->update(['target_date' => $targetDate, 'status' => ReadingPlanStatus::InProgress]);
    }

    /**
     * 読了にする（F-32）。完了日は、操作した日時にする。
     */
    public function complete(): void
    {
        $this->update(['status' => ReadingPlanStatus::Completed, 'completed_at' => now()]);
    }
}
