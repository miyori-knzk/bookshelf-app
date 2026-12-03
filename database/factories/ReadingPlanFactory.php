<?php

namespace Database\Factories;

use App\Enums\ReadingPlanStatus;
use App\Models\Book;
use App\Models\ReadingPlan;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ReadingPlan>
 */
class ReadingPlanFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed> 読書計画の属性の初期値（期日が 1 週間後の、進行中の計画）
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'book_id' => Book::factory(),
            'target_date' => today()->addWeek(),
            'status' => ReadingPlanStatus::InProgress,
            'completed_at' => null,
        ];
    }

    /**
     * 読了した計画にする。
     *
     * @return static 読了の状態を足したファクトリー
     */
    public function completed(): static
    {
        return $this->state(fn (): array => ['status' => ReadingPlanStatus::Completed, 'completed_at' => now()]);
    }

    /**
     * 期限切れの計画にする（期日は昨日）。
     *
     * @return static 期限切れの状態を足したファクトリー
     */
    public function expired(): static
    {
        return $this->state(fn (): array => ['status' => ReadingPlanStatus::Expired, 'target_date' => today()->subDay()]);
    }
}
