<?php

namespace App\Services;

use App\Exceptions\GoogleBooksNotFoundException;
use App\Exceptions\GoogleBooksRejectedException;
use App\Exceptions\GoogleBooksUnavailableException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Google Books API で、ISBN から書籍情報を取得する（ISBN 検索、F-27）。
 *
 * 通信は Laravel 標準の `Http` を使う。取得した内容は、登録・編集画面のフォームに入れる形に整える。
 */
class GoogleBooksClient
{
    /** Google Books API の書籍検索の URL */
    private const ENDPOINT = 'https://www.googleapis.com/books/v1/volumes';

    /** 通信の待ち時間の上限（秒） */
    private const TIMEOUT_SECONDS = 5;

    /** キーが不正・無効のときに、Google が返すステータス（こちらの設定の誤り） */
    private const REJECTED_STATUSES = [400, 403];

    /**
     * ISBN から書籍情報を取得する。
     *
     * 取れない項目は `null` で返す（Q-99）。タイトルが取れないときは、該当なしとして扱う。
     * Google は、チェックディジットが合わない番号に、近い番号の別の本を返すことがあるため、先頭の 1 件の
     * ISBN-13 が、検索した番号と同じかを確かめる。違うときも該当なしとして扱う（Q-99）。
     *
     * @param  string  $isbn  ハイフン無しの 13 桁の ISBN
     * @return array{title: string, author: ?string, description: ?string, image_url: ?string, published_date: ?string} 登録・編集画面に入れる書籍情報
     *
     * @throws GoogleBooksNotFoundException 該当する書籍が無い、タイトルが取れない、または応答の ISBN-13 が検索した番号と違うとき
     * @throws GoogleBooksUnavailableException 一時的に取得できなかったとき（429・5xx・通信の失敗・時間切れ・壊れた応答）
     * @throws GoogleBooksRejectedException 要求を拒否されたとき（400・403）
     */
    public function findByIsbn(string $isbn): array
    {
        $volumeInfo = $this->fetch($isbn)->json('items.0.volumeInfo');
        $title = $this->blankToNull($volumeInfo['title'] ?? null);

        if ($title === null || ! $this->hasIsbn13($volumeInfo, $isbn)) {
            throw new GoogleBooksNotFoundException;
        }

        return [
            'title' => $title,
            'author' => $this->blankToNull(collect($volumeInfo['authors'] ?? [])->filter()->implode('・')),
            'description' => $this->plainText($volumeInfo['description'] ?? null),
            'image_url' => $this->httpsUrl($volumeInfo['imageLinks']['thumbnail'] ?? null),
            'published_date' => $this->fullDate($volumeInfo['publishedDate'] ?? null),
        ];
    }

    /**
     * Google Books API を呼ぶ。キーが設定されていれば付け、無ければ付けずに呼ぶ（Q-100）。
     *
     * 失敗の原因は、利用者には見せず、ログに残す（Google の本文は英語で、キーの情報を含むことがあるため）。
     * 接続の失敗の例外の文言には、キーを含む URL が入るため、ログには入れない。
     *
     * @param  string  $isbn  ISBN
     * @return Response Google Books API の応答（200 で、JSON として読めるもの）
     *
     * @throws GoogleBooksUnavailableException 一時的に取得できなかったとき
     * @throws GoogleBooksRejectedException 要求を拒否されたとき
     */
    private function fetch(string $isbn): Response
    {
        $query = array_filter([
            'q' => 'isbn:' . $isbn,
            'maxResults' => 1,
            'key' => config('services.google_books.key'),
        ], fn (mixed $value): bool => filled($value));

        try {
            $response = Http::timeout(self::TIMEOUT_SECONDS)->acceptJson()->get(self::ENDPOINT, $query)->throw();
        } catch (ConnectionException $e) {
            Log::warning('Google Books API に接続できませんでした。', ['isbn' => $isbn]);

            throw new GoogleBooksUnavailableException(previous: $e);
        } catch (RequestException $e) {
            Log::warning('Google Books API がエラーを返しました。', [
                'isbn' => $isbn,
                'status' => $e->response->status(),
                'body' => $e->response->body(),
            ]);

            throw in_array($e->response->status(), self::REJECTED_STATUSES, true)
                ? new GoogleBooksRejectedException(previous: $e)
                : new GoogleBooksUnavailableException(previous: $e);
        }

        if (! is_array($response->json())) {
            Log::warning('Google Books API の応答が JSON ではありません。', ['isbn' => $isbn]);

            throw new GoogleBooksUnavailableException;
        }

        return $response;
    }

    /**
     * 応答の書籍に、検索した ISBN-13 があるか。ISBN-10 だけの本や、識別子の無い本は、無いものとして扱う（Q-99）。
     *
     * @param  mixed  $volumeInfo  Google が返した書籍の情報
     * @param  string  $isbn  検索した ISBN-13
     * @return bool 書籍の識別子に、同じ ISBN-13 があれば true
     */
    private function hasIsbn13(mixed $volumeInfo, string $isbn): bool
    {
        return collect($volumeInfo['industryIdentifiers'] ?? [])->contains(
            fn (mixed $identifier): bool => is_array($identifier)
                && ($identifier['type'] ?? null) === 'ISBN_13'
                && ($identifier['identifier'] ?? null) === $isbn
        );
    }

    /**
     * 空の文字列を `null` にする。
     *
     * @param  mixed  $value  文字列、または未設定
     * @return ?string 前後の空白を除いた文字列。空なら null
     */
    private function blankToNull(mixed $value): ?string
    {
        $text = is_string($value) ? trim($value) : '';

        return $text === '' ? null : $text;
    }

    /**
     * 説明の HTML タグを取り除く（Q-99）。`<br>`・段落の終わりは改行にし、文字参照は元の文字に戻す。
     *
     * @param  mixed  $html  Google が返した説明
     * @return ?string タグの無い説明。空なら null
     */
    private function plainText(mixed $html): ?string
    {
        if (! is_string($html)) {
            return null;
        }

        $text = preg_replace('#<br\s*/?>|</(p|div|li)>#i', "\n", $html);
        $text = html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return $this->blankToNull(preg_replace("/\n{3,}/", "\n\n", $text));
    }

    /**
     * `http://` で始まる画像URL を `https://` にする（画面が https のとき、画像が表示されなくなるため）。
     *
     * @param  mixed  $url  Google が返した画像URL
     * @return ?string 画像URL。無ければ null
     */
    private function httpsUrl(mixed $url): ?string
    {
        $url = $this->blankToNull($url);

        return $url === null ? null : preg_replace('#^http://#i', 'https://', $url);
    }

    /**
     * 出版日を `YYYY-MM-DD` にそろえる。年だけ・年月だけのときは、1 日に補う（Q-98）。
     *
     * @param  mixed  $date  Google が返した出版日（`2012`・`2012-06`・`2012-06-23` など）
     * @return ?string `YYYY-MM-DD` の出版日。読み取れない・存在しない日付なら null
     */
    private function fullDate(mixed $date): ?string
    {
        if (! is_string($date) || ! preg_match('/^(\d{4})(?:-(\d{2})(?:-(\d{2}))?)?$/', trim($date), $parts)) {
            return null;
        }

        [$year, $month, $day] = [(int) $parts[1], (int) ($parts[2] ?? 1), (int) ($parts[3] ?? 1)];

        return checkdate($month, $day, $year) ? sprintf('%04d-%02d-%02d', $year, $month, $day) : null;
    }
}
