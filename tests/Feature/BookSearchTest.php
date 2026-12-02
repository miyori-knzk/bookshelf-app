<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Genre;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * 段階 10：書籍一覧の検索・ジャンル絞り込み・並び替え（F-26）。
 */
class BookSearchTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    /**
     * テストで使う書籍の登録者を作る。
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
    }

    /**
     * 書籍を作る。
     *
     * @param  array<string, mixed>  $attributes  上書きする書籍の項目
     * @return Book 作った書籍
     */
    private function createBook(array $attributes = []): Book
    {
        return Book::factory()->create(['user_id' => $this->user->id, ...$attributes]);
    }

    /**
     * 指定した評価のレビューが付いた書籍を作る。
     *
     * @param  array<int, int>  $ratings  レビューの評価。1 件につき 1 レビュー
     * @param  array<string, mixed>  $attributes  上書きする書籍の項目
     * @return Book 作った書籍
     */
    private function createRatedBook(array $ratings, array $attributes = []): Book
    {
        $book = $this->createBook($attributes);
        collect($ratings)->each(fn (int $rating) => Review::factory()->create([
            'book_id' => $book->id,
            'user_id' => $this->user->id,
            'rating' => $rating,
        ]));

        return $book;
    }

    /**
     * 検索条件を付けて一覧を開き、表示した書籍の ID を順に返す。
     *
     * @param  array<string, mixed>  $query  検索条件
     * @return array<int, int> 書籍の ID
     */
    private function ids(array $query): array
    {
        return $this->search($query)->viewData('books')->pluck('id')->all();
    }

    /**
     * 検索条件を付けて一覧を開く。
     *
     * @param  array<string, mixed>  $query  検索条件
     * @return TestResponse 一覧の応答
     */
    private function search(array $query): TestResponse
    {
        return $this->get('/?' . http_build_query($query))->assertOk();
    }

    public function test_keyword_matches_part_of_title_or_author_but_not_description(): void
    {
        $title = $this->createBook(['title' => 'リーダブルコード', 'author' => 'A', 'description' => 'x']);
        $author = $this->createBook(['title' => 'B', 'author' => 'コード太郎', 'description' => 'x']);
        $this->createBook(['title' => 'C', 'author' => 'D', 'description' => 'コードの本']);

        $this->assertEqualsCanonicalizing([$title->id, $author->id], $this->ids(['keyword' => 'コード']));
        $this->search(['keyword' => 'コード'])->assertSee('検索結果: 2件')->assertSee('value="コード"', false);
    }

    /**
     * @dataProvider wildcardProvider
     */
    public function test_keyword_treats_wildcard_characters_literally(string $character): void
    {
        $matched = $this->createBook(['title' => "100{$character}の本", 'author' => 'A']);
        $this->createBook(['title' => '100冊の本', 'author' => 'A']);

        $this->assertSame([$matched->id], $this->ids(['keyword' => "100{$character}"]));
    }

    /**
     * LIKE で特別な意味を持つ文字。
     *
     * @return array<string, array<int, string>> テスト名と、確かめる文字
     */
    public static function wildcardProvider(): array
    {
        return ['percent' => ['%'], 'underscore' => ['_'], 'backslash' => ['\\']];
    }

    public function test_keyword_with_space_is_searched_as_one_string(): void
    {
        $matched = $this->createBook(['title' => '夏目 猫の本', 'author' => 'A']);
        $this->createBook(['title' => '猫', 'author' => '夏目漱石']);

        $this->assertSame([$matched->id], $this->ids(['keyword' => '夏目 猫']));
    }

    public function test_keyword_ignores_differences_of_case_width_and_kana(): void
    {
        $latin = $this->createBook(['title' => 'Clean Code', 'author' => 'A']);
        $kana = $this->createBook(['title' => 'パリの本', 'author' => 'A']);

        $this->assertSame([$latin->id], $this->ids(['keyword' => 'ｃｌｅａｎ']));
        $this->assertSame([$kana->id], $this->ids(['keyword' => 'はり']));
    }

    public function test_genre_filters_books_and_combines_with_keyword(): void
    {
        $novel = Genre::factory()->create(['name' => '小説']);
        $history = Genre::factory()->create(['name' => '歴史']);
        $book = $this->createBook(['title' => '坊っちゃん', 'author' => '夏目漱石']);
        $book->genres()->attach($novel);
        $other = $this->createBook(['title' => '火花', 'author' => '又吉直樹']);
        $other->genres()->attach($novel);

        $this->assertEqualsCanonicalizing([$book->id, $other->id], $this->ids(['genre' => $novel->id]));
        $this->assertSame([$book->id], $this->ids(['keyword' => '夏目', 'genre' => $novel->id]));
        $this->assertSame([], $this->ids(['keyword' => '夏目', 'genre' => $history->id]));
        $this->search(['genre' => $history->id])->assertSee('書籍が見つかりませんでした。');
    }

    public function test_sorts_by_newest_and_oldest_with_id_as_tiebreaker(): void
    {
        $same = now()->subDay();
        $first = $this->createBook(['created_at' => $same]);
        $second = $this->createBook(['created_at' => $same]);
        $latest = $this->createBook(['created_at' => now()]);

        $newestOrder = [$latest->id, $second->id, $first->id];

        $this->assertSame($newestOrder, $this->ids([]));
        $this->assertSame($newestOrder, $this->ids(['sort' => 'newest']));
        $this->assertSame($newestOrder, $this->ids(['sort' => 'latest']));
        $this->assertSame([$first->id, $second->id, $latest->id], $this->ids(['sort' => 'oldest']));
    }

    public function test_sorts_by_title_ascending_with_larger_id_first_for_same_title(): void
    {
        $kana = $this->createBook(['title' => 'リーダブルコード']);
        $digit = $this->createBook(['title' => '7つの習慣']);
        $same1 = $this->createBook(['title' => 'Clean Code']);
        $same2 = $this->createBook(['title' => 'Clean Code']);

        $this->assertSame([$digit->id, $same2->id, $same1->id, $kana->id], $this->ids(['sort' => 'title']));
    }

    public function test_sorts_by_rating_then_review_count_then_id_and_puts_unreviewed_last(): void
    {
        $unreviewedOld = $this->createBook();
        $three = $this->createRatedBook([3]);
        $fiveOnce = $this->createRatedBook([5]);
        $fiveTwice = $this->createRatedBook([5, 5]);
        $fiveOnceLater = $this->createRatedBook([5]);
        $unreviewedNew = $this->createBook();

        $this->assertSame(
            [$fiveTwice->id, $fiveOnceLater->id, $fiveOnce->id, $three->id, $unreviewedNew->id, $unreviewedOld->id],
            $this->ids(['sort' => 'rating']),
        );
    }

    public function test_rating_sort_compares_averages_rounded_to_two_decimals(): void
    {
        // 平均 4.3333（3 件）と 4.3261（46 件）は、どちらも 4.33 とみなし、件数の多い方を上にする（Q-72）。
        $threeReviews = $this->createRatedBook([4, 4, 5]);
        $manyReviews = $this->createRatedBook([...array_fill(0, 31, 4), ...array_fill(0, 15, 5)]);

        $this->assertSame([$manyReviews->id, $threeReviews->id], $this->ids(['sort' => 'rating']));
    }

    public function test_rating_sort_applies_filters_and_paginates(): void
    {
        $genre = Genre::factory()->create();
        $books = collect(range(1, 11))->map(function (int $number) use ($genre): Book {
            $book = $this->createRatedBook([$number === 1 ? 5 : 3], ['title' => "対象{$number}"]);
            $book->genres()->attach($genre);

            return $book;
        });
        $this->createRatedBook([5], ['title' => '対象外ジャンル']);

        $query = ['keyword' => '対象', 'genre' => $genre->id, 'sort' => 'rating'];
        $page1 = $this->search($query)->viewData('books');
        $page2 = $this->search([...$query, 'page' => 2])->viewData('books');

        $this->assertSame(11, $page1->total());
        $this->assertSame($books->first()->id, $page1->first()->id);
        $this->assertSame([$books->get(1)->id], $page2->pluck('id')->all());
        $this->assertTrue($page2->first()->relationLoaded('genres'));
    }

    /**
     * @dataProvider sortProvider
     */
    public function test_pagination_links_keep_search_conditions(string $sort): void
    {
        $genre = Genre::factory()->create();
        collect(range(1, 11))->each(fn () => $this->createBook(['title' => 'ページ確認'])->genres()->attach($genre));

        $books = $this->search(['keyword' => 'ページ', 'genre' => $genre->id, 'sort' => $sort])->viewData('books');

        parse_str(parse_url($books->url(2), PHP_URL_QUERY), $query);
        $this->assertEquals(['keyword' => 'ページ', 'genre' => $genre->id, 'sort' => $sort, 'page' => 2], $query);
    }

    /**
     * 画面で選べる並び順。
     *
     * @return array<string, array<int, string>> テスト名と、並び順の値
     */
    public static function sortProvider(): array
    {
        return collect(Book::SORTS)->mapWithKeys(fn (string $sort): array => [$sort => [$sort]])->all();
    }

    public function test_empty_conditions_from_the_form_show_all_books_without_appending_them(): void
    {
        collect(range(1, 11))->each(fn () => $this->createBook());

        $response = $this->get('/?keyword=&genre=&sort=')->assertOk()->assertDontSee('検索結果:');
        $books = $response->viewData('books');

        $this->assertSame(11, $books->total());
        $this->assertSame('page=2', parse_url($books->url(2), PHP_URL_QUERY));
    }

    /**
     * @dataProvider invalidConditionProvider
     */
    public function test_invalid_condition_is_ignored_without_error(string $query): void
    {
        $first = $this->createBook(['created_at' => now()->subDay()]);
        $second = $this->createBook(['created_at' => now()]);

        $response = $this->get('/?' . $query)
            ->assertOk()
            ->assertSessionHasNoErrors()
            ->assertDontSee('検索結果:');

        $this->assertSame([$second->id, $first->id], $response->viewData('books')->pluck('id')->all());
    }

    /**
     * 画面を普通に操作すると送られない、不正な検索条件。
     *
     * @return array<string, array<int, string>> テスト名と、クエリ文字列
     */
    public static function invalidConditionProvider(): array
    {
        return [
            'unknown genre' => ['genre=999999'],
            'non integer genre' => ['genre=abc'],
            'array genre' => ['genre[]=1'],
            'array keyword' => ['keyword[]=a'],
            'nested array keyword' => ['keyword[a][b]=c'],
            'too long keyword' => ['keyword=' . str_repeat('a', 256)],
            'unknown sort' => ['sort=unknown'],
            'array sort' => ['sort[]=title'],
        ];
    }

    public function test_keyword_of_255_characters_is_used(): void
    {
        $this->createBook();

        $this->assertSame([], $this->ids(['keyword' => str_repeat('a', 255)]));
    }

    public function test_valid_conditions_are_used_when_another_one_is_invalid(): void
    {
        $matched = $this->createBook(['title' => '対象']);
        $this->createBook(['title' => 'ほか']);

        $books = $this->search(['keyword' => '対象', 'genre' => 999999, 'sort' => 'unknown'])->viewData('books');

        $this->assertSame([$matched->id], $books->pluck('id')->all());
        parse_str((string) parse_url($books->url(2), PHP_URL_QUERY), $query);
        $this->assertEquals(['keyword' => '対象', 'page' => 2], $query);
    }

    public function test_search_form_lists_all_genres_by_name_and_keeps_selection(): void
    {
        $second = Genre::factory()->create(['name' => 'b']);
        $first = Genre::factory()->create(['name' => 'a']);

        $response = $this->search(['genre' => $second->id, 'sort' => 'title']);

        $this->assertSame([$first->id, $second->id], $response->viewData('genres')->pluck('id')->all());
        $response->assertSee('value="' . $second->id . '" selected', false)
            ->assertSee('value="title" selected', false);
    }

    /**
     * @dataProvider sortProvider
     */
    public function test_query_count_does_not_grow_with_book_count(string $sort): void
    {
        $addBooks = function (int $count): void {
            collect(range(1, $count))->each(
                fn () => $this->createRatedBook([4])->genres()->attach(Genre::factory()->create())
            );
        };
        $countQueries = function () use ($sort): int {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->search(['sort' => $sort]);
            DB::disableQueryLog();

            return count(DB::getQueryLog());
        };

        $addBooks(2);
        $few = $countQueries();
        $addBooks(5);

        $this->assertSame($few, $countQueries());
    }
}
