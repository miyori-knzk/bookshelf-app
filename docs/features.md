# 機能一覧

`docs/requirements.md`（以下「要件」）と `resources/views/` 配下のビュー（以下「ビュー」）を突き合わせて整理したもの。
基本機能（段階 0〜8）と、★応用機能（段階 9〜15）は実装済み。
未確定の点は `docs/questions.md` の確認事項（Q-xx）を参照。

## 設計書

| 種類     | 設計書                        | 内容                           |
| -------- | ----------------------------- | ------------------------------ |
| 画面     | `docs/screen-list.md`         | 画面一覧                       |
|          | `docs/screen-transitions.md`  | 画面遷移図                     |
|          | `docs/screen-items.md`        | 画面項目定義                   |
|          | `docs/screen-input-checks.md` | 入力チェックとエラーメッセージ |
| データ   | `docs/er-diagram.md`          | ER図                           |
|          | `docs/table-definitions.md`   | テーブル定義書                 |
|          | `docs/crud-matrix.md`         | CRUD表                         |
| 処理     | `docs/permission-matrix.md`   | 権限マトリクス                 |
|          | `docs/routing.md`             | ルーティング                   |
|          | `docs/api-spec.md`            | 公開API 仕様                   |
|          | `docs/state-transitions.md`   | 状態遷移図（★応用機能の読書計画） |
|          | `docs/sequence-diagrams.md`   | シーケンス図                   |
|          | `docs/error-handling.md`      | 例外方針                       |
| そのほか | `docs/questions.md`           | 確認事項                       |
|          | `docs/validation-rules.md`    | バリデーションルール           |
|          | `docs/acceptance-criteria.md` | 受け入れ条件                   |
|          | `docs/test-viewpoints.md`     | テスト観点                     |

## 機能一覧

### 書籍

| ID   | 機能名         | 概要                                                                                                     | 認証 / 認可          | 画面・ルート                                   | 根拠                                                    |
| ---- | -------------- | -------------------------------------------------------------------------------------------------------- | -------------------- | ---------------------------------------------- | ------------------------------------------------------- |
| F-01 | 書籍一覧表示   | 全書籍を最新順に 10 件/ページで表示。各書籍に画像・タイトル・著者・ジャンル・平均評価（★と数値）を表示 | 不要                 | PG01 `GET /`（`books.index`。`GET /books` は作らない） | 要件 PG01、`books/index.blade.php`                      |
| F-02 | 書籍詳細表示   | 書籍情報・ジャンル・レビュー一覧を表示。お気に入り・いいね・レビュー投稿の操作を置く                     | 不要                 | PG02 `GET /books/{book}`（`books.show`）       | 要件 PG02、`books/show.blade.php`                       |
| F-03 | 書籍登録       | タイトル・著者・ISBN・出版日・説明・画像URL・ジャンル（チェックボックス）を入力して登録                  | 必要                 | PG03 `GET /books/create`、`books.store`        | 要件 PG03・DR01・DR03、`books/create`・`_form`          |
| F-04 | 書籍編集       | 登録内容とジャンルの紐付けを更新                                                                         | 必要＋作成者のみ     | PG04 `GET /books/{book}/edit`、`books.update`  | 要件 PG04、`books/edit`・`_form`、`show` の `@can('update')` |
| F-05 | 書籍削除       | 確認ダイアログを出してから削除                                                                           | 必要＋作成者のみ     | `books.destroy`（DELETE）                      | `books/show.blade.php` の `@can('delete')`・削除フォーム |

### ジャンル

| ID   | 機能名         | 概要                                                   | 認証 / 認可 | 画面・ルート                                       | 根拠                                                 |
| ---- | -------------- | ------------------------------------------------------ | ----------- | -------------------------------------------------- | ---------------------------------------------------- |
| F-06 | ジャンル一覧   | ジャンル名と各ジャンルの書籍数を表示。編集・削除の操作を置く | 必要        | PG05 `GET /genres`（`genres.index`）               | 要件 PG05、`genres/index.blade.php`                  |
| F-07 | ジャンル詳細   | 選んだジャンルの書籍を 10 件/ページで表示              | 必要        | PG06 `GET /genres/{genre}`（`genres.show`）        | 要件 PG06、`genres/show.blade.php`                   |
| F-08 | ジャンル登録   | ジャンル名（ユニーク）を登録                           | 必要        | PG07 `GET /genres/create`、`genres.store`          | 要件 PG07・DR02、`genres/create.blade.php`           |
| F-09 | ジャンル編集   | ジャンル名を更新                                       | 必要        | PG08 `GET /genres/{genre}/edit`、`genres.update`   | 要件 PG08、`genres/edit.blade.php`                   |
| F-10 | ジャンル削除   | 確認ダイアログを出してから削除。失敗時はエラーメッセージを表示 | 必要        | `genres.destroy`（DELETE）                         | `genres/index.blade.php` の削除フォーム・`session('error')` |

### レビュー・いいね・お気に入り

| ID   | 機能名                   | 概要                                                           | 認証 / 認可      | 画面・ルート                                          | 根拠                                                  |
| ---- | ------------------------ | -------------------------------------------------------------- | ---------------- | ----------------------------------------------------- | ----------------------------------------------------- |
| F-11 | レビュー投稿             | 書籍詳細で評価（1〜5）とコメントを投稿                         | 必要             | `reviews.store`（POST、`$book` を受け取る）           | 要件 DR04、`books/show.blade.php` の投稿フォーム      |
| F-12 | レビュー編集             | 評価とコメントを更新                                           | 必要＋投稿者のみ | PG09 `GET /reviews/{review}/edit`、`reviews.update`   | 要件 PG09、`reviews/edit.blade.php`                   |
| F-13 | レビュー削除             | 確認ダイアログを出してから削除                                 | 必要＋投稿者のみ | `reviews.destroy`（DELETE）                           | `books/show.blade.php` の `@can('delete', $review)`   |
| F-14 | レビューいいね（切替）   | いいね／取り消しを切り替え、件数を表示。未ログインならログイン画面へ | 必要             | `reviews.like`（POST）                                | 要件 DR06、`books/show.blade.php` のいいねボタン      |
| F-15 | お気に入り（切替）       | 書籍のお気に入り登録／解除を切り替え。未ログインならログイン画面へ | 必要             | `favorites.toggle`（POST）                            | 要件 DR05、`books/show`・`favorites/index` のハートボタン |
| F-16 | お気に入り一覧           | 自分のお気に入り書籍を 10 件/ページで表示。一覧から解除も可能  | 必要             | PG10 `GET /favorites`（`favorites.index`）            | 要件 PG10、`favorites/index.blade.php`                |
| F-17 | 評価ランキング           | レビューの平均評価 TOP10 を表示（平均評価・レビュー件数つき）  | 不要             | PG11 `GET /ranking`（`ranking.index`）                | 要件 PG11、`ranking/index.blade.php`                  |

### 認証

| ID   | 機能名     | 概要                                                   | 認証 / 認可 | 画面・ルート                         | 根拠                                                  |
| ---- | ---------- | ------------------------------------------------------ | ----------- | ------------------------------------ | ----------------------------------------------------- |
| F-18 | 会員登録   | お名前・メールアドレス・パスワード（確認つき）で登録   | 不要        | PG13 `GET /register`、`register`（POST） | 要件 PG13・DR07、`auth/register.blade.php`            |
| F-19 | ログイン   | メールアドレスとパスワードでログイン（セッション認証） | 不要        | PG12 `GET /login`、`login`（POST）   | 要件 PG12、`auth/login.blade.php`                     |
| F-20 | ログアウト | ナビゲーションのメニューからログアウト                 | 必要        | `logout`（POST）                     | `layouts/navigation.blade.php`（要件の画面定義には記載なし） |

### 公開API（JSON。一覧・詳細は認証なし。登録・更新・削除はトークン認証（F-38））

| ID   | 機能名           | 概要                     | 認証 | エンドポイント                | 根拠                         |
| ---- | ---------------- | ------------------------ | ---- | ----------------------------- | ---------------------------- |
| F-21 | API 書籍一覧取得 | 書籍の一覧を JSON で返す | 不要 | `GET /api/v1/books`           | 要件「APIエンドポイント一覧」 |
| F-22 | API 書籍詳細取得 | 書籍 1 件を JSON で返す  | 不要 | `GET /api/v1/books/{book}`    | 同上                         |
| F-23 | API 書籍登録     | 書籍を新しく登録する     | 必要（トークン、F-38） | `POST /api/v1/books`          | 同上                         |
| F-24 | API 書籍更新     | 書籍を更新する           | 必要（トークン）＋登録者のみ（F-38） | `PUT`・`PATCH /api/v1/books/{book}` | 同上                         |
| F-25 | API 書籍削除     | 書籍を削除する           | 必要（トークン）＋登録者のみ（F-38） | `DELETE /api/v1/books/{book}` | 同上                         |

### ★応用機能（段階 9〜15）

| ID   | 機能名                     | 概要                                                                                   | 認証 / 認可      | 画面・ルート                                                   | 根拠                                                               |
| ---- | -------------------------- | -------------------------------------------------------------------------------------- | ---------------- | -------------------------------------------------------------- | ------------------------------------------------------------------ |
| F-26 | 書籍の検索・絞り込み・並び替え | 書籍一覧に、キーワード検索・ジャンルでの絞り込み・並び替えを足し、条件をページ送りに引き継ぐ | 不要             | PG01（`books.index`）                                          | 要件 ★PG01、`books/index.blade.php`                                |
| F-27 | ISBN 検索                  | ISBN から Google Books API で書籍情報を取得し、書籍の登録・編集フォームに入れる        | 必要             | PG03・PG04、`GET /books/isbn/{isbn}`                           | 要件 ★PG03、「外部API連携」、`books/create`・`books/edit`          |
| F-28 | 読書計画一覧               | 自分の読書計画を一覧表示し、状態で絞り込む                                             | 必要             | PG15 `GET /reading-plans`（`reading-plans.index`）             | 要件 ★PG15・★DR09、`reading-plans/index.blade.php`                 |
| F-29 | 読書計画作成               | 書籍と期日を指定して、読書計画を登録                                                   | 必要             | PG16 `GET /reading-plans/create`、`reading-plans.store`        | 要件 ★PG16、`reading-plans/create.blade.php`                       |
| F-30 | 読書計画編集               | 期日を変更                                                                             | 必要＋所有者のみ | PG17 `GET /reading-plans/{plan}/edit`、`reading-plans.update`  | 要件 ★PG17、`reading-plans/edit.blade.php`                         |
| F-31 | 読書計画削除               | 確認ダイアログを出してから削除                                                         | 必要＋所有者のみ | `reading-plans.destroy`（DELETE）                              | `reading-plans/index.blade.php` の削除フォーム                     |
| F-32 | 読書計画の読了             | 読書計画を読了にする                                                                   | 必要＋所有者のみ | `reading-plans.complete`（POST）                               | `reading-plans/index.blade.php` の「読了する」                     |
| F-33 | 読書計画の日次バッチ       | 毎日の定刻に、期日を経過した読書計画の状態を自動で変え、条件を満たす計画にリマインダー通知を出す | －（バッチ）     | Console Command + Schedule                                     | 要件「Schedule + Console Command」「Notification facade」、要件シート（日次バッチ） |
| F-34 | 通知一覧                   | 自分の通知を一覧表示し、ナビゲーションに未読件数を出す                                 | 必要             | PG18 `GET /notifications`（`notifications.index`）             | 要件 ★PG18・★DR10、`notifications/index`・`layouts/navigation`     |
| F-35 | 通知の既読化               | 通知を 1 件ずつ既読にする                                                              | 必要＋本人のみ   | `notifications.read`（POST）                                   | 要件 ★PG18、`notifications/index.blade.php`                        |
| F-36 | マイ読書レポート           | 自分の読書統計（総レビュー数・読了冊数・平均評価・評価分布・高評価書籍・ジャンル別の傾向）を表示 | 必要             | PG14 `GET /reports`（`reports.index`）                         | 要件 ★PG14、「Collectionメソッド活用」、`reports/index.blade.php`  |
| F-37 | API トークン発行           | 公開API の書き込みに使うトークンを、tinker で発行・失効する（コードは作らない）         | サーバーで tinker を打つ人（アプリの認証ではない） | `./vendor/bin/sail artisan tinker`（手順は `docs/acceptance-criteria.md`「トークンの準備」） | `docs/questions.md` Q-35・Q-126（要件に発行手段の記載は無い）      |
| F-38 | 公開API の認証・認可       | F-23〜F-25 を Sanctum のトークン認証にし、更新・削除は BookPolicy で所有者だけに許す   | 必要＋所有者のみ（登録は認証のみ） | `POST /api/v1/books`、`PUT`・`PATCH`・`DELETE /api/v1/books/{book}` | 要件「APIエンドポイント一覧」の認証（応用）列、「Sanctum APIトークン認証」（Bearer トークン・未認証と認可エラーの HTTP ステータス）、Q-127・Q-128 |

## 実装の順序

依存の向きに沿って、段階ごとに動く画面を作っていく。各段階は、機能ごとにブランチを切って main にマージする。段階ごとに、テストを書いて `docs/acceptance-criteria.md` の該当する行を試してから次へ進む。

- 認証が先。ジャンル・お気に入り・書籍登録は、ログインが前提になる。
- ジャンルは書籍より先。書籍登録フォームのジャンル（チェックボックス）に必要になる。
- 書籍詳細（F-02）のビューは、レビュー・いいね・お気に入り・書籍の編集・削除のルート名を `route()` で呼ぶ。ルート名が無いと表示時にエラーになるため、全ルートを段階 0 で先に定義する。
- 公開API は機能の中で最後。書籍のモデルと入力チェックを使い回す。
- README は、実装がすべて終わってからまとめて書く（Q-36）。

| 段階 | 作るもの                                                                                     | 機能          |
| ---- | -------------------------------------------------------------------------------------------- | ------------- |
| 0-1  | Fortify の導入、`RouteServiceProvider::HOME` を `/` に変更（Q-08）、2 段階認証のマイグレーションを削除（Q-38）、`locale` を `ja` に変更（Q-42）、`timezone` を `Asia/Tokyo` に変更（Q-51）、`lang/` の追加（Q-42・Q-53） | －            |
| 0-2  | 全ルートの定義（`docs/routing.md`）。本体は各段階で埋める。`/` を差し替えるのと同時に `welcome.blade.php` を削除（Q-01） | －            |
| 0-3  | マイグレーション、モデルとリレーション、ファクトリー、シーダー 6 本                          | －            |
| 1    | 認証（会員登録・ログイン・ログアウト）                                                       | F-18〜F-20    |
| 2    | ジャンル（一覧・詳細・登録・編集・削除。書籍が紐付いていると削除させない）                   | F-06〜F-10    |
| 3    | 書籍（一覧・詳細・登録・編集・削除）                                                         | F-01〜F-05    |
| 4    | レビュー（投稿・編集・削除）                                                                 | F-11〜F-13    |
| 5    | いいね・お気に入り（いいね切替・お気に入り切替・お気に入り一覧）                             | F-14〜F-16    |
| 6    | 評価ランキング                                                                               | F-17          |
| 7    | 公開API（書籍の一覧・詳細・登録・更新・削除）                                                | F-21〜F-25    |
| 8    | README（要件「README.md記載内容」の項目と、開発ルールの例外（Q-36））                        | －            |
| 9-1  | `reading_plans`・`notifications` のマイグレーション、`books` の `published_date` の nullable 化（`isbn` は必須のまま、Q-80） | －            |
| 9-2  | Advanced 版 Blade の反映、応用機能のルートの仮定義、画面の表示に必要な最小限の対応、`welcome.blade.php` の削除（Q-01） | －            |
| 9-3  | Google Books API キーの環境設定                                                              | －            |
| 9-4  | Sanctum の設定の確認                                                                         | －            |
| 9-5  | 既存コードの型宣言・PHPDoc・Collection 化のリファクタ                                        | －            |
| 9-6  | FormRequest の応用差分対応（書籍の必須項目の任意化）                                         | －            |
| 9-7  | 応用版シーダー（`BookSeeder`・`ReviewSeeder` の変更、`ReadingPlanSeeder` の追加、`ReviewLikeSeeder` の対応（Q-81）、`SeederTest` と TP-16-12 の修正） | －            |
| 10   | 書籍一覧の検索・ジャンル絞り込み・並び替え                                                   | F-26          |
| 11   | ISBN 検索（Google Books API を `Http` で呼び、テストは `Http::fake()`）                      | F-27          |
| 12   | 読書計画（一覧・作成・編集・削除・読了。状態は Enum と cast）                                | F-28〜F-32    |
| 13   | 日次バッチ（期日を経過した読書計画の状態の変更と、リマインダー通知。Command と Schedule）、通知一覧・既読化 | F-33〜F-35    |
| 14   | マイ読書レポート（集計は Collection）                                                        | F-36          |
| 15   | 公開API の認証・認可（`auth:sanctum`、`BookPolicy`、登録者は `user_id` ではなくトークンの利用者にする。トークンの発行・失効は tinker で行い、コードは作らない（Q-126）） | F-37・F-38    |
| 16   | 仕上げ（README の更新、カバレッジ 80% 以上の確認、環境構築手順の通し確認）                   | －            |

- 段階 0-1〜0-3 は、それぞれ別のイシュー・ブランチ・PR にする。0-1 と 0-2 は互いに依存しないので、順番は入れ替えてよい。0-3 は 0-1 の後。
- 段階 0-2 の仮実装：コントローラーは、本体を作る段階まで `abort(501)` を返す。`Book` などのモデルは段階 0-3 までできないため、仮のメソッドは引数なしにし、本体を作る段階で型を付ける。`books.index` だけは、ログイン後の移動先を表示するため、空の一覧を渡して `books/index` を返す（段階 3 までは、書籍があっても「書籍が登録されていません。」と出る）。
- 段階 0-2 のテスト：`/` の差し替えで `tests/Feature/ExampleTest.php` が前提を失うため削除する。サンプルの `tests/Unit/ExampleTest.php` も一緒に削除する。単体テストは後の段階で追加するため、最初の単体テストができるまでは、`tests/Unit/` を残すために `.gitkeep` を置く（`phpunit.xml` の `Unit` スイートが指している）。その後、モデルのリレーションのテストを `tests/Feature/Models/` から `tests/Unit/Models/` に移し（要件「テスト要件」の単体テスト）、`.gitkeep` は削除した。`tests/TestCase.php` で `withoutVite()` を呼び、画面を返すテストをビルドなしで動くようにする。
- 段階 0-2 の仮実装のテスト：`RouteDefinitionTest` には、仮実装（`abort(501)`）を前提にしたテスト（`test_authenticated_user_gets_not_implemented_for_stub_routes`・`test_public_routes_do_not_require_login`）があった。ルートの本体を作った段階で、そのルートをこれらの対象から外し、本来のテスト（正しい画面が出るなど）をその段階の `*ControllerTest` に書く。外し忘れると、501 を期待するテストが失敗する。段階 5 で、ログインが必要なルートの仮実装がなくなったため、`test_authenticated_user_gets_not_implemented_for_stub_routes` と、その対象を決める `stubRouteProvider` は削除した。残る `test_public_routes_do_not_require_login` は、段階 6 で `/ranking` を対象から外し、対象は `/api/v1/books` だけになった。段階 7 でそのルートが 501 でなくなり、対象が空になったため、このテストも削除した。公開API のログイン不要は、`tests/Feature/Api/V1/BookControllerTest.php` の `*_needs_neither_login_nor_csrf_token` で確かめていたが、段階 15 で書き込みにトークンが必要になったため、この 3 件は削除した。書き込みにトークンが必要なこと（401・403 など）は、`tests/Feature/Api/V1/BookAuthTest.php` で確かめる。CSRF トークンが要らないことは、`api` のミドルウェアに CSRF の確認が無いことによる（受け入れ条件 AC-15-16〜15-18 の送信で確かめる）。一覧・詳細（`GET`）がトークン無しで通ることは、`BookAuthTest` の `test_reading_needs_no_token` で確かめる。
- 段階 0-3 のシーダー：要件に無い内容（レビューのコメントと配分、書籍の説明文、お気に入り、いいね）は、案を作って確認を取ってから実装する。
- AC-2-4 は書籍登録画面が前提のため、段階 1 の PR には「段階 3 で判定」と書き、段階 3 の PR で判定する。
- 段階 3 の書籍詳細は、レビュー・いいね・お気に入りの本体ができるまで、投稿・切替の操作は動かない（ルート名は 0-2 で揃っている）。段階 5 の後に詳細画面を通しで確かめる。
- 段階 3 のテスト：段階 0-2 の `tests/Feature/RouteDefinitionTest.php` にある `test_top_page_shows_empty_book_list` は、`tests/Feature/BookControllerTest.php` に移す（TP-3-6）。書籍が無いときの一覧のテストとして残し、書籍がある場合のテスト（TP-3-5 など）は同じファイルに足す。
- 段階 9 以降（★応用機能）も、段階ごとにイシュー・ブランチ・PR を分け、該当する設計書とテストを同じ作業で直す。設計書に決めが無い点は、その段階の着手時に確認して `docs/questions.md` に足す。
- 段階 9-1 は 9-2 より先にする。反映後のナビゲーションが、ログイン中の全画面で通知テーブルを読むため。
- 段階 9-2 の仮実装：★応用機能のルートは、本体を作る段階まで 501 を返す。本体を作った段階で、そのルートを `RouteDefinitionTest` の 501 の対象から外す。ISBN 検索だけは `error` を付けて返した（Q-85）。この仮の応答は、段階 11 で本体に置き換えた。失敗時の応答（未ログイン・予期しない例外を含む）には `error` を入れる（ビューは `error` が無いと成功として扱い、入力欄を空にするため）。
- 段階 9-4：Sanctum（v3.3.3）は最初のコミットから導入済みで、直す設定は無かった。`User` の `HasApiTokens`、`personal_access_tokens` のマイグレーション（パッケージ標準と一致）、`sanctum` ガード（パッケージが登録するため、`config/auth.php` には書かない）を確かめた。トークンの発行と、一時的な仮ルートでの `auth:sanctum` の認証（正しいトークンは通る。トークン無し・でたらめは 401 で、`Accept` ヘッダーが無くてもログイン画面へ移動しない）が動くことも確かめた。公開API への認証の適用は段階 15 で行う。
- 段階 9-4：`tinker` で `User` を使うと、`HasApiTokens::createToken()` の非推奨の警告（`null` を省略値にする引数の型に `?` が無い書き方。PHP 8.4 から非推奨）が出る。Sanctum 3.3.3（3 系の最新）のコードによるもので、トークンの発行と認証は動く。`vendor/` は直さない。
- 段階 9-5：PHPDoc は、自分たちで中身を書いたメソッドに付けた。引数と戻り値には日本語の説明を付ける（`void`・`never` に `@return` は付けない）。`tests/` は `test_` で始まらないメソッドだけ（Q-87）。Laravel・Fortify が生成して中身を変えていないメソッドには足さず、Laravel が初めから書く英語の説明は訳していない（Q-88）。後の段階で足すメソッドも、同じ基準で書く。
- 段階 9-5：型宣言は、コントローラー・モデル・FormRequest・Policy に欠けが無いことを確かめた。例外ハンドラーが親クラスを上書きするメソッドの `$request` は、親に型が無いため付けない。無名関数には型を新しく付けない（Q-89）。Collection への書き換えは例外ハンドラーの配列関数だけで、雛形の `foreach` とテストの `while` は残した（Q-90）。
- 段階 10：キーワードとジャンルの絞り込みは、公開API と同じ処理（`Book::filter()`）を使う。評価順だけは、生 SQL を使わず小数第 2 位に丸めた平均で並べるため、条件に合う書籍を全部読んで PHP の Collection で並べる（ランキングと同じ比較）。書籍が大きく増えたら見直す。
- 段階 10：公開API の検索の `genre_id` は、Web の `genre` と名前が違うまま残した。そろえるのは、後で余裕があれば行う。
- 段階 11：ISBN 検索は、`GoogleBooksClient`（`app/Services/`）が Google Books API を `Http` で呼び、整えた内容を返す。入力チェックは FormRequest（`SearchBookByIsbnRequest`）で、数字 13 桁だけを許す（画面の JavaScript は文字数だけを確かめる）。失敗は例外にし、`error` を付けた JSON にするのは `Handler` に集める（コントローラーでは捕まえない）。文言とステータスは Q-101、表は `docs/error-handling.md`「ISBN 検索の扱い」。
- 段階 11：出版日は `YYYY-MM-DD` に補う（Q-98）。取れない項目は `null` で返し、タイトルが取れない、または応答の ISBN-13 が検索した番号と違えば該当なしにする（Google は、チェックディジットの合わない番号に、近い番号の別の本を返すため。先頭の 1 件だけを、ISBN-13 だけで照合する）。著者は「・」でつなぎ、説明の HTML タグを取り除き、画像URL は https にする（Q-99）。キー（`GOOGLE_BOOKS_API_KEY`）が未設定でも、キーを付けずに呼ぶ（Q-100）。
- 段階 11：Google Books に通信する受け入れ条件（AC-5-8・AC-6-4・AC-5-10）を試すには、本物の Google Books への通信と、API キー（`.env` の `GOOGLE_BOOKS_API_KEY`）が要る。キー無しは、上限超過（429）になりやすい（Q-100）。テストは `Http::fake()` で、本物には通信しない。
- 段階 9-6 は 9-1 の後。11 は 9-2・9-3・9-6 の後。12 は 9-2 の後。13・14 は 12 の後。15 は 9-4・9-6 の後。16 は最後。
- 段階 10・11・12・15 は互いに依存しないので、順番を入れ替えてよい。
- 段階 9-7 は 9-1 の後で、10 より前にする。シーダーの内容は要件「シーディング」（★BookSeeder・★ReviewSeeder・★ReadingPlanSeeder）による。受け入れ条件の応用編は、このシーダーを前提にする。
- 段階 9-7：シーダーは、テーブルを作った直後の空の DB に 1 回だけ実行する前提（Q-93）。読書計画は、書籍の 1〜6 冊目に順に割り当てる。`ReadingPlan` モデルは `$fillable` だけを作った。Enum・cast・リレーション・ファクトリーは段階 12 で足す。
- 段階 12：段階 9-1 のテストで `reading_plans` に使った `DB::table()` は、`ReadingPlan` モデルに書き換えた。知らない状態を DB が拒むことを確かめる 1 件は、Enum の変換が DB より先に弾くため、`setRawAttributes()` で変換を通さずに保存する。
- 段階 12：重複を止めるのは、同じ利用者・同じ書籍の進行中の計画だけにする（お客さんの回答、Q-84）。`reading_plans` の `(user_id, book_id)` のユニーク制約は付けず、入力チェックで守る。段階 12 の実装（状態を問わず 1 件）から #72 で変えた。同じセッションのほぼ同時の送信は `->block()` で防ぐ（Q-120）。
- 段階 12：読書計画がある書籍も削除でき、読書計画と通知は DB の cascade で消す（お客さんの回答、Q-82・Q-117）。段階 12 の実装（削除の前に確かめて止める）から #72 で変えた。`notifications` に `reading_plan_id` の列と外部キーを足し、値は `ReadingPlanChannel` で入れる。マイグレーションは、既存のファイルを直す（DB は入れ直す）。期日・並び順・読了後の操作などの決めは Q-102〜Q-110。状態は `App\Enums\ReadingPlanStatus` で、色のクラス名もここに書くため、`tailwind.config.js` の `content` に `app/Enums` を足した。
- 段階 13：日次バッチは、コマンド `reading-plans:daily`（`RunReadingPlanDailyBatch`）が `ReadingPlanDailyBatch`（`app/Services/`）を呼ぶ。期限切れへの変更と通知は、1 つの `DB::transaction()` にまとめる（Q-119）。通知は `ReadingPlanReminder`（データベースだけ）で、種類と文面は `App\Enums\ReminderTiming`。時刻・対象・重複・一覧と既読化の決めは Q-111〜Q-117。
- 段階 13：スケジューラーは `./vendor/bin/sail artisan schedule:work` を手で動かし、`compose.yaml` は変えない（Q-118）。手順は README に書いてある。
- 段階 14：集計は `ReadingReport`（`app/Services/`）が、自分のレビュー（`User::reviews()`、書籍とジャンルをまとめて読む）から、Collection のメソッドで行い、ビューが使う `$stats` を返す。読了冊数は、自分がレビューした書籍の数で、同じ書籍は 1 冊（お客さんの回答、Q-121）。同点の並び順は Q-122、同じ書籍の複数レビューは Q-123（高評価書籍に 1 回だけ、最高の評価で出す。総レビュー数・平均・評価分布は 1 件ずつ数える）、複数ジャンルの書籍は全ジャンルに数える（Q-124）、高評価書籍は 4 星以上だけ（Q-125）。Q-121〜Q-124 は回答済み、Q-125 は提供ビューの文言を根拠に自分で決めた。
- 段階 16：README には、Google Books API のキーの取得方法を書く。実際のキーは、README を含め、Git に入れるファイルには書かない。
- 段階 15：`auth:sanctum` の 401 は、そのままでは `{"message": "Unauthenticated."}` になる（段階 9-4 で確認）。公開API のエラーは `error` に入れる方針（Q-79）に合わせて、401 も `error` で返す（AC-15-11）。文言は「認証が必要です。」（トークンが無いときも、正しくないときも同じ。Q-127）。403 は「この書籍を操作する権限がありません。」（Q-127）。`Handler`（`unauthenticated()`・`AccessDeniedHttpException` の `renderable`）に集める。
- 段階 15：書き込み（`POST`・`PUT`・`PATCH`・`DELETE`）は `routes/api.php` の `auth:sanctum` のグループに入れる。一覧・詳細（`GET`）は、認証なしのまま。更新・削除は、コントローラーの `$this->authorize()` で `BookPolicy`（Web と同じ）を使う。入力チェックは認可より先に動く（Web と同じ。Q-52）ので、登録者以外が不正な本文で更新すると、403 ではなく 422 になる。
- 段階 15：登録者は、トークンの利用者にする。`user_id` は入力チェックのルールを消し、「存在しない項目」と同じに扱う。登録・更新とも、送られても読まず、存在しない ID でも 422 にならない。更新でも登録者は変えない（Web の書籍編集と同じ。Q-128）。
- 段階 15：トークンの発行・失効・一覧は tinker の 1 行で行う（手順は `docs/acceptance-criteria.md`「トークンの準備」）。トークンは無期限（`config/sanctum.php` の `expiration` は `null` のまま）で、同じ利用者に発行を繰り返すと、古いトークンも使える。使わないものは自動では失効しないので、tinker で手で失効させる（Q-126）。README にも同じ手順を書いてある。
- `DB::transaction()`（要件「★Database Transaction」）のための段階は作らず、書き込みが複数の SQL になる段階で使う。

## 今回作らないもの

### 要件にもビューにも無いもの

| 項目 | 根拠 |
| ---- | ---- |
| パスワードリセット（再設定メールの送信・再設定画面） | `docs/questions.md` Q-29（要件の画面定義に無く、提供ビューも無い。テーブルは残す。Fortify の雛形のアクションは消した） |
| 会員登録後のメールアドレス確認 | `docs/questions.md` Q-30（要件の画面定義に無く、提供ビューも無い。Laravel の雛形の確認メールの送信の設定は消した） |
| プロフィール編集（名前・メールアドレス・パスワードの変更）と退会 | `docs/questions.md` Q-31（要件の画面定義に無く、提供ビューも無い。Fortify の雛形のアクションは消した） |
| 2 段階認証 | `docs/questions.md` Q-38（要件シートに、基本・応用のどちらでも不要と記載） |
| ログイン状態の保持（Remember me） | `docs/questions.md` Q-32（提供ビューにチェックボックスが無い。ただし、送信に `remember` を付けると、サーバーは受け付けてログイン状態を保持する） |
| 管理者などのロール・権限管理 | `docs/questions.md` Q-33（要件シートに無い） |
| 書籍画像ファイルのアップロード | `docs/questions.md` Q-34（提供ビューにファイルの選択欄が無い） |
