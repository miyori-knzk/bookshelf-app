<?php

namespace App\Http\Requests;

use App\Enums\ReadingPlanStatus;
use App\Models\ReadingPlan;
use Closure;

/**
 * 読書計画の編集の入力チェック（F-30）。変えられるのは期日だけ。
 */
class UpdateReadingPlanRequest extends ReadingPlanRequest
{
    /**
     * 入力チェックのルール。期日の共通のルールの後に、進行中に戻せるかを確かめる。
     *
     * @return array<string, array<int, mixed>> 項目ごとの入力チェックのルール
     */
    public function rules(): array
    {
        $rules = $this->commonRules();
        $rules['target_date'][] = $this->rejectSecondInProgressPlan(...);

        return $rules;
    }

    /**
     * 期限切れの計画は、期日を更新すると進行中に戻る。同じ書籍に自分の進行中の計画があれば弾く（Q-84・Q-106）。
     *
     * @param  string  $attribute  入力の項目名
     * @param  mixed  $value  入力された期日
     * @param  Closure  $fail  入力エラーにする処理
     */
    private function rejectSecondInProgressPlan(string $attribute, mixed $value, Closure $fail): void
    {
        /** @var ReadingPlan $plan */
        $plan = $this->route('plan');

        if ($plan->status !== ReadingPlanStatus::Expired) {
            return;
        }

        $hasInProgressPlan = $this->user()->readingPlans()
            ->where('book_id', $plan->book_id)
            ->where('status', ReadingPlanStatus::InProgress)
            ->exists();

        if ($hasInProgressPlan) {
            $fail('この書籍には進行中の読書計画があるため、期日を更新できません。');
        }
    }
}
