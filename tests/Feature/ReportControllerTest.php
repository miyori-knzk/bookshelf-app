<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Genre;
use App\Models\ReadingPlan;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * マイ読書レポート（F-36、`docs/test-viewpoints.md` 19 節）。
 */
class ReportControllerTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
    }

    /**
     * ジャンルを付けた書籍を作る。ジャンルが無ければ作る。
     *
     * @param  array<int, string>  $genreNames  付けるジャンルの名前
     * @param  array<string, mixed>  $attributes  書籍の項目
     * @return Book 作った書籍
     */
    private function createBook(array $genreNames, array $attributes = []): Book
    {
        $book = Book::factory()->create($attributes);
        $book->genres()->attach(
            collect($genreNames)->map(fn (string $name): int => Genre::firstOrCreate(['name' => $name])->id),
        );

        return $book;
    }

    /**
     * 利用者のレビューを作る。
     *
     * @param  Book  $book  対象の書籍
     * @param  int  $rating  評価
     * @param  ?User  $user  投稿者。省略すると、このテストの利用者
     * @return Review 作ったレビュー
     */
    private function review(Book $book, int $rating, ?User $user = null): Review
    {
        return Review::factory()->create([
            'user_id' => ($user ?? $this->user)->id,
            'book_id' => $book->id,
            'rating' => $rating,
        ]);
    }

    /**
     * 受け入れ条件 18 節と同じ、7 件のレビューを作る（評価 5 が 3 件、4 が 3 件、3 が 1 件）。
     */
    private function createAcceptanceReviews(): void
    {
        $this->review($this->createBook(['小説'], ['title' => '吾輩は猫である']), 5);
        $this->review($this->createBook(['技術書'], ['title' => 'リーダブルコード']), 5);
        $this->review($this->createBook(['科学', '歴史'], ['title' => 'サピエンス全史']), 5);
        $this->review($this->createBook(['ビジネス', '自己啓発'], ['title' => '7つの習慣']), 4);
        $this->review($this->createBook(['技術書'], ['title' => 'Clean Code']), 4);
        $this->review($this->createBook(['歴史'], ['title' => 'コンテナ物語']), 4);
        $this->review($this->createBook(['小説'], ['title' => '火花']), 3);
    }

    /**
     * 画面に渡された統計を取り出す。
     *
     * @return array<string, mixed> `reports/index` の `$stats`
     */
    private function stats(): array
    {
        return $this->actingAs($this->user)->get(route('reports.index'))->assertOk()->viewData('stats');
    }

    /**
     * 処理の間に実行された SQL の数を数える。
     *
     * @param  callable  $callback  SQL の数を数える処理
     * @return int 実行された SQL の数
     */
    private function countQueries(callable $callback): int
    {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $callback();
        $count = count(DB::getQueryLog());
        DB::disableQueryLog();

        return $count;
    }

    // ---- 表示・認証（TP-19-1・19-2） ----

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('reports.index'))->assertRedirect(route('login'));
    }

    public function test_report_shows_the_four_sections(): void
    {
        $this->createAcceptanceReviews();

        $this->actingAs($this->user)->get(route('reports.index'))
            ->assertOk()
            ->assertSeeInOrder(['基本統計', '評価分布', '高評価書籍 TOP5', 'ジャンル別評価傾向 TOP5']);
    }

    // ---- 基本統計・評価分布（TP-19-3・19-4） ----

    public function test_summary_counts_only_own_reviews(): void
    {
        $this->createAcceptanceReviews();
        $this->review($this->createBook(['小説']), 1, User::factory()->create());

        $summary = $this->stats()['summary'];

        $this->assertSame(7, $summary['total_reviews']);
        $this->assertEqualsWithDelta(30 / 7, $summary['average_rating'], 0.0001);
        $this->actingAs($this->user)->get(route('reports.index'))->assertSee('4.3');
    }

    public function test_rating_distribution_counts_each_star_including_zero(): void
    {
        $this->createAcceptanceReviews();
        $this->review($this->createBook(['小説']), 5, User::factory()->create());

        $this->assertSame([0, 0, 1, 3, 3], $this->stats()['rating_distribution']->all());
    }

    // ---- 高評価書籍（TP-19-5〜19-7） ----

    public function test_top_rated_books_have_four_stars_or_more_in_rating_order_up_to_five(): void
    {
        $this->createAcceptanceReviews();

        $books = $this->stats()['top_rated_books'];

        $this->assertCount(5, $books);
        $this->assertSame([5, 5, 5, 4, 4], $books->pluck('rating')->all());
        $this->assertEqualsCanonicalizing(
            ['吾輩は猫である', 'リーダブルコード', 'サピエンス全史'],
            $books->take(3)->pluck('title')->all(),
        );
        $this->assertNotContains('火花', $books->pluck('title')->all());
    }

    public function test_top_rated_book_links_to_its_detail(): void
    {
        $book = $this->createBook(['技術書'], ['title' => 'リーダブルコード']);
        $this->review($book, 5);

        $this->actingAs($this->user)->get(route('reports.index'))
            ->assertSee(route('books.show', $book->id), false)
            ->assertSee('リーダブルコード');
    }

    public function test_top_rated_books_show_message_when_nothing_has_four_stars(): void
    {
        $this->review($this->createBook(['小説']), 3);
        $this->review($this->createBook(['小説']), 1);

        $response = $this->actingAs($this->user)->get(route('reports.index'));

        $this->assertCount(0, $response->viewData('stats')['top_rated_books']);
        $response->assertSee('4星以上の書籍がありません');
    }

    public function test_book_with_several_high_ratings_appears_once_with_the_highest(): void
    {
        $book = $this->createBook(['小説']);
        $this->review($book, 4);
        $this->review($book, 5);
        $this->review($book, 2);

        $books = $this->stats()['top_rated_books'];

        $this->assertCount(1, $books);
        $this->assertSame(5, $books->first()['rating']);
        // 総レビュー数・分布は、レビュー 1 件ずつ数える
        $this->assertSame(3, $this->stats()['summary']['total_reviews']);
        $this->assertSame([0, 1, 0, 1, 1], $this->stats()['rating_distribution']->all());
    }

    public function test_top_rated_books_with_the_same_rating_are_ordered_by_larger_book_id(): void
    {
        $first = $this->createBook(['小説']);
        $second = $this->createBook(['小説']);
        $this->review($first, 5);
        $this->review($second, 5);

        $this->assertSame([$second->id, $first->id], $this->stats()['top_rated_books']->pluck('id')->all());
    }

    // ---- ジャンル別評価傾向（TP-19-8〜19-10） ----

    public function test_genre_ratings_are_ordered_by_average_and_limited_to_five(): void
    {
        $this->createAcceptanceReviews();

        $genres = $this->stats()['genre_ratings'];

        $this->assertCount(5, $genres);
        $this->assertSame('科学', $genres[0]['name']);
        $this->assertEqualsWithDelta(5.0, $genres[0]['average_rating'], 0.0001);
        $this->assertSame(1, $genres[0]['count']);
        $this->assertEqualsCanonicalizing(['技術書', '歴史'], [$genres[1]['name'], $genres[2]['name']]);
        $this->assertEqualsWithDelta(4.5, $genres[1]['average_rating'], 0.0001);
        $this->assertSame(2, $genres[1]['count']);
        $this->assertEqualsWithDelta(4.0, $genres[3]['average_rating'], 0.0001);
        $this->assertEqualsWithDelta(4.0, $genres[4]['average_rating'], 0.0001);
    }

    public function test_genre_ratings_link_to_the_genre_detail(): void
    {
        $book = $this->createBook(['科学']);
        $this->review($book, 5);
        $genre = Genre::where('name', '科学')->first();

        $this->actingAs($this->user)->get(route('reports.index'))
            ->assertSee(route('genres.show', $genre->id), false)
            ->assertSee('科学');
    }

    public function test_review_of_a_book_with_several_genres_counts_for_each_genre(): void
    {
        $this->review($this->createBook(['科学', '歴史']), 5);

        $genres = $this->stats()['genre_ratings'];

        $this->assertEqualsCanonicalizing(['科学', '歴史'], $genres->pluck('name')->all());
        $this->assertSame([1, 1], $genres->pluck('count')->all());
        // 総レビュー数は 1 件のまま
        $this->assertSame(1, $this->stats()['summary']['total_reviews']);
    }

    // ---- 読了冊数（TP-19-11） ----

    public function test_books_read_counts_reviewed_books_only_once_and_only_own(): void
    {
        $once = $this->createBook(['小説']);
        $twice = $this->createBook(['小説']);
        $this->review($once, 4);
        // 同じ書籍に 2 件のレビューがあっても、1 冊と数える
        $this->review($twice, 5);
        $this->review($twice, 2);
        // ほかの利用者のレビューは数えない
        $this->review($this->createBook(['小説']), 5, User::factory()->create());

        $summary = $this->stats()['summary'];

        $this->assertSame(2, $summary['books_read']);
        // 総レビュー数は、レビュー 1 件ずつ数える
        $this->assertSame(3, $summary['total_reviews']);
    }

    public function test_books_read_does_not_depend_on_reading_plans(): void
    {
        // 読書計画を読了にしただけで、レビューが無い書籍は数えない
        ReadingPlan::factory()->completed()->create(['user_id' => $this->user->id]);
        $this->assertSame(0, $this->stats()['summary']['books_read']);

        // レビューのある書籍の数は、読書計画があっても変わらない
        $this->createAcceptanceReviews();
        $this->assertSame(7, $this->stats()['summary']['books_read']);

        // レビュー済みの書籍に読了の計画を作っても、二重に数えない
        ReadingPlan::factory()->completed()->create([
            'user_id' => $this->user->id,
            'book_id' => Review::where('user_id', $this->user->id)->value('book_id'),
        ]);
        $this->assertSame(7, $this->stats()['summary']['books_read']);
    }

    // ---- 何も無いとき（TP-19-12） ----

    public function test_new_user_sees_zeros_dash_and_empty_messages(): void
    {
        $response = $this->actingAs($this->user)->get(route('reports.index'))->assertOk();

        $summary = $response->viewData('stats')['summary'];
        $this->assertSame(0, $summary['total_reviews']);
        $this->assertSame(0, $summary['books_read']);
        $this->assertEquals(0, $summary['average_rating']);
        $this->assertSame([0, 0, 0, 0, 0], $response->viewData('stats')['rating_distribution']->all());
        $response->assertSee('4星以上の書籍がありません')
            ->assertSee('ジャンルが設定された書籍のレビューがありません');
    }

    // ---- N+1（TP-19-13） ----

    public function test_query_count_does_not_grow_with_the_number_of_reviews(): void
    {
        $this->review($this->createBook(['小説', '歴史']), 5);
        $this->actingAs($this->user)->get(route('reports.index'))->assertOk();
        // 最初のリクエストだけ、ナビゲーションの未読通知の件数を読む SQL が実行されるため、1 回送ってから数える
        $few = $this->countQueries(fn () => $this->get(route('reports.index'))->assertOk());

        collect(range(1, 8))->each(fn () => $this->review($this->createBook(['小説', '科学']), 4));
        $many = $this->countQueries(fn () => $this->get(route('reports.index'))->assertOk());

        $this->assertSame($few, $many);
    }
}
