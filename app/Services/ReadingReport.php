<?php

namespace App\Services;

use App\Enums\ReadingPlanStatus;
use App\Models\Genre;
use App\Models\Review;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * マイ読書レポートの集計（F-36）。
 *
 * 利用者の自分のレビューと読書計画から、画面（`reports/index`）が使う統計を作る。
 * 集計は Collection のメソッドで行う（要件「Collectionメソッド活用」）。
 */
class ReadingReport
{
    /** 高評価書籍とみなす評価の下限（Q-125） */
    private const TOP_RATED_MIN = 4;

    /** 高評価書籍とジャンル別評価傾向に出す件数 */
    private const TOP_LIMIT = 5;

    /**
     * 利用者の読書統計を返す。
     *
     * レビューは書籍とジャンルをまとめて読み込み、1 回だけ読む。
     *
     * @param  User  $user  レポートを見る利用者
     * @return array{
     *     summary: array{total_reviews: int, books_read: int, average_rating: float},
     *     rating_distribution: Collection<int, int>,
     *     top_rated_books: Collection<int, array{id: int, title: string, author: string, rating: int}>,
     *     genre_ratings: Collection<int, array{id: int, name: string, count: int, average_rating: float}>
     * } 画面に渡す統計
     */
    public function for(User $user): array
    {
        $reviews = $user->reviews()->with('book.genres')->get();

        return [
            'summary' => $this->summary($user, $reviews),
            'rating_distribution' => $this->ratingDistribution($reviews),
            'top_rated_books' => $this->topRatedBooks($reviews),
            'genre_ratings' => $this->genreRatings($reviews),
        ];
    }

    /**
     * 基本統計を返す。
     *
     * 読了冊数は、読了にした読書計画の書籍の数で、同じ書籍は 1 冊と数える（Q-121）。
     * レビューが無いときの平均評価は 0（画面は「-」と表示する）。
     *
     * @param  User  $user  利用者
     * @param  Collection<int, Review>  $reviews  利用者のレビュー
     * @return array{total_reviews: int, books_read: int, average_rating: float} 基本統計
     */
    private function summary(User $user, Collection $reviews): array
    {
        return [
            'total_reviews' => $reviews->count(),
            'books_read' => $user->readingPlans()
                ->withStatus(ReadingPlanStatus::Completed)
                ->get()
                ->pluck('book_id')
                ->unique()
                ->count(),
            'average_rating' => (float) $reviews->avg('rating'),
        ];
    }

    /**
     * 評価ごとの件数を返す。レビュー 1 件ずつ数える（Q-123）。
     *
     * @param  Collection<int, Review>  $reviews  利用者のレビュー
     * @return Collection<int, int> ★1〜★5 の件数（添字 0〜4）
     */
    private function ratingDistribution(Collection $reviews): Collection
    {
        return collect(range(1, 5))
            ->map(fn (int $rating): int => $reviews->where('rating', $rating)->count());
    }

    /**
     * 高評価書籍を返す。
     *
     * 評価が 4 星以上のレビューがある書籍を、1 冊 1 回だけ出す。評価は、その書籍の 4 星以上のうち最も高いもの（Q-123）。
     * 評価の高い順、同じなら書籍 ID の大きい順で、上位 5 冊（Q-122）。
     *
     * @param  Collection<int, Review>  $reviews  利用者のレビュー
     * @return Collection<int, array{id: int, title: string, author: string, rating: int}> 高評価書籍
     */
    private function topRatedBooks(Collection $reviews): Collection
    {
        return $reviews
            ->filter(fn (Review $review): bool => $review->rating >= self::TOP_RATED_MIN)
            ->groupBy('book_id')
            ->map(fn (Collection $group): array => [
                'id' => $group->first()->book->id,
                'title' => $group->first()->book->title,
                'author' => $group->first()->book->author,
                'rating' => $group->max('rating'),
            ])
            ->sortBy([
                ['rating', 'desc'],
                ['id', 'desc'],
            ])
            ->take(self::TOP_LIMIT)
            ->values();
    }

    /**
     * ジャンル別の評価傾向を返す。
     *
     * 書籍に付いているジャンルすべてに、レビューを 1 件ずつ数える（Q-124）。
     * 平均評価の高い順、同じならレビュー件数の多い順、それも同じならジャンル ID の大きい順で、上位 5 件（Q-122）。
     * 平均評価が「同じ」かどうかは、小数第 2 位に丸めた値で判定する（Q-94 と同じ）。
     *
     * @param  Collection<int, Review>  $reviews  利用者のレビュー
     * @return Collection<int, array{id: int, name: string, count: int, average_rating: float}> ジャンル別の評価傾向
     */
    private function genreRatings(Collection $reviews): Collection
    {
        return $reviews
            ->flatMap(fn (Review $review): Collection => $review->book->genres->map(
                fn (Genre $genre): array => ['genre' => $genre, 'rating' => $review->rating],
            ))
            ->groupBy(fn (array $row): int => $row['genre']->id)
            ->map(fn (Collection $rows): array => [
                'id' => $rows->first()['genre']->id,
                'name' => $rows->first()['genre']->name,
                'count' => $rows->count(),
                'average_rating' => (float) $rows->avg('rating'),
            ])
            ->sortBy([
                fn (array $a, array $b): int => round($b['average_rating'], 2) <=> round($a['average_rating'], 2),
                ['count', 'desc'],
                ['id', 'desc'],
            ])
            ->take(self::TOP_LIMIT)
            ->values();
    }
}
