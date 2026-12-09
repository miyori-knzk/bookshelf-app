<?php

namespace App\Http\Requests\Api\V1;

use App\Http\Requests\BookRequest;
use App\Models\Book;
use Illuminate\Validation\Rule;

/**
 * 公開API の書籍更新の入力チェック（F-24）。
 *
 * 書籍の項目は Web の書籍編集と同じ（Q-28）。登録者は変えないため、`user_id` は受け取らない
 * （送られても、ルールが無いので読まない。Q-41・Q-128）。
 * `isbn` は必須で、更新でも必ず送る（Q-80・Q-92）。
 */
class UpdateBookRequest extends BookRequest
{
    /**
     * 入力チェックのルール。ISBN の一意性のチェックからは、更新する書籍自身を除く。
     *
     * @return array<string, array<int, mixed>> 項目ごとの入力チェックのルール
     */
    public function rules(): array
    {
        /** @var Book $book */
        $book = $this->route('book');

        return [
            ...$this->commonRules(),
            'isbn' => ['required', 'digits:13', Rule::unique('books', 'isbn')->ignore($book)],
        ];
    }
}
