<?php

namespace App\Http\Requests;

/**
 * 書籍登録の入力チェック（F-03）。
 */
class StoreBookRequest extends BookRequest
{
    /**
     * 入力チェックのルール。
     *
     * @return array<string, array<int, string>> 項目ごとの入力チェックのルール
     */
    public function rules(): array
    {
        return [
            ...$this->commonRules(),
            'isbn' => ['nullable', 'digits:13', 'unique:books,isbn'],
        ];
    }
}
