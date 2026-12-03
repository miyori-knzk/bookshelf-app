<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;

/**
 * 読書計画の作成の入力チェック（F-29）。
 */
class StoreReadingPlanRequest extends ReadingPlanRequest
{
    /**
     * 入力チェックのルール。
     *
     * 同じ利用者は、同じ書籍の計画を、状態を問わず 2 件作れない（Q-84）。ほかの利用者の計画は数えない。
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
                Rule::unique('reading_plans', 'book_id')->where('user_id', $this->user()->id),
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
            'book_id.unique' => 'この書籍の読書計画はすでに登録されています。',
        ];
    }
}
