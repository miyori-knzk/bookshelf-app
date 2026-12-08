<?php

namespace Tests\Unit\Services;

use App\Models\Book;
use App\Models\Genre;
use App\Models\Review;
use App\Models\User;
use App\Services\ReadingReport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * マイ読書レポートの集計（F-36、`docs/test-viewpoints.md` 19 節）。
 */
class ReadingReportTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
    }

    /**
     * ジャンルを付けた書籍に、利用者のレビューを付ける。
     *
     * @param  array<int, Genre>  $genres  付けるジャンル
     * @param  int  $rating  評価
     * @return Book 作った書籍
     */
    private function reviewedBook(array $genres, int $rating): Book
    {
        $book = Book::factory()->create();
        $book->genres()->attach(collect($genres)->pluck('id'));
        Review::factory()->create(['user_id' => $this->user->id, 'book_id' => $book->id, 'rating' => $rating]);

        return $book;
    }

    /**
     * 利用者の統計を取る。
     *
     * @return array<string, mixed> 統計
     */
    private function report(): array
    {
        return (new ReadingReport)->for($this->user);
    }

    public function test_four_stars_is_the_lower_bound_of_top_rated_books(): void
    {
        $genre = Genre::factory()->create();
        $four = $this->reviewedBook([$genre], 4);
        $this->reviewedBook([$genre], 3);

        $this->assertSame([$four->id], $this->report()['top_rated_books']->pluck('id')->all());
    }

    public function test_top_rated_books_are_limited_to_five_in_rating_then_larger_id_order(): void
    {
        $genre = Genre::factory()->create();
        $books = collect([4, 5, 4, 5, 4, 4, 5])->map(fn (int $rating): Book => $this->reviewedBook([$genre], $rating));

        $actual = $this->report()['top_rated_books'];

        $this->assertCount(5, $actual);
        // 評価 5 の 3 冊（ID の大きい順）、続いて評価 4 の 2 冊（ID の大きい順）
        $this->assertSame(
            [$books[6]->id, $books[3]->id, $books[1]->id, $books[5]->id, $books[4]->id],
            $actual->pluck('id')->all(),
        );
    }

    public function test_genre_ratings_with_the_same_average_are_ordered_by_larger_count_then_larger_id(): void
    {
        $few = Genre::factory()->create();
        $many = Genre::factory()->create();
        $tieFirst = Genre::factory()->create();
        $tieSecond = Genre::factory()->create();
        $this->reviewedBook([$few], 4);
        collect(range(1, 3))->each(fn () => $this->reviewedBook([$many], 4));
        $this->reviewedBook([$tieFirst], 4);
        $this->reviewedBook([$tieFirst], 4);
        $this->reviewedBook([$tieSecond], 4);
        $this->reviewedBook([$tieSecond], 4);

        $ids = $this->report()['genre_ratings']->pluck('id')->all();

        // 件数の多い 3 件のジャンルが先頭で、同じ件数のものは ID の大きい順。件数が少ない 1 件が最後
        $this->assertSame([$many->id, $tieSecond->id, $tieFirst->id, $few->id], $ids);
    }

    public function test_genre_ratings_are_limited_to_five(): void
    {
        collect(range(1, 7))->each(fn () => $this->reviewedBook([Genre::factory()->create()], 4));

        $this->assertCount(5, $this->report()['genre_ratings']);
    }

    public function test_average_rating_is_zero_without_reviews(): void
    {
        $this->assertSame(0.0, $this->report()['summary']['average_rating']);
    }

    public function test_reviews_of_other_users_are_not_counted(): void
    {
        $genre = Genre::factory()->create();
        $book = Book::factory()->create();
        $book->genres()->attach($genre);
        Review::factory()->create(['book_id' => $book->id, 'rating' => 5]);

        $report = $this->report();

        $this->assertSame(0, $report['summary']['total_reviews']);
        $this->assertCount(0, $report['top_rated_books']);
        $this->assertCount(0, $report['genre_ratings']);
    }
}
