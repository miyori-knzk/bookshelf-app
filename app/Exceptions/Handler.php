<?php

namespace App\Exceptions;

use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;
use Throwable;

class Handler extends ExceptionHandler
{
    /**
     * The list of the inputs that are never flashed to the session on validation exceptions.
     *
     * @var array<int, string>
     */
    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
    ];

    /**
     * ログに残さない例外。ISBN 検索の失敗は、`GoogleBooksClient` が原因をログに残すため、二重にしない。
     *
     * @var array<int, class-string<Throwable>>
     */
    protected $dontReport = [
        GoogleBooksNotFoundException::class,
        GoogleBooksUnavailableException::class,
        GoogleBooksRejectedException::class,
    ];

    /**
     * Register the exception handling callbacks for the application.
     *
     * 公開API（`/api/` の URL）のエラーは、メッセージを `error` に入れ、日本語にして JSON で返す（Q-53・Q-79。`docs/error-handling.md`）。
     * 公開API の 401（トークンが無い・正しくない）と 403（登録者ではない）も同じ形で返す（Q-127）。
     * ISBN 検索（`/books/isbn/` の URL）の失敗も `error` に入れて返す（Q-101）。登録・編集画面は、`error` が無い応答を
     * 成功として扱い、入力欄を空にするため。Web のエラー画面は、それ以外は変えない。
     */
    public function register(): void
    {
        $this->reportable(function (Throwable $e) {
            //
        });

        // ModelNotFoundException は、ここに届く前に NotFoundHttpException に変わっている（前の例外として残る）
        $this->renderable(function (NotFoundHttpException $e, Request $request): ?JsonResponse {
            if (! $this->isApiRequest($request)) {
                return null;
            }

            $error = $e->getPrevious() instanceof ModelNotFoundException
                ? '書籍が見つかりません。'
                : '指定されたURLは存在しません。';

            return response()->json(['error' => $error], 404);
        });

        $this->renderable(fn (GoogleBooksNotFoundException $e): JsonResponse => response()->json(
            ['error' => '該当する書籍が見つかりません。'], 404
        ));

        $this->renderable(fn (GoogleBooksUnavailableException $e): JsonResponse => response()->json(
            ['error' => '書籍情報の取得に失敗しました。時間をおいて、もう一度お試しください。'], 502
        ));

        $this->renderable(fn (GoogleBooksRejectedException $e): JsonResponse => response()->json(
            ['error' => 'ISBN検索を利用できません。管理者にお問い合わせください。'], 500
        ));

        // AuthorizationException は、ここに届く前に AccessDeniedHttpException に変わっている
        $this->renderable(fn (AccessDeniedHttpException $e, Request $request): ?JsonResponse => $this->apiError(
            $request, 'この書籍を操作する権限がありません。', $e
        ));

        $this->renderable(fn (MethodNotAllowedHttpException $e, Request $request): ?JsonResponse => $this->apiError(
            $request, 'このメソッドには対応していません。', $e
        ));

        $this->renderable(fn (TooManyRequestsHttpException $e, Request $request): ?JsonResponse => $this->apiError(
            $request, 'リクエストが多すぎます。しばらくしてからもう一度お試しください。', $e
        ));
    }

    /**
     * 公開API は、`Accept` ヘッダーが無くても、エラーを必ず JSON で返す（入力エラーのリダイレクトを含む）。
     *
     * @param  Request  $request  受け付けたリクエスト
     * @param  Throwable  $e  起きた例外
     * @return bool JSON で返すなら true
     */
    protected function shouldReturnJson($request, Throwable $e): bool
    {
        return $this->isApiRequest($request) || parent::shouldReturnJson($request, $e);
    }

    /**
     * 公開API で、トークンが無い・正しくないときは、`Accept` に関係なく、`error` を付けた 401 で返す（Q-127）。
     * ISBN 検索で、未ログインのまま JSON を求められたときも、`error` を付けた 401 で返す（Q-101）。
     * 画面の JavaScript が `error` で失敗を判断するため。JSON を求めない未ログインは、これまでどおりログイン画面へ移動する。
     *
     * @param  Request  $request  受け付けたリクエスト
     * @param  AuthenticationException  $exception  認証の例外
     * @return Response 401 の JSON、またはログイン画面への移動
     */
    protected function unauthenticated($request, AuthenticationException $exception): Response
    {
        if ($this->isApiRequest($request)) {
            return response()->json(['error' => '認証が必要です。'], 401);
        }

        if ($this->isIsbnSearchRequest($request) && $request->expectsJson()) {
            return response()->json(['error' => 'ログインしてからお試しください。'], 401);
        }

        return parent::unauthenticated($request, $exception);
    }

    /**
     * 公開API・ISBN 検索の予期しないエラー（500）は、詳細を返さず、日本語の `error` だけを返す。
     * 開発中（`APP_DEBUG=true`）は、Laravel 標準のまま詳細を返す。
     *
     * @param  Request  $request  受け付けたリクエスト
     * @param  Throwable  $e  起きた例外
     * @return JsonResponse エラーの JSON の応答
     */
    protected function prepareJsonResponse($request, Throwable $e): JsonResponse
    {
        if ($this->usesErrorKey($request) && ! config('app.debug') && ! $e instanceof HttpExceptionInterface) {
            return response()->json(['error' => 'サーバーでエラーが発生しました。'], 500);
        }

        $response = parent::prepareJsonResponse($request, $e);

        return $this->usesErrorKey($request) ? $this->renameMessageToError($response) : $response;
    }

    /**
     * 公開API・ISBN 検索の入力エラー（422）は、Laravel 標準の `message` を `error` に変えて返す（`errors` はそのまま）。
     *
     * @param  Request  $request  受け付けたリクエスト
     * @param  ValidationException  $exception  入力チェックの例外
     * @return JsonResponse 入力エラーの JSON の応答
     */
    protected function invalidJson($request, ValidationException $exception): JsonResponse
    {
        $response = parent::invalidJson($request, $exception);

        return $this->usesErrorKey($request) ? $this->renameMessageToError($response) : $response;
    }

    /**
     * 公開API の URL（`/api/` から始まる）へのリクエストか。
     *
     * @param  Request  $request  受け付けたリクエスト
     * @return bool 公開API へのリクエストなら true
     */
    private function isApiRequest(Request $request): bool
    {
        return $request->is('api/*');
    }

    /**
     * ISBN 検索の URL（`/books/isbn/` から始まる）へのリクエストか。
     *
     * @param  Request  $request  受け付けたリクエスト
     * @return bool ISBN 検索へのリクエストなら true
     */
    private function isIsbnSearchRequest(Request $request): bool
    {
        return $request->is('books/isbn/*');
    }

    /**
     * 失敗のメッセージを `error` に入れて返す URL（公開API と ISBN 検索）へのリクエストか。
     *
     * @param  Request  $request  受け付けたリクエスト
     * @return bool `error` で返す URL なら true
     */
    private function usesErrorKey(Request $request): bool
    {
        return $this->isApiRequest($request) || $this->isIsbnSearchRequest($request);
    }

    /**
     * 公開API のとき、指定した `error` の JSON を、例外のステータス・ヘッダーで返す。Web のときは `null`。
     *
     * @param  Request  $request  受け付けたリクエスト
     * @param  string  $error  `error` に入れる文言
     * @param  HttpExceptionInterface  $e  ステータスとヘッダーを持つ例外
     * @return ?JsonResponse 公開API なら `error` の JSON の応答、Web なら null
     */
    private function apiError(Request $request, string $error, HttpExceptionInterface $e): ?JsonResponse
    {
        if (! $this->isApiRequest($request)) {
            return null;
        }

        return response()->json(['error' => $error], $e->getStatusCode(), $e->getHeaders());
    }

    /**
     * Laravel 標準の JSON の `message` を、`error` に変える（キーの順番は変えない）。
     *
     * @param  JsonResponse  $response  Laravel 標準の JSON の応答
     * @return JsonResponse `message` を `error` に変えた応答（`message` が無ければ、そのまま）
     */
    private function renameMessageToError(JsonResponse $response): JsonResponse
    {
        $data = $response->getData(true);

        if (! array_key_exists('message', $data)) {
            return $response;
        }

        $renamed = collect($data)->mapWithKeys(
            fn (mixed $value, int|string $key): array => [$key === 'message' ? 'error' : $key => $value]
        );

        return $response->setData($renamed->all());
    }
}
