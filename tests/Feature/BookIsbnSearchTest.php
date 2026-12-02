<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use RuntimeException;
use Tests\TestCase;

/**
 * 段階 11：ISBN 検索（F-27）。登録・編集画面の JavaScript が呼ぶ `GET /books/isbn/{isbn}` を確かめる。
 *
 * Google Books API は `Http::fake()` で偽物にし、本物には通信しない。
 * 画面は `error` が無い応答を成功として扱い、入力欄を空にするため、失敗の応答には必ず `error` が入ることを確かめる。
 */
class BookIsbnSearchTest extends TestCase
{
    use RefreshDatabase;

    private const ISBN = '9784873115658';

    /**
     * 外へ通信してしまうテストを失敗させ、ログイン中のユーザーにする。
     */
    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
        $this->actingAs(User::factory()->create());
    }

    /**
     * 画面の JavaScript と同じく、JSON を求めて ISBN 検索を呼ぶ。
     *
     * @param  string  $isbn  検索する ISBN
     * @return TestResponse 応答
     */
    private function search(string $isbn = self::ISBN): TestResponse
    {
        return $this->getJson(route('books.isbn', $isbn));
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

    public function test_it_returns_book_information_for_a_valid_isbn(): void
    {
        $this->fakeVolume([
            'title' => 'リーダブルコード',
            'authors' => ['Dustin Boswell', 'Trevor Foucher'],
            'description' => '<p>読みやすいコード</p>',
            'imageLinks' => ['thumbnail' => 'http://books.google.com/cover.jpg'],
            'publishedDate' => '2012-06',
        ]);

        $this->search()
            ->assertOk()
            ->assertExactJson([
                'title' => 'リーダブルコード',
                'author' => 'Dustin Boswell・Trevor Foucher',
                'description' => '読みやすいコード',
                'image_url' => 'https://books.google.com/cover.jpg',
                'published_date' => '2012-06-01',
            ]);
    }

    public function test_missing_fields_are_returned_as_null_without_an_error(): void
    {
        $this->fakeVolume(['title' => 'リーダブルコード']);

        $this->search()
            ->assertOk()
            ->assertExactJson([
                'title' => 'リーダブルコード',
                'author' => null,
                'description' => null,
                'image_url' => null,
                'published_date' => null,
            ]);
    }

    /**
     * @dataProvider invalidIsbnProvider
     */
    public function test_it_rejects_an_isbn_that_is_not_13_digits_without_calling_google(string $isbn): void
    {
        $this->search($isbn)
            ->assertStatus(422)
            ->assertJsonPath('error', 'ISBNは13桁の数字で入力してください。');

        Http::assertNothingSent();
    }

    /**
     * 数字 13 桁でない ISBN。画面の JavaScript は文字数だけを確かめるため、13 文字でも数字でないものがある。
     *
     * @return array<string, array{string}> ケース名と、ISBN
     */
    public static function invalidIsbnProvider(): array
    {
        return [
            '12 桁' => ['978487311565'],
            '14 桁' => ['97848731156580'],
            '13 文字だが数字でない' => ['978487311565a'],
            'ハイフン入り' => ['978-487311565'],
            '空白入り' => ['978487311 565'],
        ];
    }

    public function test_it_returns_404_with_an_error_when_google_has_no_such_book(): void
    {
        Http::fake(['www.googleapis.com/*' => Http::response(['totalItems' => 0])]);

        $this->search()
            ->assertNotFound()
            ->assertExactJson(['error' => '該当する書籍が見つかりません。']);
    }

    public function test_it_returns_404_when_google_has_the_book_but_no_title(): void
    {
        $this->fakeVolume(['authors' => ['夏目漱石']]);

        $this->search()
            ->assertNotFound()
            ->assertExactJson(['error' => '該当する書籍が見つかりません。']);
    }

    public function test_it_returns_404_when_google_returns_a_book_with_a_different_isbn(): void
    {
        // チェックディジットの合わない番号（…890）に、Google が、近い番号（…897）の別の本を返す場合
        $this->fakeVolume([
            'title' => 'The Sleeper Awakes',
            'industryIdentifiers' => [
                ['type' => 'ISBN_10', 'identifier' => '123456789X'],
                ['type' => 'ISBN_13', 'identifier' => '9781234567897'],
            ],
        ]);

        $this->search('9781234567890')
            ->assertNotFound()
            ->assertExactJson(['error' => '該当する書籍が見つかりません。']);
    }

    /**
     * @dataProvider temporaryFailureProvider
     */
    public function test_it_returns_502_with_an_error_when_google_fails_temporarily(callable $fake): void
    {
        Http::fake(['www.googleapis.com/*' => $fake]);

        $this->search()
            ->assertStatus(502)
            ->assertExactJson(['error' => '書籍情報の取得に失敗しました。時間をおいて、もう一度お試しください。']);
    }

    /**
     * Google が一時的に失敗した場合の偽物の応答（429・5xx・接続の失敗と時間切れ・JSON でない応答）。
     *
     * @return array<string, array{callable}> ケース名と、偽物の応答を返す関数
     */
    public static function temporaryFailureProvider(): array
    {
        return [
            '429（上限超過）' => [fn () => Http::response(['error' => ['message' => 'Rate Limit Exceeded']], 429)],
            '500' => [fn () => Http::response('Internal Server Error', 500)],
            '503' => [fn () => Http::response('Service Unavailable', 503)],
            '接続の失敗・時間切れ' => [fn () => throw new ConnectionException('cURL error 28: Operation timed out')],
            'JSON でない応答' => [fn () => Http::response('<html>Bad Gateway</html>', 200)],
        ];
    }

    /**
     * @dataProvider rejectedStatusProvider
     */
    public function test_it_returns_500_with_an_error_for_the_administrator_when_google_rejects_the_key(int $status): void
    {
        Http::fake(['www.googleapis.com/*' => Http::response(['error' => ['message' => 'API key not valid. secret']], $status)]);

        $this->search()
            ->assertStatus(500)
            ->assertExactJson(['error' => 'ISBN検索を利用できません。管理者にお問い合わせください。']);
    }

    /**
     * キーが不正・無効のときに、Google が返すステータス。
     *
     * @return array<string, array{int}> ケース名と、Google のステータス
     */
    public static function rejectedStatusProvider(): array
    {
        return [
            '400' => [400],
            '403' => [403],
        ];
    }

    public function test_an_unexpected_exception_is_returned_as_an_error_not_as_a_message(): void
    {
        config(['app.debug' => false]);
        Http::fake(['www.googleapis.com/*' => fn () => throw new RuntimeException('想定外')]);

        $this->search()
            ->assertStatus(500)
            ->assertExactJson(['error' => 'サーバーでエラーが発生しました。']);
    }

    public function test_a_guest_is_redirected_to_login(): void
    {
        auth()->logout();

        $this->get(route('books.isbn', self::ISBN))->assertRedirect(route('login'));

        Http::assertNothingSent();
    }

    public function test_a_guest_asking_for_json_gets_401_with_an_error(): void
    {
        auth()->logout();

        $this->search()
            ->assertUnauthorized()
            ->assertExactJson(['error' => 'ログインしてからお試しください。']);

        Http::assertNothingSent();
    }

    public function test_other_routes_keep_the_standard_401_for_guests_asking_for_json(): void
    {
        auth()->logout();

        $this->getJson(route('books.create'))
            ->assertUnauthorized()
            ->assertExactJson(['message' => 'Unauthenticated.']);
    }
}
