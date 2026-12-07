<?php

namespace App\Http\Requests;

use App\Enums\ReadingPlanStatus;
use Illuminate\Validation\Rule;

/**
 * 読書計画の作成の入力チェック（F-29）。
 */
class StoreReadingPlanRequest extends ReadingPlanRequest
{
    /**
     * 入力チェックのルール。
     *
     * 同じ利用者は、同じ書籍の進行中の計画を 2 件持てない（Q-84）。期限切れ・読了の計画と、ほかの利用者の計画は数えない。
     *
     * @return array<string, array<int, mixed>> 項目ごとの入力チェックのルール
     */
    public function rules(): array
    {
        return [
            'book_id' => [
                'bail',
                'required',
                'integer',
                'exists:books,id',
                Rule::unique('reading_plans', 'book_id')
                    ->where('user_id', $this->user()->id)
                    ->where('status', ReadingPlanStatus::InProgress->value),
            ],
            ...$this->commonRules(),
        ];
    }

    /**
     * エラーメッセージ（`docs/screen-input-checks.md`、Q-107）。
     *
     * @return array<string, string> 項目とルールごとのエラーメッセージ
     */
    public function messages(): array
    {
        return [
            ...parent::messages(),
            'book_id.required' => '書籍は必須です。',
            'book_id.integer' => '選択された書籍は存在しません。',
            'book_id.exists' => '選択された書籍は存在しません。',
            'book_id.unique' => 'この書籍には進行中の読書計画があります。',
        ];
    }
}
