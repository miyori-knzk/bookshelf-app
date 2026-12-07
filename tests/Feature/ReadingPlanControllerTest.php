<?php

namespace Tests\Feature;

use App\Enums\ReadingPlanStatus;
use App\Models\Book;
use App\Models\ReadingPlan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * 読書計画の一覧・作成・編集・削除・読了（F-28〜F-32、`docs/test-viewpoints.md` 17 節）。
 */
class ReadingPlanControllerTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::parse('2026-12-03 10:00:00'));
        $this->user = User::factory()->create();
    }

    public function test_guest_is_redirected_to_login_and_nothing_changes(): void
    {
        $plan = ReadingPlan::factory()->create();

        $this->get(route('reading-plans.index'))->assertRedirect(route('login'));
        $this->get(route('reading-plans.create'))->assertRedirect(route('login'));
        $this->post(route('reading-plans.store'), $this->input())->assertRedirect(route('login'));
        $this->get(route('reading-plans.edit', $plan))->assertRedirect(route('login'));
        $this->put(route('reading-plans.update', $plan), ['target_date' => '2027-01-01'])->assertRedirect(route('login'));
        $this->delete(route('reading-plans.destroy', $plan))->assertRedirect(route('login'));
        $this->post(route('reading-plans.complete', $plan))->assertRedirect(route('login'));

        $this->assertDatabaseCount('reading_plans', 1);
        $this->assertSame(ReadingPlanStatus::InProgress, $plan->fresh()->status);
    }

    public function test_index_shows_only_own_plans(): void
    {
        $mine = $this->createPlan();
        ReadingPlan::factory()->create(['book_id' => Book::factory()->create(['title' => '他人の本'])->id]);

        $this->actingAs($this->user)->get(route('reading-plans.index'))
            ->assertOk()
            ->assertSee($mine->book->title)
            ->assertSee('2026-12-10')
            ->assertSee('進行中')
            ->assertSee('bg-blue-100 text-blue-800', false)
            ->assertDontSee('他人の本')
            ->assertViewHas('readingPlans', fn ($plans): bool => $plans->pluck('id')->all() === [$mine->id]);
    }

    public function test_index_shows_message_when_there_is_no_plan(): void
    {
        $this->actingAs($this->user)->get(route('reading-plans.index'))
            ->assertOk()
            ->assertSee('該当する読書計画はありません。');
    }

    public function test_index_orders_by_status_then_target_date_then_id(): void
    {
        $completed = $this->createPlan(['status' => ReadingPlanStatus::Completed, 'target_date' => '2026-11-01']);
        $laterInProgress = $this->createPlan(['target_date' => '2026-12-20']);
        $expired = $this->createPlan(['status' => ReadingPlanStatus::Expired, 'target_date' => '2026-11-30']);
        $soonInProgress = $this->createPlan(['target_date' => '2026-12-05']);
        $sameDateInProgress = $this->createPlan(['target_date' => '2026-12-05']);

        $this->actingAs($this->user)->get(route('reading-plans.index'))
            ->assertViewHas('readingPlans', fn ($plans): bool => $plans->pluck('id')->all() === [
                $soonInProgress->id,
                $sameDateInProgress->id,
                $laterInProgress->id,
                $expired->id,
                $completed->id,
            ]);
    }

    /**
     * @dataProvider statusProvider
     */
    public function test_index_filters_by_status_and_keeps_the_selection(string $status): void
    {
        $plans = collect([
            'in_progress' => $this->createPlan(),
            'expired' => $this->createPlan(['status' => ReadingPlanStatus::Expired]),
            'completed' => $this->createPlan(['status' => ReadingPlanStatus::Completed]),
        ]);

        $this->actingAs($this->user)->get(route('reading-plans.index', ['status' => $status]))
            ->assertOk()
            ->assertViewHas('currentStatus', $status)
            ->assertViewHas('readingPlans', fn ($shown): bool => $shown->pluck('id')->all() === [$plans[$status]->id])
            ->assertSee('value="' . $status . '" selected', false);
    }

    /**
     * 状態の値。
     *
     * @return array<string, array{string}> ケース名と状態の値
     */
    public static function statusProvider(): array
    {
        return ['進行中' => ['in_progress'], '期限切れ' => ['expired'], '読了' => ['completed']];
    }

    /**
     * @dataProvider invalidStatusQueryProvider
     */
    public function test_index_ignores_invalid_status(string $query): void
    {
        $this->createPlan();
        $this->createPlan(['status' => ReadingPlanStatus::Completed]);

        $this->actingAs($this->user)->get('/reading-plans?' . $query)
            ->assertOk()
            ->assertViewHas('currentStatus', null)
            ->assertViewHas('readingPlans', fn ($plans): bool => $plans->count() === 2);
    }

    /**
     * ルールに合わない条件。
     *
     * @return array<string, array{string}> ケース名とクエリ文字列
     */
    public static function invalidStatusQueryProvider(): array
    {
        return ['知らない値' => ['status=unknown'], '配列' => ['status[]=completed'], '空（すべて）' => ['status=']];
    }

    public function test_index_query_count_does_not_grow_with_plan_count(): void
    {
        $this->createPlan();
        $one = $this->countIndexQueries();

        $this->createPlan();
        $this->createPlan();

        $this->assertSame($one, $this->countIndexQueries());
    }

    public function test_create_lists_all_books_by_title_then_newer_id(): void
    {
        $second = Book::factory()->create(['title' => 'B の本']);
        $olderSame = Book::factory()->create(['title' => 'A の本']);
        $newerSame = Book::factory()->create(['title' => 'A の本']);
        ReadingPlan::factory()->create(['user_id' => $this->user->id, 'book_id' => $second->id]);

        $this->actingAs($this->user)->get(route('reading-plans.create'))
            ->assertOk()
            ->assertSee('B の本（' . $second->author . '）')
            ->assertViewHas('books', fn ($books): bool => $books->pluck('id')->all() === [
                $newerSame->id,
                $olderSame->id,
                $second->id,
            ]);
    }

    public function test_store_creates_own_in_progress_plan(): void
    {
        $book = Book::factory()->create();
        $other = User::factory()->create();

        $this->actingAs($this->user)
            ->post(route('reading-plans.store'), [
                'book_id' => $book->id,
                'target_date' => '2026-12-31',
                'user_id' => $other->id,
                'status' => 'completed',
            ])
            ->assertRedirect(route('reading-plans.index'))
            ->assertSessionHas('success', '読書計画を登録しました。');

        $plan = ReadingPlan::sole();
        $this->assertSame($this->user->id, $plan->user_id);
        $this->assertSame($book->id, $plan->book_id);
        $this->assertSame('2026-12-31', $plan->target_date->format('Y-m-d'));
        $this->assertSame(ReadingPlanStatus::InProgress, $plan->status);
        $this->assertNull($plan->completed_at);
    }

    /**
     * @dataProvider invalidBookProvider
     */
    public function test_store_rejects_invalid_book(mixed $bookId, string $message): void
    {
        $this->actingAs($this->user)
            ->from(route('reading-plans.create'))
            ->post(route('reading-plans.store'), ['book_id' => $bookId, 'target_date' => '2026-12-31'])
            ->assertRedirect(route('reading-plans.create'))
            ->assertSessionHasErrors(['book_id' => $message]);

        $this->assertDatabaseCount('reading_plans', 0);
    }

    /**
     * 書籍の入力の誤り。
     *
     * @return array<string, array{mixed, string}> ケース名と、入力値・エラーメッセージ
     */
    public static function invalidBookProvider(): array
    {
        return [
            '空' => ['', '書籍は必須です。'],
            '存在しない ID' => [9999, '選択された書籍は存在しません。'],
            '整数でない' => ['abc', '選択された書籍は存在しません。'],
            '配列' => [[1], '選択された書籍は存在しません。'],
        ];
    }

    /**
     * @dataProvider invalidTargetDateProvider
     */
    public function test_store_and_update_reject_invalid_target_date(string $date, string $message): void
    {
        $plan = $this->createPlan();

        $this->actingAs($this->user)
            ->post(route('reading-plans.store'), ['book_id' => Book::factory()->create()->id, 'target_date' => $date])
            ->assertSessionHasErrors(['target_date' => $message]);

        $this->actingAs($this->user)
            ->from(route('reading-plans.edit', $plan))
            ->put(route('reading-plans.update', $plan), ['target_date' => $date])
            ->assertRedirect(route('reading-plans.edit', $plan))
            ->assertSessionHasErrors(['target_date' => $message]);

        $this->assertDatabaseCount('reading_plans', 1);
        $this->assertSame('2026-12-10', $plan->fresh()->target_date->format('Y-m-d'));
    }

    /**
     * 期日の入力の誤り（今日は 2026-12-03）。
     *
     * @return array<string, array{string, string}> ケース名と、入力値・エラーメッセージ
     */
    public static function invalidTargetDateProvider(): array
    {
        return [
            '空' => ['', '期日は必須です。'],
            '存在しない日付' => ['2027-02-30', '期日は正しい日付で入力してください。'],
            '形が違う' => ['2027/01/01', '期日は正しい日付で入力してください。'],
            '昨日' => ['2026-12-02', '期日は今日以降の日付を入力してください。'],
        ];
    }

    public function test_store_and_update_accept_today(): void
    {
        $book = Book::factory()->create();

        $this->actingAs($this->user)
            ->post(route('reading-plans.store'), ['book_id' => $book->id, 'target_date' => '2026-12-03'])
            ->assertSessionHasNoErrors();

        $plan = ReadingPlan::sole();

        $this->actingAs($this->user)
            ->put(route('reading-plans.update', $plan), ['target_date' => '2026-12-03'])
            ->assertSessionHasNoErrors();
    }

    public function test_store_rejects_second_plan_while_one_is_in_progress(): void
    {
        $plan = $this->createPlan();

        $this->actingAs($this->user)
            ->post(route('reading-plans.store'), ['book_id' => $plan->book_id, 'target_date' => '2026-12-31'])
            ->assertSessionHasErrors(['book_id' => 'この書籍には進行中の読書計画があります。']);

        $this->assertDatabaseCount('reading_plans', 1);
    }

    /**
     * @dataProvider notInProgressStatusProvider
     */
    public function test_store_allows_a_book_whose_plan_is_not_in_progress(string $status): void
    {
        $plan = $this->createPlan(['status' => ReadingPlanStatus::from($status)]);

        $this->actingAs($this->user)
            ->post(route('reading-plans.store'), ['book_id' => $plan->book_id, 'target_date' => '2026-12-31'])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('reading_plans', 2);
    }

    /**
     * 進行中でない状態。
     *
     * @return array<string, array{string}> ケース名と状態の値
     */
    public static function notInProgressStatusProvider(): array
    {
        return ['期限切れ' => ['expired'], '読了' => ['completed']];
    }

    public function test_store_allows_a_book_that_only_another_user_has_planned(): void
    {
        $plan = ReadingPlan::factory()->create();

        $this->actingAs($this->user)
            ->post(route('reading-plans.store'), ['book_id' => $plan->book_id, 'target_date' => '2026-12-31'])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('reading_plans', 2);
    }

    public function test_edit_shows_book_status_and_current_target_date(): void
    {
        $plan = $this->createPlan();

        $this->actingAs($this->user)->get(route('reading-plans.edit', $plan))
            ->assertOk()
            ->assertSee($plan->book->title)
            ->assertSee('進行中')
            ->assertSee('value="2026-12-10"', false);
    }

    public function test_update_changes_only_the_target_date(): void
    {
        $plan = $this->createPlan();
        $otherBook = Book::factory()->create();

        $this->actingAs($this->user)
            ->put(route('reading-plans.update', $plan), ['target_date' => '2027-01-15', 'book_id' => $otherBook->id])
            ->assertRedirect(route('reading-plans.index'))
            ->assertSessionHas('success', '読書計画を更新しました。');

        $updated = $plan->fresh();
        $this->assertSame('2027-01-15', $updated->target_date->format('Y-m-d'));
        $this->assertSame($plan->book_id, $updated->book_id);
        $this->assertSame(ReadingPlanStatus::InProgress, $updated->status);
    }

    public function test_update_returns_expired_plan_to_in_progress(): void
    {
        $plan = ReadingPlan::factory()->expired()->create(['user_id' => $this->user->id]);

        $this->actingAs($this->user)
            ->put(route('reading-plans.update', $plan), ['target_date' => '2026-12-31'])
            ->assertSessionHasNoErrors();

        $this->assertSame(ReadingPlanStatus::InProgress, $plan->fresh()->status);
    }

    public function test_update_cannot_return_expired_plan_while_another_is_in_progress(): void
    {
        $expired = ReadingPlan::factory()->expired()->create(['user_id' => $this->user->id]);
        $this->createPlan(['book_id' => $expired->book_id]);

        $this->actingAs($this->user)
            ->from(route('reading-plans.edit', $expired))
            ->put(route('reading-plans.update', $expired), ['target_date' => '2026-12-31'])
            ->assertRedirect(route('reading-plans.edit', $expired))
            ->assertSessionHasErrors(['target_date' => 'この書籍には進行中の読書計画があるため、期日を更新できません。']);

        $unchanged = $expired->fresh();
        $this->assertSame(ReadingPlanStatus::Expired, $unchanged->status);
        $this->assertSame($expired->target_date->format('Y-m-d'), $unchanged->target_date->format('Y-m-d'));

        $this->actingAs($this->user)->post(route('reading-plans.complete', $expired))
            ->assertSessionHas('success', '読書計画を読了にしました。');
    }

    public function test_update_returns_expired_plan_when_only_others_are_in_progress(): void
    {
        $expired = ReadingPlan::factory()->expired()->create(['user_id' => $this->user->id]);
        ReadingPlan::factory()->create(['book_id' => $expired->book_id]);
        $this->createPlan();

        $this->actingAs($this->user)
            ->put(route('reading-plans.update', $expired), ['target_date' => '2026-12-31'])
            ->assertSessionHasNoErrors();

        $this->assertSame(ReadingPlanStatus::InProgress, $expired->fresh()->status);
    }

    /**
     * 同時の送信はテストで再現できないため、順番に処理する指定がルートに付いていることを確かめる（Q-120）。
     */
    public function test_store_and_update_routes_block_concurrent_requests_of_the_same_session(): void
    {
        $this->assertNotNull(Route::getRoutes()->getByName('reading-plans.store')->locksFor());
        $this->assertNotNull(Route::getRoutes()->getByName('reading-plans.update')->locksFor());
    }

    /**
     * @dataProvider unfinishedStatusProvider
     */
    public function test_complete_marks_the_plan_completed_now(string $status): void
    {
        $plan = $this->createPlan(['status' => ReadingPlanStatus::from($status)]);

        $this->actingAs($this->user)->post(route('reading-plans.complete', $plan))
            ->assertSessionHas('success', '読書計画を読了にしました。');

        $completed = $plan->fresh();
        $this->assertSame(ReadingPlanStatus::Completed, $completed->status);
        $this->assertSame('2026-12-03 10:00:00', $completed->completed_at->format('Y-m-d H:i:s'));
    }

    /**
     * 読了していない状態。
     *
     * @return array<string, array{string}> ケース名と状態の値
     */
    public static function unfinishedStatusProvider(): array
    {
        return ['進行中' => ['in_progress'], '期限切れ' => ['expired']];
    }

    /**
     * @dataProvider statusProvider
     */
    public function test_destroy_deletes_a_plan_in_any_status(string $status): void
    {
        $plan = $this->createPlan(['status' => ReadingPlanStatus::from($status)]);
        $keep = $this->createPlan();

        $this->actingAs($this->user)->delete(route('reading-plans.destroy', $plan))
            ->assertSessionHas('success', '読書計画を削除しました。');

        $this->assertDatabaseMissing('reading_plans', ['id' => $plan->id]);
        $this->assertDatabaseHas('reading_plans', ['id' => $keep->id]);
        $this->assertDatabaseHas('books', ['id' => $plan->book_id]);
    }

    public function test_complete_and_destroy_return_to_the_filtered_list(): void
    {
        $filtered = route('reading-plans.index', ['status' => 'in_progress']);

        $this->actingAs($this->user)->from($filtered)
            ->post(route('reading-plans.complete', $this->createPlan()))
            ->assertRedirect($filtered);

        $this->actingAs($this->user)->from($filtered)
            ->delete(route('reading-plans.destroy', $this->createPlan()))
            ->assertRedirect($filtered);
    }

    public function test_complete_returns_to_the_list_without_referer(): void
    {
        $this->actingAs($this->user)->post(route('reading-plans.complete', $this->createPlan()))
            ->assertRedirect(route('reading-plans.index'));
    }

    public function test_destroy_returns_to_the_list_without_referer(): void
    {
        $this->actingAs($this->user)->delete(route('reading-plans.destroy', $this->createPlan()))
            ->assertRedirect(route('reading-plans.index'));
    }

    public function test_other_users_plan_is_forbidden_and_unchanged(): void
    {
        $plan = ReadingPlan::factory()->create();
        $this->actingAs($this->user);

        $this->get(route('reading-plans.edit', $plan))->assertForbidden();
        $this->put(route('reading-plans.update', $plan), ['target_date' => '2027-01-01'])->assertForbidden();
        $this->post(route('reading-plans.complete', $plan))->assertForbidden();
        $this->delete(route('reading-plans.destroy', $plan))->assertForbidden();

        $unchanged = $plan->fresh();
        $this->assertSame('2026-12-10', $unchanged->target_date->format('Y-m-d'));
        $this->assertSame(ReadingPlanStatus::InProgress, $unchanged->status);
    }

    public function test_completed_plan_cannot_be_edited_updated_or_completed_again(): void
    {
        $plan = ReadingPlan::factory()->completed()->create(['user_id' => $this->user->id]);
        $this->travel(1)->days();
        $this->actingAs($this->user);

        $this->get(route('reading-plans.edit', $plan))->assertForbidden();
        $this->put(route('reading-plans.update', $plan), ['target_date' => '2027-01-01'])->assertForbidden();
        $this->post(route('reading-plans.complete', $plan))->assertForbidden();

        $unchanged = $plan->fresh();
        $this->assertSame(ReadingPlanStatus::Completed, $unchanged->status);
        $this->assertSame('2026-12-03', $unchanged->completed_at->format('Y-m-d'));
        $this->assertSame($plan->target_date->format('Y-m-d'), $unchanged->target_date->format('Y-m-d'));
    }

    public function test_invalid_input_to_other_users_plan_is_a_validation_error(): void
    {
        $plan = ReadingPlan::factory()->create();

        $this->actingAs($this->user)
            ->put(route('reading-plans.update', $plan), ['target_date' => ''])
            ->assertSessionHasErrors('target_date');

        $this->assertSame('2026-12-10', $plan->fresh()->target_date->format('Y-m-d'));
    }

    public function test_missing_plan_returns_404(): void
    {
        $this->actingAs($this->user);

        $this->get(route('reading-plans.edit', 9999))->assertNotFound();
        $this->delete(route('reading-plans.destroy', 9999))->assertNotFound();
        $this->post(route('reading-plans.complete', 9999))->assertNotFound();
    }

    /**
     * ログイン中のユーザーの読書計画を作る。
     *
     * @param  array<string, mixed>  $attributes  上書きする属性
     * @return ReadingPlan 作った読書計画
     */
    private function createPlan(array $attributes = []): ReadingPlan
    {
        return ReadingPlan::factory()->create(['user_id' => $this->user->id, ...$attributes]);
    }

    /**
     * 作成の入力値。
     *
     * @return array<string, mixed> 書籍と期日
     */
    private function input(): array
    {
        return ['book_id' => Book::query()->value('id'), 'target_date' => '2026-12-31'];
    }

    /**
     * 一覧を 1 回開いたときに実行する SQL の数を数える。
     *
     * @return int SQL の数
     */
    private function countIndexQueries(): int
    {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->actingAs($this->user->fresh())->get(route('reading-plans.index'))->assertOk();
        $count = count(DB::getQueryLog());
        DB::disableQueryLog();

        return $count;
    }
}
