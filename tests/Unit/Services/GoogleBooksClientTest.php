<?php

namespace Tests\Unit\Services;

use App\Exceptions\GoogleBooksNotFoundException;
use App\Exceptions\GoogleBooksRejectedException;
use App\Exceptions\GoogleBooksUnavailableException;
use App\Services\GoogleBooksClient;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

/**
 * 段階 11：Google Books API から取得した内容を、フォームに入れる形に整える処理（F-27）。
 *
 * 通信は `Http::fake()` で偽物にし、本物の Google Books には出ない。
 */
class GoogleBooksClientTest extends TestCase
{
    private const ISBN = '9784873115658';

    /**
     * 外へ通信してしまうテストを失敗させ、キーを未設定にそろえる。
     */
    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
        config(['services.google_books.key' => null]);
    }

    /**
     * Google Books API が返す、書籍 1 件の応答を偽物にする。
     *
     * 識別子（`industryIdentifiers`）を渡さなければ、検索した ISBN-13 を持つ本にする（Google は、検索した番号と
     * 違う本を返すことがあるため、アプリは識別子を照合する、Q-99）。
     *
     * @param  array<string, mixed>  $volumeInfo  `volumeInfo` の内容
     */
    private function fakeVolume(array $volumeInfo): void
    {
        $volumeInfo += ['industryIdentifiers' => [['type' => 'ISBN_13', 'identifier' => self::ISBN]]];

        Http::fake(['www.googleapis.com/*' => Http::response(['totalItems' => 1, 'items' => [['volumeInfo' => $volumeInfo]]])]);
    }

    public function test_it_returns_all_fields_in_the_form_shape(): void
    {
        $this->fakeVolume([
            'title' => 'リーダブルコード',
            'authors' => ['Dustin Boswell'],
            'description' => 'より良いコードを書くためのシンプルで実践的なテクニック',
            'imageLinks' => ['thumbnail' => 'https://books.google.com/cover.jpg'],
            'publishedDate' => '2012-06-23',
        ]);

        $this->assertSame([
            'title' => 'リーダブルコード',
            'author' => 'Dustin Boswell',
            'description' => 'より良いコードを書くためのシンプルで実践的なテクニック',
            'image_url' => 'https://books.google.com/cover.jpg',
            'published_date' => '2012-06-23',
        ], app(GoogleBooksClient::class)->findByIsbn(self::ISBN));
    }

    public function test_it_asks_google_for_the_isbn_with_one_result_and_no_key_when_unset(): void
    {
        $this->fakeVolume(['title' => 'リーダブルコード']);

        app(GoogleBooksClient::class)->findByIsbn(self::ISBN);

        Http::assertSent(fn (Request $request): bool => $request->method() === 'GET'
            && str_starts_with($request->url(), 'https://www.googleapis.com/books/v1/volumes?')
            && $request['q'] === 'isbn:' . self::ISBN
            && $request['maxResults'] === 1
            && ! str_contains($request->url(), 'key='));
    }

    public function test_it_sends_the_api_key_when_configured(): void
    {
        config(['services.google_books.key' => 'test-key']);
        $this->fakeVolume(['title' => 'リーダブルコード']);

        app(GoogleBooksClient::class)->findByIsbn(self::ISBN);

        Http::assertSent(fn (Request $request): bool => $request['key'] === 'test-key');
    }

    public function test_it_joins_multiple_authors_with_a_middle_dot(): void
    {
        $this->fakeVolume(['title' => '嫌われる勇気', 'authors' => ['岸見一郎', '古賀史健']]);

        $this->assertSame('岸見一郎・古賀史健', app(GoogleBooksClient::class)->findByIsbn(self::ISBN)['author']);
    }

    /**
     * @dataProvider publishedDateProvider
     */
    public function test_it_normalizes_the_published_date(mixed $publishedDate, ?string $expected): void
    {
        $this->fakeVolume(['title' => 'リーダブルコード', 'publishedDate' => $publishedDate]);

        $this->assertSame($expected, app(GoogleBooksClient::class)->findByIsbn(self::ISBN)['published_date']);
    }

    /**
     * 出版日の形と、整えたあとの値（Q-98）。
     *
     * @return array<string, array{mixed, ?string}> ケース名と、Google の出版日・期待する値
     */
    public static function publishedDateProvider(): array
    {
        return [
            '年月日はそのまま' => ['2012-06-23', '2012-06-23'],
            '年月は 1 日に補う' => ['2012-06', '2012-06-01'],
            '年だけは 1 月 1 日に補う' => ['2012', '2012-01-01'],
            '存在しない日付は null' => ['2023-02-30', null],
            '存在しない月は null' => ['2012-13', null],
            '日付の形でないものは null' => ['June 2012', null],
            '出版日が無ければ null' => [null, null],
        ];
    }

    public function test_it_strips_html_tags_from_the_description(): void
    {
        $this->fakeVolume([
            'title' => 'リーダブルコード',
            'description' => '<p>読みやすいコード<br>を書く</p><p><b>Tom &amp; Jerry</b></p>',
        ]);

        $this->assertSame("読みやすいコード\nを書く\nTom & Jerry", app(GoogleBooksClient::class)->findByIsbn(self::ISBN)['description']);
    }

    /**
     * @dataProvider insecureImageProvider
     */
    public function test_it_upgrades_an_http_image_url_to_https(string $url, string $expected): void
    {
        $this->fakeVolume(['title' => 'リーダブルコード', 'imageLinks' => ['thumbnail' => $url]]);

        $this->assertSame($expected, app(GoogleBooksClient::class)->findByIsbn(self::ISBN)['image_url']);
    }

    /**
     * 画像URL と、https にそろえたあとの値。
     *
     * @return array<string, array{string, string}> ケース名と、Google の画像URL・期待する値
     */
    public static function insecureImageProvider(): array
    {
        return [
            'http は https にする' => ['http://books.google.com/cover.jpg?id=1&zoom=1', 'https://books.google.com/cover.jpg?id=1&zoom=1'],
            'https はそのまま' => ['https://books.google.com/cover.jpg', 'https://books.google.com/cover.jpg'],
        ];
    }

    public function test_it_accepts_the_book_when_one_of_several_identifiers_matches(): void
    {
        $this->fakeVolume([
            'title' => 'リーダブルコード',
            'industryIdentifiers' => [
                ['type' => 'ISBN_10', 'identifier' => '4873115655'],
                ['type' => 'ISBN_13', 'identifier' => self::ISBN],
            ],
        ]);

        $this->assertSame('リーダブルコード', app(GoogleBooksClient::class)->findByIsbn(self::ISBN)['title']);
    }

    public function test_it_returns_null_for_fields_google_does_not_have(): void
    {
        $this->fakeVolume(['title' => 'リーダブルコード']);

        $this->assertSame([
            'title' => 'リーダブルコード',
            'author' => null,
            'description' => null,
            'image_url' => null,
            'published_date' => null,
        ], app(GoogleBooksClient::class)->findByIsbn(self::ISBN));
    }

    /**
     * @dataProvider notFoundProvider
     */
    public function test_it_throws_not_found_when_there_is_no_book_or_no_title(array $body): void
    {
        Http::fake(['www.googleapis.com/*' => Http::response($body)]);

        $this->expectException(GoogleBooksNotFoundException::class);

        app(GoogleBooksClient::class)->findByIsbn(self::ISBN);
    }

    /**
     * 書籍 1 件で、指定した識別子を持つ応答の本文を作る。
     *
     * @param  array<int, array<string, string>>  $identifiers  `industryIdentifiers` の内容
     * @return array<string, mixed> Google Books API の応答の本文
     */
    private static function volumeBody(array $identifiers): array
    {
        return ['totalItems' => 1, 'items' => [['volumeInfo' => ['title' => 'リーダブルコード', 'industryIdentifiers' => $identifiers]]]];
    }

    /**
     * 該当なしとして扱う応答（Q-99）。
     *
     * @return array<string, array{array<string, mixed>}> ケース名と、Google の応答
     */
    public static function notFoundProvider(): array
    {
        return [
            '1 件も無い（items が無い）' => [['totalItems' => 0]],
            'items が空' => [['totalItems' => 0, 'items' => []]],
            'タイトルが無い' => [['totalItems' => 1, 'items' => [['volumeInfo' => ['authors' => ['夏目漱石']]]]]],
            'タイトルが空白だけ' => [['totalItems' => 1, 'items' => [['volumeInfo' => ['title' => '  ']]]]],
            '応答の ISBN-13 が検索した番号と違う' => [self::volumeBody([['type' => 'ISBN_13', 'identifier' => '9781234567897']])],
            'ISBN-10 だけで ISBN-13 が無い' => [self::volumeBody([['type' => 'ISBN_10', 'identifier' => '4873115655']])],
            '識別子が空' => [self::volumeBody([])],
            '識別子の項目が無い' => [['totalItems' => 1, 'items' => [['volumeInfo' => ['title' => 'リーダブルコード']]]]],
            '識別子が ISBN_13 と OTHER で、番号が違う' => [self::volumeBody([['type' => 'OTHER', 'identifier' => 'PKEY:1'], ['type' => 'ISBN_13', 'identifier' => '9784873115659']])],
        ];
    }

    /**
     * @dataProvider unavailableStatusProvider
     */
    public function test_it_throws_unavailable_for_temporary_google_failures(int $status): void
    {
        Http::fake(['www.googleapis.com/*' => Http::response(['error' => ['message' => 'Rate Limit Exceeded']], $status)]);

        $this->expectException(GoogleBooksUnavailableException::class);

        app(GoogleBooksClient::class)->findByIsbn(self::ISBN);
    }

    /**
     * 一時的な失敗として扱う Google のステータス（Q-101）。
     *
     * @return array<string, array{int}> ケース名と、Google のステータス
     */
    public static function unavailableStatusProvider(): array
    {
        return [
            '429（上限超過）' => [429],
            '500' => [500],
            '503' => [503],
            '404' => [404],
        ];
    }

    public function test_it_throws_unavailable_when_the_connection_fails_or_times_out(): void
    {
        Http::fake(['www.googleapis.com/*' => fn () => throw new ConnectionException('cURL error 28: Operation timed out')]);

        $this->expectException(GoogleBooksUnavailableException::class);

        app(GoogleBooksClient::class)->findByIsbn(self::ISBN);
    }

    public function test_it_throws_unavailable_when_the_response_is_not_json(): void
    {
        Http::fake(['www.googleapis.com/*' => Http::response('<html>Bad Gateway</html>', 200)]);

        $this->expectException(GoogleBooksUnavailableException::class);

        app(GoogleBooksClient::class)->findByIsbn(self::ISBN);
    }

    /**
     * @dataProvider rejectedStatusProvider
     */
    public function test_it_throws_rejected_when_google_refuses_the_request(int $status): void
    {
        Http::fake(['www.googleapis.com/*' => Http::response(['error' => ['message' => 'API key not valid']], $status)]);

        $this->expectException(GoogleBooksRejectedException::class);

        app(GoogleBooksClient::class)->findByIsbn(self::ISBN);
    }

    /**
     * こちらの設定の誤りとして扱う Google のステータス（Q-101）。
     *
     * @return array<string, array{int}> ケース名と、Google のステータス
     */
    public static function rejectedStatusProvider(): array
    {
        return [
            '400（キーが不正）' => [400],
            '403（キーが無効）' => [403],
        ];
    }

    public function test_it_logs_the_google_status_and_body_when_the_request_fails(): void
    {
        Log::spy();
        Http::fake(['www.googleapis.com/*' => Http::response(['error' => ['message' => 'API key not valid']], 403)]);

        try {
            app(GoogleBooksClient::class)->findByIsbn(self::ISBN);
        } catch (GoogleBooksRejectedException) {
            // 例外は別のテストで確かめている
        }

        Log::shouldHaveReceived('warning')->once()->withArgs(fn (string $message, array $context): bool => $context['status'] === 403
            && str_contains($context['body'], 'API key not valid'));
    }

    public function test_it_does_not_log_the_api_key_when_the_connection_fails(): void
    {
        config(['services.google_books.key' => 'secret-key']);
        Log::spy();
        Http::fake(['www.googleapis.com/*' => fn () => throw new ConnectionException('cURL error 28 for https://www.googleapis.com/books/v1/volumes?key=secret-key')]);

        try {
            app(GoogleBooksClient::class)->findByIsbn(self::ISBN);
        } catch (GoogleBooksUnavailableException) {
            // 例外は別のテストで確かめている
        }

        Log::shouldHaveReceived('warning')->once()->withArgs(fn (string $message, array $context): bool => ! str_contains($message . json_encode($context), 'secret-key'));
    }
}
