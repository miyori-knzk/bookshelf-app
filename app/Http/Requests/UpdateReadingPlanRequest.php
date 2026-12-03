<?php

namespace App\Http\Requests;

/**
 * 読書計画の編集の入力チェック（F-30）。変えられるのは期日だけ。
 */
class UpdateReadingPlanRequest extends ReadingPlanRequest
{
    /**
     * 入力チェックのルール。
     *
     * @return array<string, array<int, string>> 項目ごとの入力チェックのルール
     */
    public function rules(): array
    {
        return $this->commonRules();
    }
}
