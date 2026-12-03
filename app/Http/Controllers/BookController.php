<?php

namespace App\Http\Controllers;

use App\Http\Requests\IndexBookRequest;
use App\Http\Requests\SearchBookByIsbnRequest;
use App\Http\Requests\StoreBookRequest;
use App\Http\Requests\UpdateBookRequest;
use App\Models\Book;
use App\Models\Genre;
use App\Services\GoogleBooksClient;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Arr;

/**
 * 書籍の一覧・詳細・登録・編集・削除（F-01〜F-05）。
 *
 * 一覧・詳細はログイン不要。登録・編集・削除はルートの `auth` ミドルウェアでログインを確かめ、
 * 編集・削除は BookPolicy で作成者だけに許す（`$this->authorize()`）。
 */
class BookController extends Controller
{
    /**
     * 書籍一覧を表示する（F-01）。キーワード・ジャンルでの絞り込みと、並び替えができる（F-26）。
     *
     * 10 件ずつ出す。並び順の指定が無ければ、登録日時の新しい順（Q-13・Q-50）。
     * ページ送りの URL には、指定した検索条件を引き継ぐ。
     *
     * @param  IndexBookRequest  $request  検索条件（不正な条件は取り除き済み、Q-95）
     * @return View 書籍一覧画面
     */
    public function index(IndexBookRequest $request): View
    {
        $conditions = collect($request->validated())->filter(fn (mixed $value): bool => filled($value));
        $genreId = $conditions->get('genre');

        $books = Book::search(
            $conditions->get('keyword'),
            $genreId === null ? null : (int) $genreId,
            $conditions->get('sort', 'newest'),
        )->appends($conditions->all());

        return view('books.index', ['books' => $books, 'genres' => Genre::orderBy('name')->get()]);
    }

    /**
     * 書籍詳細を表示する（F-02）。
     *
     * レビューは、投稿の新しい順に全件出す（Q-14・Q-50）。
     *
     * @param  Book  $book  表示する書籍
     * @return View 書籍詳細画面
     */
    public function show(Book $book): View
    {
        $book->load([
            'genres',
            'reviews' => fn ($query) => $query
                ->with(['user', 'likedByUsers'])
                ->orderByDesc('created_at')
                ->orderByDesc('id'),
        ]);

        return view('books.show', ['book' => $book]);
    }

    /**
     * 書籍登録画面を表示する（F-03）。
     *
     * @return View 書籍登録画面
     */
    public function create(): View
    {
        return view('books.create', ['genres' => Genre::orderBy('name')->get()]);
    }

    /**
     * 書籍を登録する（F-03）。
     *
     * 登録したら、その書籍の詳細へ移動する（Q-15）。
     *
     * @param  StoreBookRequest  $request  登録する書籍の項目（入力チェック済み）
     * @return RedirectResponse 登録した書籍の詳細への移動
     */
    public function store(StoreBookRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $book = Book::createWithGenres(
            ['user_id' => $request->user()->id, ...Arr::except($validated, 'genres')],
            $validated['genres'],
        );

        return redirect()->route('books.show', $book)->with('success', '書籍を登録しました。');
    }

    /**
     * 書籍編集画面を表示する（F-04）。
     *
     * @param  Book  $book  編集する書籍
     * @return View 書籍編集画面
     */
    public function edit(Book $book): View
    {
        $this->authorize('update', $book);

        return view('books.edit', [
            'book' => $book->load('genres'),
            'genres' => Genre::orderBy('name')->get(),
        ]);
    }

    /**
     * 書籍を更新する（F-04）。
     *
     * 入力チェックは認可より先に動く（Q-52）。更新したら、その書籍の詳細へ移動する（Q-15）。
     *
     * @param  UpdateBookRequest  $request  更新する書籍の項目（入力チェック済み）
     * @param  Book  $book  更新する書籍
     * @return RedirectResponse 更新した書籍の詳細への移動
     */
    public function update(UpdateBookRequest $request, Book $book): RedirectResponse
    {
        $this->authorize('update', $book);

        $validated = $request->validated();

        $book->updateWithGenres(Arr::except($validated, 'genres'), $validated['genres']);

        return redirect()->route('books.show', $book)->with('success', '書籍を更新しました。');
    }

    /**
     * 書籍を削除する（F-05）。
     *
     * 紐付くジャンル・お気に入り・レビュー・いいねは、外部キーの連鎖削除で一緒に消える（Q-12）。
     * 削除したら、書籍一覧へ移動する（Q-15）。読書計画がある書籍は削除せず、書籍一覧へ移動してエラーを出す
     * （Q-82・Q-108。書籍詳細には、エラーを出す場所が無い）。
     *
     * @param  Book  $book  削除する書籍
     * @return RedirectResponse 書籍一覧への移動
     */
    public function destroy(Book $book): RedirectResponse
    {
        $this->authorize('delete', $book);

        if ($book->readingPlans()->exists()) {
            return redirect()->route('books.index')->with('error', Book::HAS_READING_PLANS_MESSAGE);
        }

        $book->delete();

        return redirect()->route('books.index')->with('success', '書籍を削除しました。');
    }

    /**
     * ISBN から書籍情報を取得する（F-27）。
     *
     * Google Books API から取得した内容を JSON で返す。登録・編集画面の JavaScript が呼び、フォームに入れる。
     * 失敗（入力エラー・該当なし・通信の失敗・未ログイン）は、`Handler` が `error` を付けた JSON にする
     * （画面は、`error` が無い応答を成功として扱い、入力欄を空にするため）。
     *
     * @param  SearchBookByIsbnRequest  $request  ISBN の入力チェック（数字 13 桁）
     * @param  GoogleBooksClient  $client  Google Books API の取得
     * @return JsonResponse タイトル・著者・説明・画像URL・出版日（取れない項目は null）
     */
    public function searchByIsbn(SearchBookByIsbnRequest $request, GoogleBooksClient $client): JsonResponse
    {
        return response()->json($client->findByIsbn($request->validated('isbn')));
    }
}
