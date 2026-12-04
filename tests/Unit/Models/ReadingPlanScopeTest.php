<?php

namespace Tests\Unit\Models;

use App\Enums\ReadingPlanStatus;
use App\Enums\ReminderTiming;
use App\Models\ReadingPlan;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * 読書計画のローカル scope。
 */
class ReadingPlanScopeTest extends TestCase
{
    use RefreshDatabase;

    /** 基準の日の前後の期日 */
    private const DATES = [
        '2026-10-01',
        '2026-11-29',
        '2026-11-30',
        '2026-12-01',
        '2026-12-02',
        '2026-12-03',
        '2026-12-04',
        '2026-12-05',
        '2026-12-06',
        '2026-12-07',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        // すべての期日と状態の組み合わせを 1 件ずつ作る
        collect(self::DATES)
            ->crossJoin(ReadingPlanStatus::cases())
            ->each(fn (array $pair) => ReadingPlan::factory()->create([
                'target_date' => $pair[0],
                'status' => $pair[1],
            ]));
    }

    /**
     * @dataProvider statusProvider
     */
    public function test_with_status_returns_only_that_status(ReadingPlanStatus $status): void
    {
        $this->assertSame(
            $this->combinations(self::DATES, [$status]),
            $this->found(ReadingPlan::withStatus($status)),
        );
    }

    /**
     * @return array<string, array{ReadingPlanStatus}> ケース名と状態
     */
    public static function statusProvider(): array
    {
        return collect(ReadingPlanStatus::cases())
            ->mapWithKeys(fn (ReadingPlanStatus $status): array => [$status->value => [$status]])
            ->all();
    }

    public function test_with_status_null_does_not_filter(): void
    {
        $this->assertSame(
            $this->combinations(self::DATES, ReadingPlanStatus::cases()),
            $this->found(ReadingPlan::withStatus(null)),
        );
    }

    public function test_with_status_keeps_the_conditions_of_a_relation(): void
    {
        $user = User::factory()->create();
        $mine = ReadingPlan::factory()->completed()->create(['user_id' => $user->id]);

        $this->assertSame(
            [$mine->id],
            $user->readingPlans()->withStatus(ReadingPlanStatus::Completed)->pluck('id')->all(),
        );
    }

    public function test_overdue_returns_only_in_progress_plans_before_today(): void
    {
        // 時刻が付いていても、日付で比べる
        $today = Carbon::parse('2026-12-03 23:59:59');

        $this->assertSame(
            $this->combinations(
                ['2026-10-01', '2026-11-29', '2026-11-30', '2026-12-01', '2026-12-02'],
                [ReadingPlanStatus::InProgress],
            ),
            $this->found(ReadingPlan::overdue($today)),
        );
    }

    /**
     * @dataProvider reminderProvider
     *
     * @param  array<int, ReadingPlanStatus>  $statuses
     */
    public function test_for_reminder_returns_plans_matching_the_date_and_statuses(
        ReminderTiming $timing,
        string $targetDate,
        array $statuses,
    ): void {
        $today = Carbon::parse('2026-12-03 23:59:59');

        $this->assertSame(
            $this->combinations([$targetDate], $statuses),
            $this->found(ReadingPlan::forReminder($timing, $today)),
        );
        // 渡した日付は変えない
        $this->assertSame('2026-12-03 23:59:59', $today->format('Y-m-d H:i:s'));
    }

    /**
     * @return array<string, array{ReminderTiming, string, array<int, ReadingPlanStatus>}> 通知の種類、対象の期日、対象の状態
     */
    public static function reminderProvider(): array
    {
        return [
            '3 日前' => [ReminderTiming::ThreeDaysBefore, '2026-12-06', [ReadingPlanStatus::InProgress]],
            '当日' => [ReminderTiming::OnDueDate, '2026-12-03', [ReadingPlanStatus::InProgress]],
            '3 日後' => [ReminderTiming::ThreeDaysAfter, '2026-11-30', [ReadingPlanStatus::InProgress, ReadingPlanStatus::Expired]],
        ];
    }

    /**
     * 期日と状態の組み合わせを、比べる形の一覧にする。
     *
     * @param  array<int, string>  $dates  期日
     * @param  array<int, ReadingPlanStatus>  $statuses  状態
     * @return array<int, string> 「期日 状態」の一覧（昇順）
     */
    private function combinations(array $dates, array $statuses): array
    {
        return collect($dates)
            ->crossJoin($statuses)
            ->map(fn (array $pair): string => "{$pair[0]} {$pair[1]->value}")
            ->sort()
            ->values()
            ->all();
    }

    /**
     * クエリに当てはまる読書計画を、比べる形の一覧にする。
     *
     * @param  Builder<ReadingPlan>  $query  scope を付けたクエリ
     * @return array<int, string> 「期日 状態」の一覧（昇順）
     */
    private function found(Builder $query): array
    {
        return $query->get()
            ->map(fn (ReadingPlan $plan): string => "{$plan->target_date->format('Y-m-d')} {$plan->status->value}")
            ->sort()
            ->values()
            ->all();
    }
}
