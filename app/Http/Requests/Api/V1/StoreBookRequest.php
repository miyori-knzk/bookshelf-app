<?php

namespace App\Http\Requests\Api\V1;

use App\Http\Requests\BookRequest;

/**
 * 公開API の書籍登録の入力チェック（F-23）。
 *
 * 書籍の項目は Web の書籍登録と同じ（Q-28）。登録者はトークンの利用者で決まるため、`user_id` は受け取らない
 * （送られても、ルールが無いので読まない。Q-26・Q-128）。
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
            'isbn' => ['required', 'digits:13', 'unique:books,isbn'],
        ];
    }
}
