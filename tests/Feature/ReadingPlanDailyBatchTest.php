<?php

namespace Tests\Feature;

use App\Enums\ReadingPlanStatus;
use App\Models\Book;
use App\Models\ReadingPlan;
use App\Models\User;
use Illuminate\Console\Scheduling\Event as ScheduledEvent;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Notifications\Events\NotificationSending;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Event;
use RuntimeException;
use Tests\TestCase;

/**
 * 読書計画の日次バッチ（F-33、`docs/test-viewpoints.md` 18 節）。
 */
class ReadingPlanDailyBatchTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::parse('2026-12-03 00:00:00'));
    }

    public function test_only_overdue_in_progress_plans_become_expired(): void
    {
        $yesterday = $this->createPlan('2026-12-02');
        $longAgo = $this->createPlan('2026-10-01');
        $today = $this->createPlan('2026-12-03');
        $tomorrow = $this->createPlan('2026-12-04');
        $completed = $this->createPlan('2026-12-02', ReadingPlanStatus::Completed);
        $expired = $this->createPlan('2026-11-01', ReadingPlanStatus::Expired);

        $this->runBatch();

        $this->assertSame(ReadingPlanStatus::Expired, $yesterday->fresh()->status);
        $this->assertSame(ReadingPlanStatus::Expired, $longAgo->fresh()->status);
        $this->assertSame(ReadingPlanStatus::InProgress, $today->fresh()->status);
        $this->assertSame(ReadingPlanStatus::InProgress, $tomorrow->fresh()->status);
        $this->assertSame(ReadingPlanStatus::Completed, $completed->fresh()->status);
        $this->assertSame(ReadingPlanStatus::Expired, $expired->fresh()->status);
    }

    public function test_reminders_are_sent_only_for_plans_due_in_three_days_today_or_three_days_ago(): void
    {
        $inProgress = collect(['2026-11-29', '2026-11-30', '2026-12-01', '2026-12-03', '2026-12-05', '2026-12-06', '2026-12-07', '2026-12-10'])
            ->mapWithKeys(fn (string $date): array => [$date => $this->createPlan($date)]);
        collect(['2026-11-30', '2026-12-03', '2026-12-06'])
            ->each(fn (string $date) => $this->createPlan($date, ReadingPlanStatus::Completed));

        $this->runBatch();

        $this->assertEquals([
            $inProgress['2026-11-30']->id => 'three_days_after',
            $inProgress['2026-12-03']->id => 'on_due_date',
            $inProgress['2026-12-06']->id => 'three_days_before',
        ], $this->sentTimings());
    }

    public function test_three_days_after_reminder_is_sent_for_an_already_expired_plan(): void
    {
        $plan = $this->createPlan('2026-11-30', ReadingPlanStatus::Expired);

        $this->runBatch();

        $this->assertSame([$plan->id => 'three_days_after'], $this->sentTimings());
    }

    public function test_reminder_has_the_decided_title_and_body(): void
    {
        $before = $this->createPlan('2026-12-06', book: '本A');
        $due = $this->createPlan('2026-12-03', book: '本B');
        $after = $this->createPlan('2026-11-30', book: '本C');

        $this->runBatch();

        $this->assertEquals([
            'reading_plan_id' => $before->id,
            'timing' => 'three_days_before',
            'target_date' => '2026-12-06',
            'title' => '読了期日の3日前です',
            'body' => '「本A」の読了期日（2026-12-06）まで、あと3日です。',
        ], $before->user->notifications()->sole()->data);
        $this->assertEquals([
            'reading_plan_id' => $due->id,
            'timing' => 'on_due_date',
            'target_date' => '2026-12-03',
            'title' => '今日が読了期日です',
            'body' => '「本B」の読了期日は今日（2026-12-03）です。',
        ], $due->user->notifications()->sole()->data);
        $this->assertEquals([
            'reading_plan_id' => $after->id,
            'timing' => 'three_days_after',
            'target_date' => '2026-11-30',
            'title' => '読了期日を3日過ぎました',
            'body' => '「本C」の読了期日（2026-11-30）を3日過ぎました。期日を見直して、読書を続けませんか。',
        ], $after->user->notifications()->sole()->data);
    }

    public function test_reminder_goes_only_to_the_planner(): void
    {
        $planner = User::factory()->create();
        $other = User::factory()->create();
        ReadingPlan::factory()->create(['user_id' => $planner->id, 'target_date' => '2026-12-03']);

        $this->runBatch();

        $this->assertSame(1, $planner->unreadNotifications()->count());
        $this->assertSame(0, $other->notifications()->count());
    }

    public function test_running_again_does_not_add_reminders_even_after_they_are_read(): void
    {
        $this->createPlan('2026-12-06');
        $this->createPlan('2026-12-03');
        $this->createPlan('2026-11-30');
        $this->runBatch();
        DatabaseNotification::query()->first()->markAsRead();

        $this->artisan('reading-plans:daily')
            ->expectsOutput('期限切れにした計画: 0件、出した通知: 0件')
            ->assertSuccessful();

        $this->assertDatabaseCount('notifications', 3);
    }

    public function test_changing_the_target_date_allows_the_same_kind_of_reminder_again(): void
    {
        $plan = $this->createPlan('2026-12-06');
        $this->runBatch();

        $this->travelTo(Carbon::parse('2026-12-04 00:00:00'));
        $plan->reschedule('2026-12-07');
        $this->runBatch();

        $this->assertSame(
            ['2026-12-06', '2026-12-07'],
            DatabaseNotification::all()->pluck('data.target_date')->sort()->values()->all(),
        );
    }

    public function test_reminder_stores_the_plan_id_in_its_own_column(): void
    {
        $plan = $this->createPlan('2026-12-03');

        $this->runBatch();

        $this->assertDatabaseHas('notifications', ['reading_plan_id' => $plan->id]);
    }

    public function test_deleting_a_plan_deletes_only_its_reminders(): void
    {
        $plan = $this->createPlan('2026-12-03');
        $keep = $this->createPlan('2026-12-06');
        $this->runBatch();

        $plan->delete();

        $this->assertSame([$keep->id => 'three_days_before'], $this->sentTimings());
    }

    public function test_reminder_stays_unchanged_after_the_plan_is_completed_or_rescheduled(): void
    {
        $completed = $this->createPlan('2026-12-03');
        $rescheduled = $this->createPlan('2026-12-06');
        $this->runBatch();
        $data = DatabaseNotification::orderBy('data->reading_plan_id')->get()->pluck('data')->all();

        $completed->complete();
        $rescheduled->reschedule('2026-12-20');

        $this->assertSame($data, DatabaseNotification::orderBy('data->reading_plan_id')->get()->pluck('data')->all());
    }

    public function test_command_reports_the_counts(): void
    {
        $this->createPlan('2026-11-30');
        $this->createPlan('2026-12-03');

        $this->artisan('reading-plans:daily')
            ->expectsOutput('期限切れにした計画: 1件、出した通知: 2件')
            ->assertSuccessful();
    }

    public function test_a_failure_rolls_back_everything_and_running_again_completes_it(): void
    {
        $overdue = $this->createPlan('2026-11-30');
        $this->createPlan('2026-12-03');
        $this->createPlan('2026-12-06');
        // 2 件目の通知を出すところで失敗させる
        $sending = 0;
        Event::listen(NotificationSending::class, function () use (&$sending): void {
            if (++$sending === 2) {
                throw new RuntimeException('通知の保存に失敗');
            }
        });

        $this->assertThrows(
            fn () => $this->artisan('reading-plans:daily')->run(),
            RuntimeException::class,
            '通知の保存に失敗',
        );

        $this->assertSame(ReadingPlanStatus::InProgress, $overdue->fresh()->status);
        $this->assertDatabaseCount('notifications', 0);

        Event::forget(NotificationSending::class);
        $this->runBatch();

        $this->assertSame(ReadingPlanStatus::Expired, $overdue->fresh()->status);
        $this->assertDatabaseCount('notifications', 3);
    }

    public function test_command_is_scheduled_daily_at_20_without_overlapping(): void
    {
        $event = collect($this->app->make(Schedule::class)->events())
            ->sole(fn (ScheduledEvent $event): bool => str_contains($event->command, 'reading-plans:daily'));

        $this->assertSame('0 20 * * *', $event->expression);
        $this->assertTrue($event->withoutOverlapping);
        $this->assertSame(60, $event->expiresAt);
    }

    public function test_seeded_plans_end_up_as_the_acceptance_criteria_describe(): void
    {
        $this->seed();
        $yamada = User::where('email', 'yamada@example.com')->sole();
        $suzuki = User::where('email', 'suzuki@example.com')->sole();
        // 受け入れ条件 19 節の ID 1〜6 の順
        $plans = ReadingPlan::orderBy('id')->get();

        $this->runBatch();

        $this->assertSame(
            ['in_progress', 'in_progress', 'expired', 'in_progress', 'completed', 'in_progress'],
            $plans->map(fn (ReadingPlan $plan): string => $plan->fresh()->status->value)->all(),
        );
        $this->assertEquals([
            $plans[0]->id => 'three_days_before',
            $plans[1]->id => 'on_due_date',
            $plans[2]->id => 'three_days_after',
        ], $this->sentTimings());
        $this->assertSame(3, $yamada->notifications()->count());

        // AC-17-5：鈴木花子が期日 3 日後の計画を作って、もう一度実行する
        $bookWithoutPlan = Book::whereNotIn('id', $plans->pluck('book_id'))->firstOrFail();
        $suzuki->readingPlans()->create(['book_id' => $bookWithoutPlan->id, 'target_date' => '2026-12-06']);
        $this->runBatch();

        $this->assertSame(1, $suzuki->notifications()->count());
        $this->assertSame(3, $yamada->notifications()->count());
    }

    /**
     * 期日と状態を指定して、読書計画を作る（計画者と書籍は、計画ごとに別）。
     *
     * @param  string  $targetDate  期日
     * @param  ReadingPlanStatus  $status  状態
     * @param  ?string  $book  書籍のタイトル
     * @return ReadingPlan 作った読書計画
     */
    private function createPlan(
        string $targetDate,
        ReadingPlanStatus $status = ReadingPlanStatus::InProgress,
        ?string $book = null,
    ): ReadingPlan {
        return ReadingPlan::factory()->create([
            'book_id' => Book::factory()->create($book === null ? [] : ['title' => $book])->id,
            'target_date' => $targetDate,
            'status' => $status,
        ]);
    }

    /**
     * 日次バッチのコマンドを実行する。
     */
    private function runBatch(): void
    {
        $this->artisan('reading-plans:daily')->assertSuccessful()->run();
    }

    /**
     * 出ている通知を、読書計画の ID と種類の組にする。
     *
     * @return array<int, string> 読書計画の ID => 通知の種類
     */
    private function sentTimings(): array
    {
        return DatabaseNotification::all()
            ->mapWithKeys(fn (DatabaseNotification $notification): array => [
                $notification->data['reading_plan_id'] => $notification->data['timing'],
            ])
            ->all();
    }
}
