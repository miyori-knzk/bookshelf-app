<?php

namespace App\Http\Requests;

use App\Http\Requests\Api\V1\IndexBookRequest as ApiIndexBookRequest;
use App\Models\Book;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * 書籍一覧（Web）の検索条件の入力チェック（F-26）。
 *
 * キーワードとジャンルのルールは、公開API の入力チェックから引き継ぐ。ジャンルの項目名は、
 * 公開API が `genre_id`、提供ビューが `genre` のため、付け替える。
 * 不正な条件は、エラーにせず取り除き、指定が無いのと同じ扱いにする（Q-95）。
 */
class IndexBookRequest extends ApiIndexBookRequest
{
    /**
     * 入力チェックのルール（`docs/validation-rules.md`「書籍一覧の検索（Web）」）。
     *
     * `bail` は、1 つ失敗した項目の残りのチェックをしない指定（整数でないジャンルを、DB で探さない）。
     *
     * @return array<string, array<int, mixed>> 項目ごとの入力チェックのルール
     */
    public function rules(): array
    {
        $apiRules = parent::rules();

        return [
            'keyword' => ['bail', ...$apiRules['keyword']],
            'genre' => ['bail', ...$apiRules['genre_id']],
            'sort' => ['bail', 'nullable', 'string', Rule::in(Book::SORTS)],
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
            ...parent::messages(),
            'genre.integer' => 'ジャンルは整数で指定してください。',
            'genre.exists' => '指定したジャンルは存在しません。',
            'sort.string' => '並び順は文字列で指定してください。',
            'sort.in' => '指定した並び順は使えません。',
        ];
    }

    /**
     * 不正な検索条件を、入力チェックの前に取り除く（Q-95）。
     *
     * この FormRequest は届いたリクエストの複製で、提供ビューは元のリクエストを `request()` で読む。
     * 両方から取り除かないと、不正な値が入力欄に残る（配列は、表示できずに 500 になる）。
     */
    protected function prepareForValidation(): void
    {
        $invalidKeys = Validator::make($this->query(), $this->rules())->errors()->keys();

        collect($invalidKeys)->each(function (string $key): void {
            $this->query->remove($key);
            request()->query->remove($key);
        });
    }
}
