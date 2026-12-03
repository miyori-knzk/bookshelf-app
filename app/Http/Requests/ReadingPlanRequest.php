<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * 読書計画の作成・編集の入力チェックの共通部分（F-29・F-30）。
 *
 * 期日は作成と編集で同じ。書籍は作成のときだけ選ぶため、サブクラスで足す。
 */
abstract class ReadingPlanRequest extends FormRequest
{
    /**
     * 認可は、コントローラーの `$this->authorize()` で行う（Q-52）。ここでは常に通す。
     *
     * @return bool 常に true
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * 期日の入力チェックのルール（`docs/validation-rules.md`）。今日（アプリのタイムゾーン）以降の日付（Q-102）。
     *
     * `bail` は、1 つ失敗したら残りのチェックをしない指定。
     *
     * @return array<string, array<int, string>> 期日のルール
     */
    protected function commonRules(): array
    {
        return [
            'target_date' => ['bail', 'required', 'date_format:Y-m-d', 'after_or_equal:today'],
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
            'target_date.required' => '期日は必須です。',
            'target_date.date_format' => '期日は正しい日付で入力してください。',
            'target_date.after_or_equal' => '期日は今日以降の日付を入力してください。',
        ];
    }
}
