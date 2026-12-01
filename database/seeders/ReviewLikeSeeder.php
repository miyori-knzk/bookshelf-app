<?php

namespace Database\Seeders;

use App\Models\Review;
use App\Models\User;
use Illuminate\Database\Seeder;

class ReviewLikeSeeder extends Seeder
{
    /**
     * 各レビューに 0〜3 人のユーザーがいいねする（自分のレビューを除く）。人数と相手はランダム。
     */
    public function run(): void
    {
        $users = User::all();

        Review::all()->each(fn (Review $review) => $review
            ->likedByUsers()
            ->syncWithoutDetaching(
                $users->where('id', '!=', $review->user_id)->random(rand(0, 3))->pluck('id')->all()
            ));
    }
}
