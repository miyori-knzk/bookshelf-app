<?php

namespace Tests\Feature\Api\V1;

use App\Models\Book;
use App\Models\Genre;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * 段階 15：公開API の書き込み（登録・更新・削除）の認証と認可（F-38）。
 *
 * 実際の Bearer トークン（`createToken()`）を `Authorization` ヘッダーで送って確かめる。
 * 書き込みの中身（入力チェック・レスポンスの形）は BookControllerTest で確かめる。
 */
class BookAuthTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $other;

    private Genre $genre;

    private Book $book;

    /**
     * 登録者（山田太郎）・ほかの利用者（鈴木花子）・ジャンル・山田太郎が登録した書籍を作る。
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::factory()->create(['name' => '山田太郎']);
        $this->other = User::factory()->create(['name' => '鈴木花子']);
        $this->genre = Genre::factory()->create(['name' => '小説']);
        $this->book = Book::factory()->create(['user_id' => $this->owner->id, 'title' => '元のタイトル', 'isbn' => '9784873115658']);
        $this->book->genres()->attach($this->genre->id);
    }

    /**
     * 登録・更新で通る入力（`user_id` は付けない）。
     *
     * @param  array<string, mixed>  $overrides  上書きする項目と値
     * @return array<string, mixed> 送信する入力値
     */
    private function input(array $overrides = []): array
    {
        return [
            'title' => '認証の確認',
            'author' => '確認太郎',
            'isbn' => '9780000000001',
            'published_date' => '2026-01-01',
            'genres' => [$this->genre->id],
            ...$overrides,
        ];
    }

    /**
     * トークンを付けて（`$token` が `null` なら付けずに）、書き込みのリクエストを送る。
     *
     * 前のリクエストで認証された利用者が残らないよう、ガードの記憶と、前のヘッダーを消してから送る。
     *
     * @param  string  $method  HTTP メソッド（POST・PUT・PATCH・DELETE・GET）
     * @param  ?string  $token  Bearer トークン。付けないなら null
     * @param  ?int  $bookId  対象の書籍 ID。`POST` と一覧では null
     * @param  array<string, mixed>  $data  送る本文
     * @return TestResponse 応答
     */
    private function send(string $method, ?string $token, ?int $bookId = null, array $data = []): TestResponse
    {
        app('auth')->forgetGuards();
        $this->flushHeaders();

        $client = $token === null ? $this : $this->withToken($token);
        $uri = '/api/v1/books' . ($bookId === null ? '' : "/{$bookId}");

        return $client->json($method, $uri, $data);
    }

    /**
     * 利用者の Bearer トークン（平文）を発行する。
     *
     * @param  User  $user  トークンを持つ利用者
     * @return string `1|abc…` の形のトークン
     */
    private function tokenOf(User $user): string
    {
        return $user->createToken('test')->plainTextToken;
    }

    /**
     * 書籍 1 件が、元のまま残っていることを確かめる。
     */
    private function assertBookUntouched(): void
    {
        $this->assertDatabaseHas('books', ['id' => $this->book->id, 'title' => '元のタイトル', 'user_id' => $this->owner->id]);
        $this->assertDatabaseCount('books', 1);
    }

    /**
     * @return array<string, array{0: string}> 書き込みのメソッド
     */
    public static function writeMethodProvider(): array
    {
        return [
            'POST' => ['POST'],
            'PUT' => ['PUT'],
            'PATCH' => ['PATCH'],
            'DELETE' => ['DELETE'],
        ];
    }

    /**
     * @return array<string, array{0: string}> 登録者だけが送れる書き込みのメソッド
     */
    public static function ownerOnlyMethodProvider(): array
    {
        return [
            'PUT' => ['PUT'],
            'PATCH' => ['PATCH'],
            'DELETE' => ['DELETE'],
        ];
    }

    // ---- 401（トークンが無い・正しくない）----

    /**
     * @dataProvider writeMethodProvider
     */
    public function test_write_without_a_token_returns_401_with_error(string $method): void
    {
        $bookId = $method === 'POST' ? null : $this->book->id;

        $this->send($method, null, $bookId, $this->input())
            ->assertUnauthorized()
            ->assertExactJson(['error' => '認証が必要です。']);

        $this->assertBookUntouched();
    }

    /**
     * @dataProvider writeMethodProvider
     */
    public function test_write_with_a_bogus_token_returns_401_with_error(string $method): void
    {
        $bookId = $method === 'POST' ? null : $this->book->id;

        $this->send($method, '1|でたらめなトークン', $bookId, $this->input())
            ->assertUnauthorized()
            ->assertExactJson(['error' => '認証が必要です。']);

        $this->assertBookUntouched();
    }

    public function test_401_is_json_and_does_not_redirect_to_login_without_accept_header(): void
    {
        app('auth')->forgetGuards();

        // `Accept` を付けない（`delete()`）。Web なら、ログイン画面への移動（302）になるところ
        $response = $this->delete("/api/v1/books/{$this->book->id}");

        $response->assertUnauthorized()->assertExactJson(['error' => '認証が必要です。']);
        $this->assertStringContainsString('application/json', $response->headers->get('Content-Type'));
        $this->assertBookUntouched();
    }

    public function test_authentication_is_checked_before_the_book_is_looked_up(): void
    {
        $this->send('PUT', null, 9999, $this->input())->assertUnauthorized();
        $this->send('DELETE', null, 9999)->assertUnauthorized();
    }

    public function test_a_revoked_token_returns_401(): void
    {
        $token = $this->tokenOf($this->owner);

        $this->send('POST', $token, null, $this->input())->assertCreated();

        $this->owner->tokens()->delete();

        $this->send('POST', $token, null, $this->input(['isbn' => '9780000000002']))
            ->assertUnauthorized()
            ->assertExactJson(['error' => '認証が必要です。']);
        $this->assertDatabaseCount('books', 2);
    }

    public function test_every_token_of_the_user_works_until_it_is_revoked(): void
    {
        $first = $this->tokenOf($this->owner);
        $second = $this->tokenOf($this->owner);

        $this->send('PUT', $first, $this->book->id, $this->input(['title' => '1 本目']))->assertOk();
        $this->send('PUT', $second, $this->book->id, $this->input(['title' => '2 本目']))->assertOk();

        $this->owner->tokens()->where('id', explode('|', $first)[0])->delete();

        $this->send('PUT', $first, $this->book->id, $this->input(['title' => '失効後']))->assertUnauthorized();
        $this->send('PUT', $second, $this->book->id, $this->input(['title' => '2 本目のまま']))->assertOk();
    }

    // ---- 403（登録者ではない）----

    /**
     * @dataProvider ownerOnlyMethodProvider
     */
    public function test_update_and_delete_by_another_user_return_403_with_error(string $method): void
    {
        $this->send($method, $this->tokenOf($this->other), $this->book->id, $this->input())
            ->assertForbidden()
            ->assertExactJson(['error' => 'この書籍を操作する権限がありません。']);

        $this->assertBookUntouched();
    }

    public function test_input_errors_come_before_the_authorization_check(): void
    {
        // Web の書籍更新と同じ並び（Q-52）。認可（Policy）は、入力チェックの後に動く
        $this->send('PUT', $this->tokenOf($this->other), $this->book->id, ['title' => '題名だけ'])
            ->assertStatus(422);

        $this->assertBookUntouched();
    }

    // ---- 成功（トークンの利用者が登録者）----

    public function test_any_authenticated_user_can_register_a_book(): void
    {
        $this->send('POST', $this->tokenOf($this->other), null, $this->input())
            ->assertCreated()
            ->assertJsonPath('data.user', ['id' => $this->other->id, 'name' => '鈴木花子']);
    }

    public function test_the_owner_registers_updates_and_deletes_with_the_token(): void
    {
        $token = $this->tokenOf($this->owner);

        // 登録：`user_id`（鈴木花子）を送っても、登録者は、トークンの利用者（山田太郎）
        $created = $this->send('POST', $token, null, $this->input(['user_id' => $this->other->id]))
            ->assertCreated()
            ->assertJsonPath('data.user.name', '山田太郎');
        $id = $created->json('data.id');

        $this->send('PUT', $token, $id, $this->input(['title' => '更新後のタイトル']))
            ->assertOk()
            ->assertJsonPath('data.title', '更新後のタイトル');

        $this->send('DELETE', $token, $id)->assertNoContent();
        $this->send('GET', null, $id)->assertNotFound()->assertExactJson(['error' => '書籍が見つかりません。']);
    }

    public function test_user_id_that_does_not_exist_is_ignored_and_the_token_user_is_the_owner(): void
    {
        $this->send('POST', $this->tokenOf($this->owner), null, $this->input(['user_id' => 9999]))
            ->assertCreated()
            ->assertJsonPath('data.user.id', $this->owner->id);
    }

    public function test_update_keeps_the_owner_even_when_user_id_is_sent(): void
    {
        $this->send('PUT', $this->tokenOf($this->owner), $this->book->id, $this->input(['user_id' => $this->other->id]))
            ->assertOk()
            ->assertJsonPath('data.user.id', $this->owner->id);

        $this->assertSame($this->owner->id, $this->book->fresh()->user_id);
    }

    // ---- 認証なし（読み取り）----

    public function test_reading_needs_no_token(): void
    {
        $this->send('GET', null)->assertOk()->assertJsonPath('meta.total', 1);
        $this->send('GET', null, $this->book->id)->assertOk()->assertJsonPath('data.title', '元のタイトル');
    }

    public function test_a_bogus_token_does_not_block_reading(): void
    {
        $this->send('GET', '1|でたらめなトークン')->assertOk();
    }

    public function test_write_routes_use_sanctum_and_read_routes_do_not(): void
    {
        $routes = collect(app('router')->getRoutes()->getRoutesByName())
            ->filter(fn ($route, string $name): bool => str_starts_with($name, 'api.v1.books.'))
            ->map(fn ($route): bool => in_array('auth:sanctum', $route->gatherMiddleware(), true));

        $this->assertEquals([
            'api.v1.books.index' => false,
            'api.v1.books.show' => false,
            'api.v1.books.store' => true,
            'api.v1.books.update' => true,
            'api.v1.books.destroy' => true,
        ], $routes->all());
    }
}
