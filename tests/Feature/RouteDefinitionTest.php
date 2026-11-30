<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * 段階 0-2・9-2：docs/routing.md の全ルートが定義されていることを確かめる。
 */
class RouteDefinitionTest extends TestCase
{
    use RefreshDatabase;

    /**
     * docs/routing.md のルート（メソッド、URI、ルート名）。URI の `{book}` などは ID の場所。
     *
     * @return array<string, array{string, string, string}> ケース名と、メソッド・URI・ルート名
     */
    public static function routeProvider(): array
    {
        return collect([
            ['GET', '/', 'books.index'],
            ['GET', '/books/create', 'books.create'],
            ['POST', '/books', 'books.store'],
            ['GET', '/books/{book}', 'books.show'],
            ['GET', '/books/{book}/edit', 'books.edit'],
            ['PUT', '/books/{book}', 'books.update'],
            ['DELETE', '/books/{book}', 'books.destroy'],
            ['GET', '/genres', 'genres.index'],
            ['GET', '/genres/create', 'genres.create'],
            ['POST', '/genres', 'genres.store'],
            ['GET', '/genres/{genre}', 'genres.show'],
            ['GET', '/genres/{genre}/edit', 'genres.edit'],
            ['PUT', '/genres/{genre}', 'genres.update'],
            ['DELETE', '/genres/{genre}', 'genres.destroy'],
            ['POST', '/books/{book}/reviews', 'reviews.store'],
            ['GET', '/reviews/{review}/edit', 'reviews.edit'],
            ['PUT', '/reviews/{review}', 'reviews.update'],
            ['DELETE', '/reviews/{review}', 'reviews.destroy'],
            ['POST', '/reviews/{review}/like', 'reviews.like'],
            ['GET', '/favorites', 'favorites.index'],
            ['POST', '/books/{book}/favorites', 'favorites.toggle'],
            ['GET', '/ranking', 'ranking.index'],
            ['GET', '/books/isbn/{isbn}', 'books.isbn'],
            ['GET', '/reports', 'reports.index'],
            ['GET', '/reading-plans', 'reading-plans.index'],
            ['GET', '/reading-plans/create', 'reading-plans.create'],
            ['POST', '/reading-plans', 'reading-plans.store'],
            ['GET', '/reading-plans/{plan}/edit', 'reading-plans.edit'],
            ['PUT', '/reading-plans/{plan}', 'reading-plans.update'],
            ['DELETE', '/reading-plans/{plan}', 'reading-plans.destroy'],
            ['POST', '/reading-plans/{plan}/complete', 'reading-plans.complete'],
            ['GET', '/notifications', 'notifications.index'],
            ['POST', '/notifications/{id}/read', 'notifications.read'],
            ['GET', '/api/v1/books', 'api.v1.books.index'],
            ['GET', '/api/v1/books/{book}', 'api.v1.books.show'],
            ['POST', '/api/v1/books', 'api.v1.books.store'],
            ['PUT', '/api/v1/books/{book}', 'api.v1.books.update'],
            ['PATCH', '/api/v1/books/{book}', 'api.v1.books.update'],
            ['DELETE', '/api/v1/books/{book}', 'api.v1.books.destroy'],
        ])->mapWithKeys(fn (array $route): array => [
            "{$route[0]} {$route[1]}" => $route,
        ])->all();
    }

    /**
     * ログインが必要な Web ルート。
     *
     * @return array<string, array{string, string}> ケース名と、メソッド・URI
     */
    public static function authRouteProvider(): array
    {
        return collect(static::routeProvider())
            ->reject(fn (array $route): bool => in_array($route[2], ['books.index', 'books.show', 'ranking.index'], true))
            ->reject(fn (array $route): bool => str_starts_with($route[2], 'api.'))
            ->map(fn (array $route): array => [$route[0], $route[1]])
            ->all();
    }

    /**
     * ★応用機能の仮のルート（501 を返す）。本体を作った段階で、そのルートをここから外す。
     *
     * @return array<string, array{string, string}> ケース名と、メソッド・URI
     */
    public static function stubRouteProvider(): array
    {
        $names = [
            'books.isbn', 'reports.index',
            'reading-plans.index', 'reading-plans.create', 'reading-plans.store', 'reading-plans.edit',
            'reading-plans.update', 'reading-plans.destroy', 'reading-plans.complete',
            'notifications.index', 'notifications.read',
        ];

        return collect(static::routeProvider())
            ->filter(fn (array $route): bool => in_array($route[2], $names, true))
            ->map(fn (array $route): array => [$route[0], $route[1]])
            ->all();
    }

    /**
     * URI の `{book}` などを ID（1）に置き換えて、リクエストに使える URI にする。
     *
     * @param  string  $uri  `{book}` などを含む URI
     * @return string ID を入れた URI
     */
    private function concreteUri(string $uri): string
    {
        return preg_replace('/\{[^}]+\}/', '1', $uri);
    }

    /**
     * @dataProvider routeProvider
     */
    public function test_route_is_defined_with_method_uri_and_name(string $method, string $uri, string $name): void
    {
        $route = Route::getRoutes()->getByName($name);

        $this->assertNotNull($route, $name);
        $this->assertContains($method, $route->methods(), $name);
        $this->assertSame($uri, '/' . ltrim($route->uri(), '/'), $name);
    }

    public function test_books_index_route_does_not_exist_at_books_uri(): void
    {
        // POST /books はあるため、GET /books を開くと 404 ではなく 405 になる
        $hasGetBooks = collect(Route::getRoutes()->getRoutes())
            ->contains(fn ($route): bool => $route->uri() === 'books' && in_array('GET', $route->methods(), true));

        $this->assertFalse($hasGetBooks);
        $this->get('/books')->assertStatus(405);
    }

    public function test_books_create_is_registered_before_books_show(): void
    {
        $this->assertSame('books.create', Route::getRoutes()->match(request()->create('/books/create'))->getName());
    }

    /**
     * @dataProvider authRouteProvider
     */
    public function test_guest_is_redirected_to_login_for_auth_routes(string $method, string $uri): void
    {
        $this->call($method, $this->concreteUri($uri))->assertRedirect(route('login'));
    }

    /**
     * @dataProvider stubRouteProvider
     */
    public function test_authenticated_user_gets_not_implemented_for_stub_routes(string $method, string $uri): void
    {
        $this->actingAs(User::factory()->create())
            ->call($method, $this->concreteUri($uri))
            ->assertStatus(501);
    }

    public function test_default_api_user_route_is_removed(): void
    {
        $this->getJson('/api/user')->assertNotFound();
    }

    public function test_all_route_names_used_in_views_are_defined(): void
    {
        $names = collect(File::allFiles(resource_path('views')))
            ->flatMap(function ($file): array {
                preg_match_all("/route\('([^']+)'/", $file->getContents(), $matches);

                return $matches[1];
            })
            ->unique();

        $this->assertNotEmpty($names);
        $names->each(fn (string $name) => $this->assertTrue(Route::has($name), $name));
    }
}
