<?php

namespace Tests\Feature;

use App\Enums\ReminderTiming;
use App\Models\Book;
use App\Models\ReadingPlan;
use App\Models\User;
use App\Notifications\ReadingPlanReminder;
use App\Services\ReadingPlanDailyBatch;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Notifications\Events\NotificationSending;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * 通知の一覧と既読化（F-34・F-35、`docs/test-viewpoints.md` 18 節）。
 */
class NotificationControllerTest extends TestCase
{
    use RefreshDatabase;

    /** ナビゲーションのベルに付く、未読件数の部品（クラス名の末尾） */
    private const BADGE = 'bg-red-600 rounded-full">';

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::parse('2026-12-03 10:00:00'));
        $this->user = User::factory()->create();
    }

    public function test_guest_is_redirected_to_login_and_nothing_changes(): void
    {
        $notification = $this->createNotification($this->user);

        $this->get(route('notifications.index'))->assertRedirect(route('login'));
        $this->post(route('notifications.read', $notification->id))->assertRedirect(route('login'));

        $this->assertNull($notification->fresh()->read_at);
    }

    public function test_index_shows_message_and_no_badge_when_there_is_no_notification(): void
    {
        $this->actingAs($this->user)->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('通知はありません。')
            ->assertDontSee(self::BADGE, false);
    }

    public function test_index_shows_a_reminder_with_its_title_body_and_read_button(): void
    {
        $plan = ReadingPlan::factory()->create([
            'user_id' => $this->user->id,
            'book_id' => Book::factory()->create(['title' => '通知の本'])->id,
            'target_date' => '2026-12-03',
        ]);
        $this->user->notify(new ReadingPlanReminder($plan, ReminderTiming::OnDueDate));
        $notification = $this->user->notifications()->sole();

        $this->actingAs($this->user)->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('未読')
            ->assertSee('今日が読了期日です')
            ->assertSee('「通知の本」の読了期日は今日（2026-12-03）です。')
            ->assertSee('bg-yellow-500', false)
            ->assertSee('既読にする')
            ->assertSee('action="' . route('notifications.read', $notification->id) . '"', false)
            ->assertSee(self::BADGE . '1</span>', false);
    }

    public function test_index_shows_only_own_notifications(): void
    {
        $mine = $this->createNotification($this->user);
        $this->createNotification(User::factory()->create(), ['title' => '他人の通知']);

        $this->actingAs($this->user)->get(route('notifications.index'))
            ->assertDontSee('他人の通知')
            ->assertSee(self::BADGE . '1</span>', false)
            ->assertViewHas('notifications', fn ($notifications): bool => $notifications->pluck('id')->all() === [$mine->id]);
    }

    public function test_index_shows_unread_notifications_newest_first_then_by_target_date_and_id(): void
    {
        $old = $this->createNotification($this->user, ['target_date' => '2026-12-01'], '2026-12-01 00:00:00');
        $lateSmallId = $this->createNotification($this->user, ['target_date' => '2026-12-05'], '2026-12-02 00:00:00', '22222222-0000-0000-0000-000000000000');
        $early = $this->createNotification($this->user, ['target_date' => '2026-12-04'], '2026-12-02 00:00:00', '11111111-0000-0000-0000-000000000000');
        $lateLargeId = $this->createNotification($this->user, ['target_date' => '2026-12-05'], '2026-12-02 00:00:00', '33333333-0000-0000-0000-000000000000');

        $this->assertListOrder([$early, $lateLargeId, $lateSmallId, $old]);
    }

    public function test_index_shows_read_notifications_below_unread_ones_in_the_order_they_were_read(): void
    {
        $readLast = $this->createNotification($this->user, ['target_date' => '2026-12-09'], '2026-11-01 00:00:00', readAt: '2026-12-03 09:00:00');
        $sameReadOlder = $this->createNotification($this->user, ['target_date' => '2026-12-01'], '2026-12-01 00:00:00', readAt: '2026-12-02 12:00:00');
        $sameReadLateTarget = $this->createNotification($this->user, ['target_date' => '2026-12-05'], '2026-12-02 00:00:00', readAt: '2026-12-02 12:00:00');
        $sameReadEarlyTarget = $this->createNotification($this->user, ['target_date' => '2026-12-04'], '2026-12-02 00:00:00', readAt: '2026-12-02 12:00:00');
        $unread = $this->createNotification($this->user, ['target_date' => '2026-12-31'], '2026-10-01 00:00:00');

        $this->assertListOrder([$unread, $readLast, $sameReadEarlyTarget, $sameReadLateTarget, $sameReadOlder]);
    }

    public function test_notification_moves_to_the_top_of_the_read_ones_when_read(): void
    {
        $alreadyRead = $this->createNotification($this->user, createdAt: '2026-12-03 00:00:00', readAt: '2026-12-03 09:00:00');
        $target = $this->createNotification($this->user, createdAt: '2026-12-02 00:00:00');
        $unread = $this->createNotification($this->user, createdAt: '2026-12-01 00:00:00');
        $this->assertListOrder([$target, $unread, $alreadyRead]);

        $this->post(route('notifications.read', $target->id));

        $this->assertListOrder([$unread, $target, $alreadyRead]);
    }

    public function test_index_shows_notifications_of_one_batch_by_target_date_even_across_seconds(): void
    {
        collect(['2026-12-06', '2026-12-03', '2026-11-30'])->each(fn (string $date) => ReadingPlan::factory()->create([
            'user_id' => $this->user->id,
            'target_date' => $date,
        ]));
        // 通知を 1 件作るたびに、時計を 1 秒進める
        Event::listen(NotificationSending::class, function (): void {
            $this->travel(1)->seconds();
        });

        app(ReadingPlanDailyBatch::class)->run();

        $this->actingAs($this->user)->get(route('notifications.index'))
            ->assertViewHas('notifications', fn ($notifications): bool => $notifications->pluck('data.target_date')->all() === [
                '2026-11-30',
                '2026-12-03',
                '2026-12-06',
            ] && $notifications->pluck('created_at')->unique()->count() === 3);
    }

    public function test_read_marks_only_that_notification_and_returns_to_the_list(): void
    {
        $target = $this->createNotification($this->user);
        $other = $this->createNotification($this->user);

        $this->actingAs($this->user)->post(route('notifications.read', $target->id))
            ->assertRedirect(route('notifications.index'))
            ->assertSessionHas('success', '通知を既読にしました。');

        $this->assertSame('2026-12-03 10:00:00', $target->fresh()->read_at->format('Y-m-d H:i:s'));
        $this->assertNull($other->fresh()->read_at);
        $this->get(route('notifications.index'))
            ->assertSee('通知を既読にしました。')
            ->assertDontSee('action="' . route('notifications.read', $target->id) . '"', false)
            ->assertSee('action="' . route('notifications.read', $other->id) . '"', false)
            ->assertSee(self::BADGE . '1</span>', false);
    }

    public function test_reading_a_read_notification_again_keeps_the_read_time(): void
    {
        $notification = $this->createNotification($this->user);
        $this->actingAs($this->user)->post(route('notifications.read', $notification->id));

        $this->travelTo(Carbon::parse('2026-12-04 10:00:00'));
        $this->post(route('notifications.read', $notification->id))
            ->assertRedirect(route('notifications.index'))
            ->assertSessionHas('success', '通知を既読にしました。');

        $this->assertSame('2026-12-03 10:00:00', $notification->fresh()->read_at->format('Y-m-d H:i:s'));
    }

    public function test_reading_another_users_notification_is_forbidden(): void
    {
        $notification = $this->createNotification(User::factory()->create());

        $this->actingAs($this->user)->post(route('notifications.read', $notification->id))->assertForbidden();

        $this->assertNull($notification->fresh()->read_at);
    }

    public function test_reading_a_missing_notification_is_not_found(): void
    {
        $this->actingAs($this->user)->post(route('notifications.read', Str::uuid()->toString()))->assertNotFound();
        $this->actingAs($this->user)->post(route('notifications.read', '1'))->assertNotFound();
    }

    /**
     * 通知一覧に、通知がこの順で渡ることを確かめる。
     *
     * @param  array<int, DatabaseNotification>  $expected  上から順の通知
     */
    private function assertListOrder(array $expected): void
    {
        $this->actingAs($this->user)->get(route('notifications.index'))
            ->assertViewHas('notifications', fn ($notifications): bool => $notifications->pluck('id')->all() === collect($expected)->pluck('id')->all());
    }

    /**
     * 利用者あての通知を作る。
     *
     * @param  User  $recipient  受信者
     * @param  array<string, string>  $data  通知の内容
     * @param  string  $createdAt  通知の日時
     * @param  ?string  $id  通知の ID。省くとランダム
     * @param  ?string  $readAt  既読にした日時。省くと未読
     * @return DatabaseNotification 作った通知
     */
    private function createNotification(
        User $recipient,
        array $data = ['title' => '件名', 'body' => '本文'],
        string $createdAt = '2026-12-03 00:00:00',
        ?string $id = null,
        ?string $readAt = null,
    ): DatabaseNotification {
        $this->travelTo(Carbon::parse($createdAt));
        $notification = $recipient->notifications()->create([
            'id' => $id ?? Str::uuid()->toString(),
            'type' => ReadingPlanReminder::class,
            'data' => $data,
            'read_at' => $readAt,
        ]);
        $this->travelTo(Carbon::parse('2026-12-03 10:00:00'));

        return $notification;
    }
}
