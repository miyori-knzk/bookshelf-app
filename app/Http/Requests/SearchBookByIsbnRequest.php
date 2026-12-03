<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * ISBN 検索（F-27）の入力チェック。
 *
 * 画面の JavaScript は文字数（13 文字）だけを確かめるため、サーバーでは数字だけであることも確かめる（Q-101）。
 * 入力エラーを `error` の JSON にするのは `Handler`（登録・編集画面が、`error` で失敗を判断するため）。
 */
class SearchBookByIsbnRequest extends FormRequest
{
    /**
     * ログインしていれば使える（未ログインは `auth` ミドルウェアが止める）。
     *
     * @return bool 常に true
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * URL の `{isbn}` を、入力チェックの対象に入れる。
     */
    protected function prepareForValidation(): void
    {
        $this->merge(['isbn' => $this->route('isbn')]);
    }

    /**
     * 入力チェックのルール（`docs/validation-rules.md`「ISBN 検索（Web）」）。
     *
     * @return array<string, array<int, string>> 項目ごとの入力チェックのルール
     */
    public function rules(): array
    {
        return [
            'isbn' => ['required', 'digits:13'],
        ];
    }

    /**
     * エラーメッセージ（要件「バリデーションメッセージ」）。
     *
     * @return array<string, string> 項目とルールごとのエラーメッセージ
     */
    public function messages(): array
    {
        return [
            'isbn.required' => 'ISBNは13桁の数字で入力してください。',
            'isbn.digits' => 'ISBNは13桁の数字で入力してください。',
        ];
    }
}
