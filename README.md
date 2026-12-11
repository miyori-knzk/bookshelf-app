# BookShelf 書籍レビューアプリ

設計書は [`docs/`](docs/) にある。

- [概要](#概要)
- [作成者](#作成者)
- [使用技術](#使用技術)
- [開発環境URL](#開発環境url)
- [動作環境](#動作環境)
- [環境構築手順](#環境構築手順)
- [テスト](#テスト)
- [機能一覧](#機能一覧)
- [テーブル仕様](#テーブル仕様)
- [ER図](#er図)
- [APIエンドポイント一覧](#apiエンドポイント一覧)
- [開発ルールの例外](#開発ルールの例外)

## 概要

読んだ本を登録してレビューを共有し、読書の計画と振り返りができるアプリ。Blade の Web 画面と外部向けの公開API（JSON）を持つ。

- 書籍の登録と検索（ISBN から書籍情報の取り込みもできる）
- ジャンル分け・レビュー・いいね・お気に入り・評価ランキング
- 読書計画とリマインダー通知
- 自分の読書の傾向を見るマイ読書レポート
- 公開API（登録・更新・削除はトークン認証）

## 作成者

赤池美優

## 使用技術

- **言語**：PHP 8.5
- **フレームワーク**：Laravel 10
- **認証**：Laravel Fortify（Web 画面のセッション認証）・Laravel Sanctum（公開API のトークン認証）
- **外部API**：Google Books API（ISBN 検索）
- **データベース**：MySQL 8.4
- **データベース管理ツール**：phpMyAdmin
- **フロントエンド**：Vite 5・Tailwind CSS 3（@tailwindcss/forms）・Alpine.js 3
- **開発環境**：Docker（Laravel Sail）
- **テストツール**：PHPUnit 10

## 開発環境URL

- アプリ：<http://localhost>
- phpMyAdmin：<http://localhost:8080>

## 動作環境

Windows 上の WSL（Ubuntu）で開発している。PHP・MySQL・Node.js は Docker のコンテナで動くため、手元に必要なのは Git と Docker。

## 環境構築手順

コマンドは、Docker を起動した状態で、WSL（Ubuntu）のターミナルで実行する。

1. **リポジトリをクローンする**

    ```bash
    git clone https://github.com/miyori-knzk/bookshelf-app.git
    cd bookshelf-app
    ```

2. **`.env` を作る**

    ```bash
    cp .env.example .env
    ```

3. **`.env` のデータベースの設定を書き換える**

    `.env.example` のままでは MySQL のコンテナが起動しないため、次の値にする。

    ```
    DB_CONNECTION=mysql
    DB_HOST=mysql
    DB_PORT=3306
    DB_DATABASE=laravel
    DB_USERNAME=sail
    DB_PASSWORD=password
    ```

4. **Google Books API のキーを設定する**（ISBN 検索を使う場合）

    1. [Google Cloud コンソール](https://console.cloud.google.com/)でプロジェクトを作る
    2. 「API とサービス」の「ライブラリ」で「Books API」を有効にする
    3. 「認証情報」の「認証情報を作成」から「API キー」を選ぶ
    4. 作ったキーを `.env` に書く

        ```
        GOOGLE_BOOKS_API_KEY=取得したキー
        ```

    キーが無くてもアプリは動くが ISBN 検索は失敗しやすい。キーは Git に入れるファイルに書かない。詳しくは Google の [Using the API](https://developers.google.com/books/docs/v1/using) を参照。

5. **Composer の依存パッケージを入れる**

    ```bash
    docker run --rm \
        -u "$(id -u):$(id -g)" \
        -v "$(pwd):/var/www/html" \
        -w /var/www/html \
        -e COMPOSER_CACHE_DIR=/tmp/composer_cache \
        laravelsail/php82-composer:latest \
        composer install --ignore-platform-reqs
    ```

6. **コンテナを起動する**

    ```bash
    ./vendor/bin/sail up -d
    ```

    初回はイメージの作成に時間がかかる。

7. **アプリケーションキーを作る**

    ```bash
    ./vendor/bin/sail artisan key:generate
    ```

8. **テーブルを作り、初期データを入れる**

    ```bash
    ./vendor/bin/sail artisan migrate --seed
    ```

    接続エラーになったときは、MySQL の起動が終わっていないので、少し待ってから実行し直す。

    初期データを入れるのは空のデータベースに 1 回だけ。入れ直すときは `./vendor/bin/sail artisan migrate:fresh --seed` を使う（今のデータは消える）。

9. **画面の CSS と JavaScript をビルドする**

    ```bash
    ./vendor/bin/sail npm install
    ./vendor/bin/sail npm run build
    ```

10. **ログインする**

    <http://localhost/login> を開き、次のユーザーでログインする。

    - メールアドレス：`yamada@example.com`
    - パスワード：`password`

    ほかに `suzuki@example.com`・`tanaka@example.com`・`sato@example.com`・`takahashi@example.com` も使える（パスワードはどれも `password`）。

11. **データベースを確認する**

    <http://localhost:8080> を開き、phpMyAdmin に `laravel` データベースとそのテーブルが表示されることを確かめる。

### 日次バッチを動かす

毎日 20:00（日本時間）に、期日を過ぎた読書計画を「期限切れ」にしてリマインダー通知を出す。定刻に動かすには次のコマンドを実行したままにする（止めるときは Ctrl+C）。

```bash
./vendor/bin/sail artisan schedule:work
```

時刻を待たずに今すぐ実行するときは次のコマンドを使う。

```bash
./vendor/bin/sail artisan reading-plans:daily
```

## テスト

コンテナを起動してから実行する。

```bash
./vendor/bin/sail up -d
./vendor/bin/sail artisan test
```

カバレッジは次のコマンドで確かめる。目標は 80% 以上。

```bash
./vendor/bin/sail artisan test --coverage
```

テストは MySQL の `testing` データベースで動く（`phpunit.xml`）。普段使う `laravel` データベースのデータは消えない。`.env.testing` は作らなくてよい。

- 設定をキャッシュしていると（`sail artisan config:cache`）、テストが `testing` ではなく `laravel` のデータを消す。キャッシュした場合は、テストの前に `./vendor/bin/sail artisan config:clear` を実行する。
- `testing` データベースは、MySQL のボリュームを最初に作るときにだけ作られる。「Unknown database 'testing'」で失敗するときは、次のコマンドで作る。

    ```bash
    ./vendor/bin/sail exec mysql mysql -uroot -ppassword \
        -e 'CREATE DATABASE IF NOT EXISTS testing; GRANT ALL PRIVILEGES ON `testing%`.* TO "sail"@"%";'
    ```

## 機能一覧

詳しくは [`docs/features.md`](docs/features.md) を参照。

| 分類               | 機能                                                             | ログイン           |
| ------------------ | ---------------------------------------------------------------- | ------------------ |
| 書籍               | 一覧・詳細                                                       | 不要               |
|                    | キーワード検索・ジャンルでの絞り込み・並び替え                   | 不要               |
|                    | 登録                                                             | 必要               |
|                    | ISBN 検索（登録・編集の画面に書籍情報を取り込む）                | 必要               |
|                    | 編集・削除                                                       | 必要（書籍を登録した人だけ） |
| ジャンル           | 一覧・詳細・登録・編集・削除（書籍が紐付いていると削除できない） | 必要               |
| レビュー           | 投稿                                                             | 必要               |
|                    | 編集・削除                                                       | 必要（レビューを投稿した人だけ） |
| いいね・お気に入り | レビューへのいいね、書籍のお気に入り登録・解除、お気に入り一覧   | 必要               |
| ランキング         | 平均評価の TOP10                                                 | 不要               |
| 読書計画           | 一覧（状態で絞り込み）・作成                                     | 必要               |
|                    | 期日の変更・読了・削除                                           | 必要（計画を作成した人だけ） |
| 通知               | 日次バッチによる期限切れへの変更とリマインダー通知               | －（バッチ）       |
|                    | 通知一覧・既読化（未読の件数をナビゲーションに表示）             | 必要               |
| マイ読書レポート   | 総レビュー数・読了冊数・平均評価・評価分布・高評価書籍・ジャンル別の傾向 | 必要       |
| 認証               | 会員登録・ログイン                                               | 不要               |
|                    | ログアウト                                                       | 必要               |
| 公開API            | 書籍の一覧・詳細                                                 | 不要               |
|                    | 書籍の登録                                                       | トークン           |
|                    | 書籍の更新・削除                                                 | トークン（書籍を登録した人だけ） |

## テーブル仕様

詳しくは [`docs/table-definitions.md`](docs/table-definitions.md) を参照。

### users（ユーザー）

| カラム名 | 型 | primary key | unique key | not null | foreign key |
| --- | --- | --- | --- | --- | --- |
| id | bigint unsigned | ○ | | ○ | |
| name | varchar(255) | | | ○ | |
| email | varchar(255) | | ○ | ○ | |
| email_verified_at | timestamp | | | | |
| password | varchar(255) | | | ○ | |
| remember_token | varchar(100) | | | | |
| created_at | timestamp | | | | |
| updated_at | timestamp | | | | |

### books（書籍）

| カラム名 | 型 | primary key | unique key | not null | foreign key |
| --- | --- | --- | --- | --- | --- |
| id | bigint unsigned | ○ | | ○ | |
| user_id | bigint unsigned | | | ○ | users(id) |
| title | varchar(255) | | | ○ | |
| author | varchar(255) | | | ○ | |
| isbn | varchar(13) | | ○ | ○ | |
| published_date | date | | | | |
| description | text | | | | |
| image_url | varchar(255) | | | | |
| created_at | timestamp | | | | |
| updated_at | timestamp | | | | |

### genres（ジャンル）

| カラム名 | 型 | primary key | unique key | not null | foreign key |
| --- | --- | --- | --- | --- | --- |
| id | bigint unsigned | ○ | | ○ | |
| name | varchar(255) | | ○ | ○ | |
| created_at | timestamp | | | | |
| updated_at | timestamp | | | | |

### book_genre（書籍×ジャンル）

| カラム名 | 型 | primary key | unique key | not null | foreign key |
| --- | --- | --- | --- | --- | --- |
| id | bigint unsigned | ○ | | ○ | |
| book_id | bigint unsigned | | ○（genre_id との組） | ○ | books(id) |
| genre_id | bigint unsigned | | ○（book_id との組） | ○ | genres(id) |
| created_at | timestamp | | | | |
| updated_at | timestamp | | | | |

### reviews（レビュー）

| カラム名 | 型 | primary key | unique key | not null | foreign key |
| --- | --- | --- | --- | --- | --- |
| id | bigint unsigned | ○ | | ○ | |
| user_id | bigint unsigned | | | ○ | users(id) |
| book_id | bigint unsigned | | | ○ | books(id) |
| rating | tinyint unsigned | | | ○ | |
| comment | text | | | ○ | |
| created_at | timestamp | | | | |
| updated_at | timestamp | | | | |

※ `rating` は 1〜5（入力チェックで守る。DB の制約ではない）

### favorites（お気に入り）

| カラム名 | 型 | primary key | unique key | not null | foreign key |
| --- | --- | --- | --- | --- | --- |
| id | bigint unsigned | ○ | | ○ | |
| user_id | bigint unsigned | | ○（book_id との組） | ○ | users(id) |
| book_id | bigint unsigned | | ○（user_id との組） | ○ | books(id) |
| created_at | timestamp | | | | |
| updated_at | timestamp | | | | |

### review_likes（いいね）

| カラム名 | 型 | primary key | unique key | not null | foreign key |
| --- | --- | --- | --- | --- | --- |
| id | bigint unsigned | ○ | | ○ | |
| user_id | bigint unsigned | | ○（review_id との組） | ○ | users(id) |
| review_id | bigint unsigned | | ○（user_id との組） | ○ | reviews(id) |
| created_at | timestamp | | | | |
| updated_at | timestamp | | | | |

### reading_plans（読書計画）

| カラム名 | 型 | primary key | unique key | not null | foreign key |
| --- | --- | --- | --- | --- | --- |
| id | bigint unsigned | ○ | | ○ | |
| user_id | bigint unsigned | | | ○ | users(id) |
| book_id | bigint unsigned | | | ○ | books(id) |
| target_date | date | | | ○ | |
| status | enum('in_progress', 'completed', 'expired') | | | ○ | |
| completed_at | timestamp | | | | |
| created_at | timestamp | | | | |
| updated_at | timestamp | | | | |

※ `status` の初期値は `in_progress`（進行中）

### notifications（通知）

| カラム名 | 型 | primary key | unique key | not null | foreign key |
| --- | --- | --- | --- | --- | --- |
| id | char(36) | ○ | | ○ | |
| type | varchar(255) | | | ○ | |
| notifiable_type | varchar(255) | | | ○ | |
| notifiable_id | bigint unsigned | | | ○ | |
| reading_plan_id | bigint unsigned | | | | reading_plans(id) |
| data | text | | | ○ | |
| read_at | timestamp | | | | |
| created_at | timestamp | | | | |
| updated_at | timestamp | | | | |

このほかに Laravel 標準の `personal_access_tokens`（公開API のトークン）・`password_reset_tokens`・`failed_jobs` がある。

## ER図

アプリのテーブルとそのつながり。
列の型・制約は上の[テーブル仕様](#テーブル仕様)を参照。
つながりの詳細は [`docs/er-diagram.md`](docs/er-diagram.md) を参照。

```mermaid
erDiagram
    users ||--o{ books : "登録する"
    users ||--o{ reviews : "投稿する"
    books ||--o{ reviews : "レビューされる"
    books ||--|{ book_genre : "ジャンルが付く（1つ以上）"
    genres ||--o{ book_genre : "書籍に付けられる"
    users ||--o{ favorites : "お気に入りにする"
    books ||--o{ favorites : "お気に入りにされる"
    users ||--o{ review_likes : "いいねする"
    reviews ||--o{ review_likes : "いいねされる"
    users ||--o{ reading_plans : "読書計画を立てる"
    books ||--o{ reading_plans : "計画の対象になる"
    users ||..o{ notifications : "通知を受け取る（外部キー無し）"
    reading_plans |o--o{ notifications : "通知の対象になる"

    users {
        bigint id PK
        varchar name
        varchar email UK
        timestamp email_verified_at "今回は使わない"
        varchar password "ハッシュ化して保存"
        varchar remember_token "今回は使わない"
        timestamp created_at
        timestamp updated_at
    }

    books {
        bigint id PK
        bigint user_id FK "登録者"
        varchar title
        varchar author
        varchar isbn UK "13桁"
        date published_date "任意"
        text description "任意"
        varchar image_url "任意"
        timestamp created_at
        timestamp updated_at
    }

    genres {
        bigint id PK
        varchar name UK
        timestamp created_at
        timestamp updated_at
    }

    book_genre {
        bigint id PK
        bigint book_id FK,UK "genre_idと複合ユニーク"
        bigint genre_id FK,UK
        timestamp created_at
        timestamp updated_at
    }

    reviews {
        bigint id PK
        bigint user_id FK "投稿者"
        bigint book_id FK
        tinyint rating "1〜5"
        text comment "必須"
        timestamp created_at
        timestamp updated_at
    }

    favorites {
        bigint id PK
        bigint user_id FK,UK "book_idと複合ユニーク"
        bigint book_id FK,UK
        timestamp created_at
        timestamp updated_at
    }

    review_likes {
        bigint id PK
        bigint user_id FK,UK "review_idと複合ユニーク"
        bigint review_id FK,UK
        timestamp created_at
        timestamp updated_at
    }

    reading_plans {
        bigint id PK
        bigint user_id FK "計画者"
        bigint book_id FK
        date target_date
        enum status "初期値は in_progress"
        timestamp completed_at "任意"
        timestamp created_at
        timestamp updated_at
    }

    notifications {
        char id PK "UUID"
        varchar type
        varchar notifiable_type "受信者の種類"
        bigint notifiable_id "受信者のID"
        bigint reading_plan_id FK "任意"
        text data
        timestamp read_at "任意"
        timestamp created_at
        timestamp updated_at
    }
```

- 書籍を削除すると、そのレビュー・お気に入り・ジャンルの紐付け・レビューへのいいね・読書計画・通知も一緒に消える（cascade）。
- 読書計画を削除すると、その通知も一緒に消える。
- ユーザーは削除しない。ジャンルは書籍が紐付いていると削除できない。
- 同じユーザーが同じ書籍に何件でもレビューを書ける。
- 同じユーザーが同じ書籍に持てる進行中の読書計画は 1 件まで（入力チェックで守る）。

## APIエンドポイント一覧

開発環境では `http://localhost` にパスを付けて呼ぶ。リクエストの本文とレスポンスは JSON。
入力・出力・エラーの詳細は [`docs/api-spec.md`](docs/api-spec.md) を参照。

| メソッド | パス                   | 説明               | 認証                 | 成功時 |
| -------- | ---------------------- | ------------------ | -------------------- | ------ |
| GET      | `/api/v1/books`        | 書籍一覧を取得する | 不要                 | 200    |
| GET      | `/api/v1/books/{book}` | 書籍詳細を取得する | 不要                 | 200    |
| POST     | `/api/v1/books`        | 書籍を新規登録する | トークン             | 201    |
| PUT      | `/api/v1/books/{book}` | 書籍を更新する     | トークン（書籍を登録した人だけ） | 200    |
| DELETE   | `/api/v1/books/{book}` | 書籍を削除する     | トークン（書籍を登録した人だけ） | 204    |

- 一覧は `keyword`・`genre_id`・`page`・`per_page` で絞り込みとページ分けができる。一覧の書籍には `reviews` が入らない（詳細・登録・更新の応答には入る）。
- 登録・更新・削除は `Authorization: Bearer <トークン>` を付けて送る。トークンが無いか正しくないと 401、書籍を登録した人以外が更新・削除すると 403 になる。
- 登録した書籍の登録者はトークンの利用者になる。
- 更新は `PATCH` でも受け付ける。`PUT` と同じく必須の項目はすべて送る。
- エラーは `error` に入れて返す。入力エラー（422）は項目ごとの `errors` も返す。

### トークンの発行と失効

トークンは API では発行しない。コンテナを起動した状態で tinker のコマンドを実行する。どのコマンドも 1 人の利用者が対象。コマンドの中の `対象者のメールアドレス` を、その利用者のメールアドレスに書き換えてから実行する（例：山田太郎なら `yamada@example.com`）。

その利用者のトークンを発行する（最後の行に出る `1|…` のような文字列がトークン。その前に出る `DEPRECATED` の警告は無視してよい）：

```bash
./vendor/bin/sail artisan tinker --execute='echo App\Models\User::where("email", "対象者のメールアドレス")->first()->createToken("api")->plainTextToken;'
```

その利用者が持つトークンの一覧を見る（ID・名前・作成日時）：

```bash
./vendor/bin/sail artisan tinker --execute='echo App\Models\User::where("email", "対象者のメールアドレス")->first()->tokens()->get(["id", "name", "created_at"]);'
```

その利用者のトークンを 1 本だけ失効させる（`1` は一覧に出た ID に書き換える）：

```bash
./vendor/bin/sail artisan tinker --execute='echo App\Models\User::where("email", "対象者のメールアドレス")->first()->tokens()->where("id", 1)->delete();'
```

その利用者のトークンをすべて失効させる：

```bash
./vendor/bin/sail artisan tinker --execute='echo App\Models\User::where("email", "対象者のメールアドレス")->first()->tokens()->delete();'
```

トークンに有効期限は無いので、自動では使えなくならない。失効させる（削除する）まで使えるため、使わなくなったトークンは上のコマンドで失効させる。

## 開発ルールの例外

入力チェックは FormRequest に分けるルールだが、会員登録だけは例外として、
[`app/Actions/Fortify/CreateNewUser.php`](app/Actions/Fortify/CreateNewUser.php) の中で `Validator::make()` を使って書いている。
Fortify の会員登録が、このクラスを呼んで入力チェックとユーザー作成を行う作りのため。
