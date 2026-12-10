# シーケンス図

代表的な処理の流れを図にしたもの。範囲は基本機能と、段階 13 の日次バッチ。
クラスの作りは Laravel の MVC の標準のとおり（`docs/routing.md`）。ルートは `docs/routing.md`、エラーの扱いは `docs/error-handling.md` を参照。

## 選んだ処理と理由

全機能を描くと、ほとんどが「入力チェック → 保存 → リダイレクト」の同じ形の繰り返しになる。そこで、ほかの機能と流れが違うところを 1 つずつ持つ処理だけを選んだ。

| 図   | 処理                                       | 機能        | 選んだ理由                                                                                         | 同じ流れになる機能 |
| ---- | ------------------------------------------ | ----------- | -------------------------------------------------------------------------------------------------- | ------------------ |
| 図1  | 未ログインで書籍登録を開き、ログインして戻る | F-03・F-19 | 認証ミドルウェアで止められ、ログイン後に元の画面へ戻る流れ（Q-10）。Fortify が間に入るのはここだけ | 認証が必要な画面すべて |
| 図2  | 書籍更新                                   | F-04        | Web の書き込みに出てくる部品（ルートモデル結合・FormRequest・Policy・トランザクション・成功メッセージ）が、すべてそろう唯一の処理 | F-03・F-09・F-12（部品の一部を使う） |
| 図3  | ジャンル削除                               | F-10        | 入力チェックではなく業務ルールで止め、`session('error')` を出す唯一の処理（Q-17）                 | なし               |
| 図4  | お気に入り切り替え                         | F-15        | 画面に入力も確認ダイアログも無く、押した画面へ戻る切り替えの流れ（Q-45）                          | F-14               |
| 図5  | API 書籍登録                               | F-23        | セッションもリダイレクトも無く、JSON で 201・401・422 を返す流れ。登録者は、トークンの利用者（Q-26・Q-128）       | F-24（F-21・F-22・F-25 はこの一部） |
| 図6  | 読書計画の日次バッチ                       | F-33        | 画面もリクエストも無く、コマンドが定刻に動き、まとめて書き込んで通知を出す唯一の処理（Q-119）      | なし               |

### 描かなかった処理

| 処理                                          | 描かなかった理由                                                       |
| --------------------------------------------- | ---------------------------------------------------------------------- |
| 一覧・詳細の表示（F-01・F-02・F-06・F-07・F-16・F-17） | 読んで表示するだけ。読むテーブルは `docs/crud-matrix.md`、集計は `docs/screen-items.md` |
| 書籍登録（F-03）                              | 図2 から Policy と既存データの読み込みを除いたもの                     |
| 書籍削除・レビュー削除（F-05・F-13）          | 図2 の Policy の後に 1 行削除するだけ。関連データ（★応用機能の読書計画と、その通知も）は DB の cascade で消える（Q-12・Q-82・Q-117） |
| ジャンル登録・編集、レビュー投稿・編集（F-08・F-09・F-11・F-12） | 図2 と同じ形（ジャンルは Policy 無し、レビュー投稿は Policy 無し）      |
| 会員登録・ログアウト（F-18・F-20）            | Fortify の標準の流れのまま。ログアウトの後の移動先はログイン画面（Q-08）、会員登録の後の移動先は、ログインと同じく開こうとした画面（なければ書籍一覧）（Q-61） |

## 図1 未ログインで書籍登録を開き、ログインして戻る（F-03・F-19）

```mermaid
sequenceDiagram
    actor U as 利用者（未ログイン）
    participant B as ブラウザ
    participant MW as auth ミドルウェア
    participant F as Fortify
    participant C as BookController
    participant DB as DB

    U->>B: ナビゲーションの「書籍登録」を押す
    B->>MW: GET /books/create
    MW->>MW: ログインしていない
    MW-->>B: 302 /login（開こうとした URL をセッションに保存）
    B->>F: GET /login
    F-->>B: SC-12 ログイン
    U->>B: メールアドレスとパスワードを入れて「ログイン」
    B->>F: POST /login
    F->>F: 入力チェック・回数の制限
    F->>DB: users をメールアドレスで読む
    DB-->>F: ユーザー
    alt メールアドレスとパスワードが合わない
        F-->>B: 302 /login（メールアドレス欄にエラー）
    else 合う
        F->>F: セッションをログイン状態にする
        F-->>B: 302 /books/create（保存しておいた URL）
        B->>MW: GET /books/create
        MW->>C: create()
        C->>DB: genres を読む
        DB-->>C: 全ジャンル
        C-->>B: SC-03 書籍登録
    end
```

- 開こうとした URL を保存するのは GET のときだけ（Laravel の標準の動き）。ゲストが画面から押せる POST のボタンは無い（ハート・いいねは、ゲストにはログイン画面へのリンクになる）。
- 保存した URL が無いとき（ナビゲーションの「ログイン」から来たとき）は、書籍一覧へ移動する（Q-08）。

## 図2 書籍更新（F-04）

```mermaid
sequenceDiagram
    actor U as 会員
    participant B as ブラウザ
    participant R as ルート（auth・モデル結合）
    participant FR as UpdateBookRequest
    participant C as BookController
    participant P as BookPolicy
    participant DB as DB

    U->>B: SC-04 書籍編集で「更新」
    B->>R: PUT /books/{book}
    R->>DB: books を ID で読む
    alt 書籍が無い
        R-->>B: 404
    end
    R->>FR: 入力チェック
    alt 入力エラー
        FR-->>B: 302 SC-04（入力値とエラーを付けて戻る）
    end
    FR->>C: update(request, book)
    C->>P: authorize('update', book)
    alt 作成者ではない
        P-->>B: 403
    end
    C->>DB: トランザクション開始
    C->>DB: books を更新
    C->>DB: book_genre を sync（外したジャンルを削除、選んだジャンルを追加）
    C->>DB: コミット
    C-->>B: 302 SC-02 書籍詳細（成功メッセージ）
    B->>C: GET /books/{book}
    C-->>B: SC-02（成功メッセージを表示）
```

- 入力チェック（FormRequest）は、コントローラーのメソッドより先に動く。そのため、作成者ではない人が、正しくない入力を送ったときは、403 ではなく入力エラーになる。どちらの場合も保存はされないため、この順番のままにする（Q-52）。
- トランザクションの途中でエラーが起きたときは、`DB::transaction()` がロールバックし、例外をそのまま投げる（500）。書籍の更新だけが残ることは無い（Q-05）。

## 図3 ジャンル削除（F-10）

```mermaid
sequenceDiagram
    actor U as 会員
    participant B as ブラウザ
    participant C as GenreController
    participant DB as DB

    U->>B: SC-05 ジャンル一覧で「削除」
    B->>B: confirm('本当に削除しますか？')
    alt キャンセル
        B->>B: 送信しない
    else OK
        B->>C: DELETE /genres/{genre}
        C->>DB: book_genre に、このジャンルの行があるか
        alt 書籍が紐付いている
            C-->>B: 302 SC-05（エラーメッセージ）
        else 紐付いていない
            C->>DB: genres を削除
            C-->>B: 302 SC-05（成功メッセージ）
        end
        B->>C: GET /genres
        C-->>B: SC-05（メッセージを表示）
    end
```

- 確かめてから削除するまでの間に、別の人がそのジャンルを書籍に紐付けたときは、外部キーで削除が止まり、DB エラー（500）になる。めったに起きないため、特別な扱いはしない（`docs/error-handling.md`）。

## 図4 お気に入り切り替え（F-15）

```mermaid
sequenceDiagram
    actor U as 会員
    participant B as ブラウザ
    participant C as FavoriteController
    participant DB as DB

    U->>B: SC-02 書籍詳細、または SC-10 お気に入り一覧でハートを押す
    B->>C: POST /books/{book}/favorites
    C->>DB: favorites を toggle（あれば削除、無ければ追加）
    C-->>B: 302 押した画面（Referer）
    B->>C: GET 押した画面
    C-->>B: ハートの表示が変わった画面
```

- 押した画面へ戻るのは `back(fallback: '/')` で行う（Q-45）。ブラウザが送る Referer（押した画面の URL）へ戻るので、どちらの画面から押しても、同じルートで処理できる。
- Referer が無いとき（curl など。普通のブラウザ操作では起きない）は、セッションに覚えている直前の画面へ、それも無ければ `/`（書籍一覧）へ移動する（Q-70）。
- いいね切り替え（F-14）も同じ流れ（`POST /reviews/{review}/like`、`review_likes` を toggle して書籍詳細へ戻る）。

## 図5 API 書籍登録（F-23）

```mermaid
sequenceDiagram
    participant A as 外部アプリ
    participant R as ルート（api）
    participant FR as Api\V1\StoreBookRequest
    participant C as Api\V1\BookController
    participant DB as DB
    participant RS as BookResource

    A->>R: POST /api/v1/books（JSON、Authorization: Bearer トークン）
    R->>DB: トークンから利用者を探す（auth:sanctum）
    alt トークンが無い・正しくない
        R-->>A: 401（error）
    end
    R->>R: 回数の制限（利用者ごと）
    R->>FR: 入力チェック（ISBN の重なり・ジャンルの存在）
    FR->>DB: books・genres を読む
    alt 入力エラー
        FR-->>A: 422（error・errors）
    end
    FR->>C: store(request)
    C->>DB: トランザクション開始
    C->>DB: books に追加（user_id はトークンの利用者）
    C->>DB: book_genre に追加
    C->>DB: コミット
    C->>DB: user・genres・reviews を読み込む
    C->>RS: 書籍を渡す
    RS-->>A: 201（登録した書籍）
```

- セッション・CSRF トークン・リダイレクトは使わない。エラーもすべて JSON で返す（`docs/error-handling.md`）。
- 認証（401）は、回数の制限より先に動く。401 になるリクエストは、回数に数えない（Q-78）。
- 書籍更新（F-24）・書籍削除（F-25）は、次の順に確かめる。
  1. 認証：トークンが無い・正しくないときは 401。
  2. 回数の制限：超えたときは 429。
  3. ルートモデル結合：その ID の書籍が無いときは 404。
  4. 入力チェック（更新だけ）：入力エラーは 422。
  5. `BookPolicy`：登録者でないときは 403（Q-52）。
- 更新は、登録者を変えずに（Q-41・Q-128）200 で更新後の書籍を返す。削除は 204 で、本文を返さない。

## 図6 読書計画の日次バッチ（F-33）

```mermaid
sequenceDiagram
    participant S as スケジューラー（毎日 20:00）
    participant C as RunReadingPlanDailyBatch
    participant SV as ReadingPlanDailyBatch
    participant DB as DB

    S->>C: reading-plans:daily
    C->>SV: run()
    SV->>DB: トランザクション開始
    SV->>DB: 期日が今日より前の進行中の計画を、期限切れに更新
    loop 通知の種類（3 日前・当日・3 日後）
        SV->>DB: 対象の計画を、計画者・書籍と一緒に読む
        loop 対象の計画
            SV->>DB: 同じ計画・種類・期日の通知があるか
            alt まだ無い
                SV->>DB: notifications に追加
            end
        end
    end
    alt 途中で例外
        SV->>DB: ロールバック
        SV-->>C: 例外（コマンドの失敗。ログに残る）
    else 全部成功
        SV->>DB: コミット
        SV-->>C: 期限切れにした件数と、出した通知の件数
        C-->>S: 件数を表示して終了
    end
```

- 対象の期日は、バッチを始めた日が基準（Q-112）。3 日後の通知は、同じ実行で期限切れになった計画も対象にする。
- 手で実行するとき（`sail artisan reading-plans:daily`）も同じ流れ。失敗の扱いは `docs/error-handling.md`「日次バッチの扱い」。
