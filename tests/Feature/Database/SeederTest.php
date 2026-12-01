<?php

namespace Tests\Feature\Database;

use App\Models\Book;
use App\Models\Genre;
use App\Models\ReadingPlan;
use App\Models\Review;
use App\Models\User;
use Database\Seeders\BookSeeder;
use Database\Seeders\FavoriteSeeder;
use Database\Seeders\GenreSeeder;
use Database\Seeders\ReviewLikeSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeded_counts_match_the_requirements(): void
    {
        $this->seed();

        $this->assertSame(5, User::count());
        $this->assertSame(10, Genre::count());
        $this->assertSame(11, Book::count());
        $this->assertSame(6, ReadingPlan::count());
    }

    public function test_users_are_seeded_with_hashed_password(): void
    {
        $this->seed();

        $yamada = User::where('email', 'yamada@example.com')->firstOrFail();

        $this->assertSame('山田太郎', $yamada->name);
        $this->assertTrue(Hash::check('password', $yamada->password));
        $this->assertSame(
            ['山田太郎', '鈴木花子', '田中一郎', '佐藤美咲', '高橋健太'],
            User::orderBy('id')->pluck('name')->all(),
        );
    }

    public function test_genres_are_seeded_in_order(): void
    {
        $this->seed();

        $this->assertSame(
            ['小説', 'ビジネス', '技術書', '自己啓発', 'エッセイ', '歴史', '科学', '芸術', '料理', '旅行'],
            Genre::orderBy('id')->pluck('name')->all(),
        );
    }

    public function test_books_have_the_required_contents_and_genres(): void
    {
        $this->seed();

        $book = Book::where('isbn', '9784422100524')->firstOrFail();
        $this->assertSame('人を動かす', $book->title);
        $this->assertSame('1936-10-01', $book->published_date->format('Y-m-d'));
        $this->assertSame(['ビジネス', '自己啓発'], $book->genres->pluck('name')->sort()->values()->all());
        $this->assertNotEmpty($book->description);
        $this->assertSame('https://placehold.co/200x300/e2e8f0/475569?text=2', $book->image_url);

        $this->assertSame(3, Genre::where('name', '小説')->firstOrFail()->books()->count());
        $this->assertSame(0, Genre::where('name', '料理')->firstOrFail()->books()->count());
    }

    public function test_every_book_has_two_to_four_reviews_by_different_users(): void
    {
        $this->seed();

        Book::with('reviews')->get()->each(function (Book $book): void {
            $this->assertGreaterThanOrEqual(2, $book->reviews->count());
            $this->assertLessThanOrEqual(4, $book->reviews->count());
            $this->assertSame($book->reviews->count(), $book->reviews->pluck('user_id')->unique()->count());
        });
    }

    public function test_reviews_have_rating_one_to_five_with_a_comment_for_the_rating(): void
    {
        $comments = [
            5 => ['素晴らしい本でした！', '人生が変わりました。', '何度も読み返しています。'],
            4 => ['とても参考になりました。', '読みやすくておすすめです。', '期待通りの内容でした。'],
            3 => ['普通でした。', '可もなく不可もなく。', '期待したほどではなかった。'],
            2 => ['少し期待外れでした。', '内容が薄い印象。', 'もう少し深掘りしてほしかった。'],
            1 => ['残念ながら合いませんでした。', '期待と違いました。'],
        ];

        $this->seed();

        Review::all()->each(function (Review $review) use ($comments): void {
            $this->assertArrayHasKey($review->rating, $comments);
            $this->assertContains($review->comment, $comments[$review->rating]);
        });
    }

    public function test_each_user_has_three_to_five_favorites(): void
    {
        $this->seed();

        User::withCount('favoriteBooks')->get()->each(function (User $user): void {
            $this->assertGreaterThanOrEqual(3, $user->favorite_books_count);
            $this->assertLessThanOrEqual(5, $user->favorite_books_count);
        });
    }

    public function test_each_review_has_zero_to_three_likes_and_never_from_its_author(): void
    {
        $this->seed();

        Review::with('likedByUsers')->get()->each(function (Review $review): void {
            $this->assertLessThanOrEqual(3, $review->likedByUsers->count());
            $this->assertFalse($review->likedByUsers->contains('id', $review->user_id));
        });
    }

    public function test_reading_plans_are_seeded_relative_to_the_seeding_day(): void
    {
        $this->travelTo(Carbon::parse('2026-04-15 10:00:00'));

        $this->seed();

        $emails = User::pluck('email', 'id');
        $titles = Book::pluck('title', 'id');
        $plans = ReadingPlan::orderBy('id')->get()->map(fn (ReadingPlan $plan): array => [
            $emails[$plan->user_id],
            $titles[$plan->book_id],
            $plan->getRawOriginal('target_date'),
            $plan->getRawOriginal('status'),
            $plan->getRawOriginal('completed_at'),
        ])->all();

        $this->assertSame([
            ['yamada@example.com', '吾輩は猫である', '2026-04-18', 'in_progress', null],
            ['yamada@example.com', '人を動かす', '2026-04-15', 'in_progress', null],
            ['yamada@example.com', 'リーダブルコード', '2026-04-12', 'in_progress', null],
            ['yamada@example.com', '7つの習慣', '2026-04-22', 'in_progress', null],
            ['yamada@example.com', '坊っちゃん', '2026-04-05', 'completed', '2026-04-10 00:00:00'],
            ['suzuki@example.com', 'サピエンス全史', '2026-04-20', 'in_progress', null],
        ], $plans);
    }

    public function test_running_the_seeders_twice_does_not_duplicate_rows(): void
    {
        $this->seed();
        $registrantIds = Book::orderBy('id')->pluck('user_id')->all();

        // `create` を使う ReviewSeeder と ReadingPlanSeeder は、2 回目は呼ばない（Q-93）。
        $this->seed([
            UserSeeder::class,
            GenreSeeder::class,
            BookSeeder::class,
            FavoriteSeeder::class,
            ReviewLikeSeeder::class,
        ]);

        $this->assertSame(5, User::count());
        $this->assertSame(10, Genre::count());
        $this->assertSame(11, Book::count());
        $this->assertSame($registrantIds, Book::orderBy('id')->pluck('user_id')->all());
        $this->assertDatabaseCount('book_genre', 16);
        $this->assertDatabaseCount('favorites', 19);
        // いいねの重複は DB のユニーク制約が防ぐので、2 回目の実行がエラーなく終われば重複していない。
    }
}
