# ER図

アプリのテーブルと、そのつながりを図にしたもの。範囲は基本機能と、★応用機能の段階 9-1 で作ったテーブル・列（`docs/features.md` 参照）。
列の型・制約の詳細は `docs/table-definitions.md`、機能ごとのテーブル操作は `docs/crud-matrix.md` を参照。

- 中間テーブルの名前（`book_genre`・`favorites`・`review_likes`）は Q-49 の想定。中間テーブルはすべて `id`（主キー）と `created_at`・`updated_at` を持ち、2 つの外部キーの組に複合ユニーク制約を付ける。
- Laravel 標準のテーブル（`password_reset_tokens`・`failed_jobs`・`personal_access_tokens`）は、アプリのテーブルとつながらないため図に入れない。`docs/table-definitions.md` の「Laravel 標準のテーブル」を参照。
- ★応用機能の通知（`notifications`）は Laravel 標準のテーブルだが、ユーザー宛ての行を持つため図に入れる。受信者への外部キーは無いので、ユーザーとの線は点線で表す。読書計画への外部キー（`reading_plan_id`）はある。

## 図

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
    reading_plans ||--o{ notifications : "通知の対象になる"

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

## つながり

| 親       | 子             | 関係         | 意味                                   | 親を削除したとき       | 要件・確認事項 |
| -------- | -------------- | ------------ | -------------------------------------- | ---------------------- | -------------- |
| `users`  | `books`        | 1 対 多      | ユーザーが書籍を登録する               | 削除させない           | DR01、Q-31     |
| `users`  | `reviews`      | 1 対 多      | ユーザーがレビューを投稿する           | 削除させない           | DR04、Q-31     |
| `books`  | `reviews`      | 1 対 多      | 書籍にレビューが付く                   | 一緒に削除（cascade）  | DR04、Q-12     |
| `books`  | `book_genre`   | 多対多の片側 | 書籍とジャンルの紐付け                 | 一緒に削除（cascade）  | DR03、Q-12     |
| `genres` | `book_genre`   | 多対多の片側 | 同上                                   | 削除させない           | DR03、Q-17     |
| `users`  | `favorites`    | 多対多の片側 | ユーザーが書籍をお気に入りにする       | 削除させない           | DR05、Q-31     |
| `books`  | `favorites`    | 多対多の片側 | 同上                                   | 一緒に削除（cascade）  | DR05、Q-12     |
| `users`  | `review_likes` | 多対多の片側 | ユーザーがレビューにいいねする         | 削除させない           | DR06、Q-31     |
| `reviews`| `review_likes` | 多対多の片側 | 同上                                   | 一緒に削除（cascade）  | DR06、Q-12     |
| `users`  | `reading_plans` | 1 対 多     | ユーザーが読書計画を立てる             | 削除させない           | ★DR09、Q-31    |
| `books`  | `reading_plans` | 1 対 多     | 書籍が読書計画の対象になる             | 一緒に削除（cascade）  | ★DR09、Q-82    |
| `reading_plans` | `notifications` | 1 対 多 | 読書計画の通知が出る          | 一緒に削除（cascade）  | ★DR10、Q-117   |
| `users`  | `notifications` | 1 対 多     | ユーザーが通知を受け取る               | 通知は残る（受信者への外部キーが無い） | ★DR10    |

- 「削除させない」は、子の行が残っていると親の行を削除できない（外部キーの既定の動き）。`users` は退会を作らないため削除されない（Q-31）。`genres` は書籍が紐付いていると削除できない（Q-17）。
- 書籍を削除すると、`reviews` が cascade で消え、そのレビューの `review_likes` も続けて cascade で消える（Q-12）。削除のしかたは Q-05。読書計画（`reading_plans`）も cascade で消え、その通知（`notifications`）も続けて cascade で消える（Q-82・Q-117）。
- 書籍には必ず 1 つ以上のジャンルを付ける（入力チェック、`docs/validation-rules.md`）。そのため図では、書籍側を「1 以上」（`|{`）にしている。DB の制約ではなく、アプリの入力チェックで守る。
- 同じユーザーが同じ書籍に何件でもレビューを書ける（Q-20）ため、`reviews` には `user_id` と `book_id` の組み合わせのユニーク制約を付けない。

## モデルのリレーション

ビューが呼ぶリレーション名（`docs/screen-items.md`「ビューが使うリレーション名」）と、使う中間テーブル。

| モデル   | リレーション名  | 相手     | 種類            | 中間テーブル   |
| -------- | --------------- | -------- | --------------- | -------------- |
| `Book`   | `genres`        | `Genre`  | `BelongsToMany` | `book_genre`   |
| `Book`   | `reviews`       | `Review` | `HasMany`       | －             |
| `Genre`  | `books`         | `Book`   | `BelongsToMany` | `book_genre`   |
| `Review` | `user`          | `User`   | `BelongsTo`     | －             |
| `Review` | `book`          | `Book`   | `BelongsTo`     | －             |
| `Review` | `likedByUsers`  | `User`   | `BelongsToMany` | `review_likes` |
| `User`   | `favoriteBooks` | `Book`   | `BelongsToMany` | `favorites`    |
| `User`   | `likedReviews`  | `Review` | `BelongsToMany` | `review_likes` |
| `User`   | `reviews`       | `Review` | `HasMany`       | －             |
| `User`   | `readingPlans`  | `ReadingPlan` | `HasMany`  | －             |
| `Book`   | `readingPlans`  | `ReadingPlan` | `HasMany`  | －             |
| `ReadingPlan` | `user`     | `User`   | `BelongsTo`     | －             |
| `ReadingPlan` | `book`     | `Book`   | `BelongsTo`     | －             |

- `favorites`・`review_likes` は Laravel の既定の名前ではないため、`belongsToMany` の第 2 引数にテーブル名を書く。列名（`user_id`・`book_id`・`review_id`）は既定のままで合う。
- 中間テーブルの日時を入れるため、`BelongsToMany` のリレーションには両側とも `withTimestamps()` を付ける。
- ビューが呼ばないリレーションのうち、`Book::user`（`BelongsTo`）は公開API のレスポンスで登録者を返すために使う（Q-58-1・Q-58-2）。`User::reviews`（`HasMany`）は、ビューではなく、マイ読書レポートの集計（`ReadingReport`、段階 14）が自分のレビューを読むために使う。ほか（`User` の `books` など）は、実装で必要になったら足す。
