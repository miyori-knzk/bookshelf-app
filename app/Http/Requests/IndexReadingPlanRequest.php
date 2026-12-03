<?php

namespace App\Http\Requests;

use App\Enums\ReadingPlanStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * 読書計画一覧の絞り込みの条件の入力チェック（F-28）。
 *
 * 不正な状態は、エラーにせず取り除き、指定が無い（すべて）のと同じ扱いにする（Q-103）。
 */
class IndexReadingPlanRequest extends FormRequest
{
    /**
     * ログインはルートの `auth` ミドルウェアで確かめる。ここでは常に通す。
     *
     * @return bool 常に true
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * 入力チェックのルール（`docs/validation-rules.md`「読書計画一覧の絞り込み」）。
     *
     * @return array<string, array<int, mixed>> 項目ごとの入力チェックのルール
     */
    public function rules(): array
    {
        return [
            'status' => ['bail', 'nullable', 'string', Rule::enum(ReadingPlanStatus::class)],
        ];
    }

    /**
     * エラーメッセージ。不正な条件は取り除くため、画面には出ない（要件「バリデーションメッセージ」）。
     *
     * @return array<string, string> 項目とルールごとのエラーメッセージ
     */
    public function messages(): array
    {
        return [
            'status.string' => '状態は文字列で指定してください。',
            'status.enum' => '指定した状態は使えません。',
        ];
    }

    /**
     * 不正な条件を、入力チェックの前に取り除く（Q-103）。
     */
    protected function prepareForValidation(): void
    {
        $invalidKeys = Validator::make($this->query(), $this->rules())->errors()->keys();

        collect($invalidKeys)->each(function (string $key): void {
            $this->query->remove($key);
        });
    }
}
