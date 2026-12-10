# テスト観点

何を確かめるかを、抜けが出ないように並べたもの。範囲は基本機能と、★応用機能の段階 9-1 の DB の制約（TP-16-13〜16-16）、段階 9-2 の反映（TP-3-8・4-21・5-17・6-14・8-12）、段階 9-7 の応用版シーダー（TP-16-11・16-12・16-18）、段階 10 の検索・並び替え（TP-3-9〜3-18）、段階 12 の読書計画（TP-15-39・17 節）、段階 13 の日次バッチと通知（18 節）、段階 14 のマイ読書レポート（19 節）。
人が手で試す行は `docs/acceptance-criteria.md` に絞り、網羅はこちらに置く。観点までを書き、入力値の組み合わせは書き出さない。

- TP の 16 は、画面をまたぐ観点（受け入れ条件の 16 とは別）。
- 区分は、正常系・異常系・境界値のどれか。
- 想定（`docs/questions.md` の Q-xx）にもとづく観点は、「何を確かめるか」に Q-xx を書く。回答が想定と違ったら、その観点を直す。

## 1. 会員登録画面

| ID | 何を確かめるか | 区分 | 元になった設計書 |
| --- | --- | --- | --- |
| TP-1-1 | 正しい入力で `users` に行が増え、ログイン状態で書籍一覧へ移動する（Q-08） | 正常系 | `docs/screen-transitions.md`、`docs/crud-matrix.md` |
| TP-1-2 | パスワードがハッシュ化されて保存される | 正常系 | `docs/table-definitions.md` |
| TP-1-3 | お名前・メールアドレス・パスワードが空のとき、項目ごとのメッセージで戻る | 異常系 | `docs/screen-input-checks.md` |
| TP-1-4 | メールアドレスの形式が正しくないときに弾く | 異常系 | `docs/screen-input-checks.md` |
| TP-1-5 | 登録済みのメールアドレスを弾く。大文字と小文字だけが違うものも弾く | 異常系 | `docs/screen-input-checks.md`、`docs/table-definitions.md` |
| TP-1-6 | パスワードとパスワード確認が違うときに弾き、エラーはパスワード欄の下に出る | 異常系 | `docs/screen-input-checks.md` |
| TP-1-7 | お名前・メールアドレスは 255 文字で通り、256 文字で弾く | 境界値 | `docs/validation-rules.md` |
| TP-1-8 | パスワードは 8 文字で通り、7 文字で弾く | 境界値 | `docs/validation-rules.md` |
| TP-1-9 | エラーで戻ったとき、お名前・メールアドレスは残り、パスワードは残らない | 異常系 | `docs/screen-input-checks.md`、`docs/screen-transitions.md` |
| TP-1-10 | ログイン中は会員登録画面を開けず、書籍一覧へ移動する（Q-08） | 異常系 | `docs/permission-matrix.md` |
| TP-1-11 | 開こうとした画面が保存されているときは、会員登録の後もその画面へ移動する。保存されていないときは書籍一覧へ移動する（Q-61） | 正常系 | `docs/screen-transitions.md`、`docs/questions.md` |
| TP-1-12 | 大文字を含むメールアドレスで登録でき、小文字にそろえて保存される（Q-62） | 正常系 | `docs/questions.md`、`docs/table-definitions.md` |

## 2. ログイン画面

| ID | 何を確かめるか | 区分 | 元になった設計書 |
| --- | --- | --- | --- |
| TP-2-1 | 正しい組み合わせでログインでき、書籍一覧へ移動する（Q-08） | 正常系 | `docs/screen-transitions.md` |
| TP-2-2 | 認証が必要な画面から来たときは、ログイン後に元の画面へ戻る（Q-10） | 正常系 | `docs/sequence-diagrams.md`、`docs/screen-transitions.md` |
| TP-2-3 | メールアドレス・パスワードが空のとき、項目ごとのメッセージで戻る | 異常系 | `docs/screen-input-checks.md` |
| TP-2-4 | メールアドレスが未登録のときと、パスワードが違うときで、同じメッセージが出る | 異常系 | `docs/screen-input-checks.md` |
| TP-2-5 | 1 分に 5 回までは通常どおり処理され、6 回目は 429 のエラー画面になる。ログインに成功した回も、回数に数える（Q-60） | 境界値 | `docs/error-handling.md`、`docs/screen-input-checks.md` |
| TP-2-6 | ログイン中はログイン画面を開けず、書籍一覧へ移動する（Q-08） | 異常系 | `docs/permission-matrix.md`、`docs/routing.md` |
| TP-2-7 | 登録したメールアドレスと大文字小文字だけが違う入力でも、ログインできる（Q-62） | 正常系 | `docs/questions.md` |

## 3. 書籍一覧画面（トップ）

| ID | 何を確かめるか | 区分 | 元になった設計書 |
| --- | --- | --- | --- |
| TP-3-1 | 未ログインでも開ける | 正常系 | `docs/permission-matrix.md` |
| TP-3-2 | `/` で開け、`GET /books` のルートは無い（Q-01） | 正常系 | `docs/routing.md` |
| TP-3-3 | 登録日時の新しい順に並び、同じ日時は ID の大きい順になる（Q-13・Q-50） | 正常系 | `docs/questions.md`、`docs/table-definitions.md` |
| TP-3-4 | 平均評価が、レビューのある書籍と無い書籍で、ビューのとおりに表示される | 正常系 | `docs/screen-items.md` |
| TP-3-5 | 10 件までは 1 ページに収まり、11 件で 2 ページになる | 境界値 | `docs/features.md` |
| TP-3-6 | 0 件のとき「書籍が見つかりませんでした。」が出る | 境界値 | `books/index.blade.php`（文言は設計書に無い） |
| TP-3-7 | 書籍の件数が増えても、実行する SQL の数が増えない（N+1 が無い） | 正常系 | `docs/screen-items.md` |
| TP-3-8 | ログイン中のナビゲーションに「マイレポート」「読書計画」と通知のベルがあり、一覧がエラーにならず表示される | 正常系 | `docs/screen-transitions.md` |
| TP-3-9 | キーワードが、タイトルか著者の部分一致で絞り込み、説明は対象にしない。`%`・`_`・`\` は普通の文字として扱う（Q-55） | 正常系 | `docs/validation-rules.md`、`docs/questions.md` |
| TP-3-10 | キーワードは空白で分けず 1 つの文字列として扱い、大文字小文字・全角半角・かな・濁点を区別しない（Q-96） | 正常系 | `docs/questions.md` |
| TP-3-11 | ジャンルで絞り込め、キーワードと併用すると両方に当てはまる書籍だけになる。0 件なら「書籍が見つかりませんでした。」 | 正常系 | `docs/screen-items.md` |
| TP-3-12 | 新しい順・古い順・タイトル順の並びと、同点の順番が決めたとおりになる。`latest` は新しい順になる（Q-50・Q-94・Q-97） | 正常系 | `docs/questions.md` |
| TP-3-13 | 評価順は、小数第 2 位に丸めた平均、件数、ID の順に並び、レビューの無い書籍が最後になる。絞り込みとページ分けも効く（Q-94） | 境界値 | `docs/questions.md` |
| TP-3-14 | ページ送りの URL に、指定した条件が引き継がれる。空の条件は付かない | 正常系 | `docs/screen-items.md` |
| TP-3-15 | ルールに合わない条件（存在しないジャンル・知らない並び順・256 文字・配列）は、エラーにせず無視し、ほかの条件は使う。255 文字は使う（Q-95） | 異常系 | `docs/validation-rules.md`、`docs/error-handling.md` |
| TP-3-16 | ジャンルの選択肢が全件・名前順で出て、選んだジャンルと並び順が残る（Q-19） | 正常系 | `docs/screen-items.md` |
| TP-3-17 | 「検索結果: N件」は、キーワードかジャンルを指定したときに出る | 正常系 | `docs/screen-items.md` |
| TP-3-18 | どの並び順でも、書籍の件数が増えて SQL の数が増えない | 正常系 | `docs/screen-items.md` |

## 4. 書籍詳細画面

| ID | 何を確かめるか | 区分 | 元になった設計書 |
| --- | --- | --- | --- |
| TP-4-1 | 未ログイン・ログイン中・作成者・投稿者で、操作の出し分けがビューのとおりになる | 正常系 | `docs/screen-items.md`、`docs/permission-matrix.md` |
| TP-4-2 | 説明・画像URLが無い書籍で、説明欄が出ず「画像なし」が出る | 正常系 | `docs/screen-items.md` |
| TP-4-3 | レビューが新しい順に全件出る（Q-14・Q-50） | 正常系 | `docs/questions.md` |
| TP-4-4 | レビューが 0 件のとき「まだレビューはありません。」が出る | 境界値 | `docs/screen-items.md` |
| TP-4-5 | 投稿日が日本時間の日付で出る（Q-51） | 境界値 | `docs/questions.md` |
| TP-4-6 | コメントなしで投稿すると、書籍詳細に戻り、メッセージと選んだ評価が残る（Q-21） | 異常系 | `docs/validation-rules.md`、`docs/screen-items.md` |
| TP-4-7 | 同じ人が同じ書籍に 2 件以上投稿できる（Q-20） | 正常系 | `docs/er-diagram.md` |
| TP-4-8 | 評価を選ばずに投稿すると、書籍詳細に戻り、メッセージと入力したコメントが残る | 異常系 | `docs/screen-input-checks.md` |
| TP-4-9 | 評価は 1・5 で通り、0・6 と数字以外を弾く | 境界値 | `docs/validation-rules.md` |
| TP-4-10 | コメントは 1000 文字で通り、1001 文字で弾く | 境界値 | `docs/validation-rules.md` |
| TP-4-11 | 投稿者が自分のレビューを削除でき、そのレビューのいいねも消える（Q-12・Q-44） | 正常系 | `docs/crud-matrix.md` |
| TP-4-12 | 投稿者以外のレビュー削除の送信は 403 になり、消えない（Q-47） | 異常系 | `docs/permission-matrix.md`、`docs/error-handling.md` |
| TP-4-13 | いいねの切り替えで `review_likes` の行が増減し、件数が変わる。自分のレビューにもいいねできる（Q-22） | 正常系 | `docs/crud-matrix.md`、`docs/sequence-diagrams.md` |
| TP-4-14 | お気に入りの切り替えで `favorites` の行が増減し、ハートの表示が変わり、書籍詳細へ戻る（Q-45） | 正常系 | `docs/sequence-diagrams.md` |
| TP-4-15 | 未ログインで、いいね・お気に入り・レビュー投稿を直接送ると、保存されずログイン画面へ移動する | 異常系 | `docs/permission-matrix.md`、`docs/error-handling.md` |
| TP-4-16 | 書籍を削除すると、`book_genre`・`favorites`・`reviews`・そのレビューの `review_likes` が一緒に消える（Q-12） | 正常系 | `docs/crud-matrix.md`、`docs/er-diagram.md` |
| TP-4-17 | 削除の確認ダイアログでキャンセルすると、送信されず何も消えない | 正常系 | `docs/screen-list.md`、`docs/sequence-diagrams.md` |
| TP-4-18 | 作成者以外の書籍削除の送信は 403 になり、消えない（Q-47） | 異常系 | `docs/permission-matrix.md` |
| TP-4-19 | 存在しない ID の書籍詳細は 404 になる | 異常系 | `docs/error-handling.md` |
| TP-4-20 | ビューのリレーション名で読めて、レビュー件数が増えても SQL の数が増えない（N+1 が無い） | 正常系 | `docs/screen-items.md`、`docs/er-diagram.md` |
| TP-4-21 | 出版日が無い書籍は、出版日が「未登録」になる（Q-80） | 境界値 | `docs/screen-items.md` |

## 5. 書籍登録画面

| ID | 何を確かめるか | 区分 | 元になった設計書 |
| --- | --- | --- | --- |
| TP-5-1 | 登録すると `books` と `book_genre` に行が増え、`user_id` がログイン中のユーザーになる | 正常系 | `docs/crud-matrix.md` |
| TP-5-2 | 説明・画像URLが空でも登録でき、`null` で保存される | 正常系 | `docs/validation-rules.md`、`docs/table-definitions.md` |
| TP-5-3 | ジャンルを複数選んで登録できる | 正常系 | `docs/validation-rules.md` |
| TP-5-4 | 必須項目（タイトル・著者・ISBN・ジャンル）が空のとき、項目ごとのメッセージで戻る | 異常系 | `docs/screen-input-checks.md` |
| TP-5-5 | タイトル・著者は 255 文字で通り、256 文字で弾く | 境界値 | `docs/validation-rules.md` |
| TP-5-6 | ISBN は 13 桁で通り、12 桁・14 桁・数字以外・ハイフン入りを弾く | 境界値 | `docs/validation-rules.md` |
| TP-5-7 | 登録済みの ISBN を弾く | 異常系 | `docs/screen-input-checks.md` |
| TP-5-8 | 出版日は、ありえない日付（2 月 30 日など）と `YYYY-MM-DD` 以外の形式（`January 2 2024` など）を弾き、未来の日付は通る | 異常系 | `docs/validation-rules.md` |
| TP-5-9 | 説明は 16000 文字で通り、16001 文字で弾く（Q-59・Q-64） | 境界値 | `docs/validation-rules.md` |
| TP-5-10 | 画像URLは 255 文字で通り、256 文字と URL の形式でないものを弾く | 境界値 | `docs/validation-rules.md` |
| TP-5-11 | 存在しないジャンル ID・配列でない値を送ると弾く | 異常系 | `docs/screen-input-checks.md` |
| TP-5-12 | エラーで戻ったとき、入力値とジャンルの選択が残る | 異常系 | `docs/screen-items.md` |
| TP-5-13 | ジャンルが 0 件のとき、「ジャンルが登録されていません。先にジャンルを登録してください。」が出る | 境界値 | `docs/screen-items.md` |
| TP-5-14 | `book_genre` の書き込みで失敗すると、`books` の行も残らない（Q-05） | 異常系 | `docs/error-handling.md` |
| TP-5-15 | 未ログインでは開けず、送信しても保存されない | 異常系 | `docs/permission-matrix.md` |
| TP-5-16 | ジャンルのチェックボックスが、名前順に並ぶ（Q-68） | 正常系 | `docs/screen-items.md`、`docs/questions.md` |
| TP-5-17 | ISBN 検索は、未ログインでは使えない。JSON を求めなければログイン画面へ移動し、求めれば 401 と `error` が返り、Google には通信しない。ISBN 検索以外のルートの 401 は、これまでどおり `message`（Q-101） | 異常系 | `docs/error-handling.md`、`docs/questions.md` |
| TP-5-18 | 出版日が空でも登録でき、`null` で保存される（Q-80） | 境界値 | `docs/validation-rules.md` |
| TP-5-19 | ISBN が空だと「ISBNは必須です。」で戻り、登録されない（Q-80） | 異常系 | `docs/validation-rules.md` |
| TP-5-20 | 数字 13 桁の ISBN で検索すると、タイトル・著者・説明・画像URL・出版日が JSON で返る（Q-98・Q-99） | 正常系 | `docs/screen-items.md` |
| TP-5-21 | 著者が複数なら「・」でつなぎ、説明の HTML タグを取り除き（`<br>`・段落の終わりは改行）、画像URL の `http://` を `https://` にする（Q-99） | 正常系 | `docs/questions.md` |
| TP-5-22 | 出版日は、年月日をそのまま、年月・年だけは 1 日に補い、存在しない日付・読み取れない値・無い場合は `null` にする（Q-98） | 境界値 | `docs/questions.md` |
| TP-5-23 | Google に無い項目（著者・説明・画像URL・出版日）は `null` で、`error` の無い成功として返る（Q-99） | 境界値 | `docs/screen-items.md` |
| TP-5-24 | 数字 13 桁でない ISBN（12 桁・14 桁・数字以外の 13 文字・ハイフン入り・空白入り）は、422 と `error` が返り、Google には通信しない（Q-101） | 異常系 | `docs/validation-rules.md` |
| TP-5-25 | Google に該当が無い（`items` が無い）・タイトルが無いときは、404 と `error` が返る（Q-99・Q-101） | 異常系 | `docs/error-handling.md` |
| TP-5-26 | Google が 429・5xx・接続の失敗・時間切れ・JSON でない応答のときは、502 と `error` が返る（Q-101） | 異常系 | `docs/error-handling.md` |
| TP-5-27 | Google が 400・403（キーの不正・無効）のときは、500 と、管理者向けの `error` が返り、Google の本文は返らない（Q-101） | 異常系 | `docs/error-handling.md` |
| TP-5-28 | 予期しない例外は、`message` ではなく `error` で返る（Q-101） | 異常系 | `docs/error-handling.md` |
| TP-5-29 | Google には ISBN（`q=isbn:…`）と 1 件の指定で通信し、キーがあれば付け、無ければ付けない（Q-100） | 正常系 | `docs/questions.md` |
| TP-5-30 | Google のステータスと本文がログに残り、キーはログに入らない（Q-101） | 異常系 | `docs/error-handling.md` |
| TP-5-31 | Google が返した本の ISBN-13 が、検索した番号と違うときは、404 と `error` が返る。ISBN-10 だけの本・識別子の無い本・識別子が空の本も同じ。識別子が複数あっても、1 つが一致すれば取得できる（Q-99） | 異常系 | `docs/questions.md` |

## 6. 書籍編集画面

| ID | 何を確かめるか | 区分 | 元になった設計書 |
| --- | --- | --- | --- |
| TP-6-1 | 登録内容が初期値に入り、出版日が `YYYY-MM-DD` で入り、紐付いたジャンルが選択されている | 正常系 | `docs/screen-items.md` |
| TP-6-2 | 更新すると `books` が変わり、書籍詳細へ移動する（Q-15） | 正常系 | `docs/screen-transitions.md` |
| TP-6-3 | ジャンルを変えると、外したものは消え、選んだものが増える | 正常系 | `docs/crud-matrix.md` |
| TP-6-4 | ISBN を変えずに更新できる（自分は重複に数えない） | 正常系 | `docs/validation-rules.md` |
| TP-6-5 | ほかの書籍の ISBN に変えると弾く | 異常系 | `docs/validation-rules.md` |
| TP-6-6 | 入力チェックの中身は、書籍登録と同じ | 異常系 | `docs/validation-rules.md` |
| TP-6-7 | キャンセルで書籍詳細へ戻り、何も変わらない | 正常系 | `docs/screen-items.md` |
| TP-6-8 | 作成者以外は、編集画面も更新の送信も 403 になり、保存されない（Q-47） | 異常系 | `docs/permission-matrix.md`、`docs/error-handling.md` |
| TP-6-9 | 作成者以外が正しくない入力を直接送ると、入力エラーになり、保存されない（Q-52） | 異常系 | `docs/sequence-diagrams.md` |
| TP-6-10 | 未ログインで開くと、403 ではなくログイン画面へ移動する | 異常系 | `docs/error-handling.md` |
| TP-6-11 | 存在しない ID は 404 になる | 異常系 | `docs/error-handling.md` |
| TP-6-12 | 途中で失敗すると、`books` の更新も残らない（Q-05） | 異常系 | `docs/error-handling.md` |
| TP-6-13 | ジャンルのチェックボックスが、名前順に並ぶ（Q-68） | 正常系 | `docs/screen-items.md`、`docs/questions.md` |
| TP-6-14 | 出版日が無い書籍の編集画面が、出版日の欄を空にして開く（Q-80） | 境界値 | `docs/screen-items.md` |
| TP-6-15 | 出版日を空にして更新すると、元の値が消える。ISBN を空にすると「ISBNは必須です。」で戻り、元の値が残る（Q-80） | 境界値 | `docs/validation-rules.md` |

## 7. レビュー編集画面

| ID | 何を確かめるか | 区分 | 元になった設計書 |
| --- | --- | --- | --- |
| TP-7-1 | 書籍名と、評価・コメントの初期値が入っている | 正常系 | `docs/screen-list.md` |
| TP-7-2 | 更新すると、そのレビューの書籍の書籍詳細へ移動する（Q-44） | 正常系 | `docs/screen-transitions.md` |
| TP-7-3 | コメントを空にして更新すると、編集画面へ戻り、メッセージが出る（Q-21） | 異常系 | `docs/validation-rules.md` |
| TP-7-4 | 評価は 1・5 で通り、0・6 を直接送ると弾く | 境界値 | `docs/validation-rules.md` |
| TP-7-5 | コメントは 1000 文字で通り、1001 文字で弾き、編集画面へ戻る | 境界値 | `docs/validation-rules.md` |
| TP-7-6 | キャンセルで書籍詳細へ戻り、何も変わらない | 正常系 | `docs/screen-transitions.md` |
| TP-7-7 | 投稿者以外は、編集画面も更新の送信も 403 になり、保存されない（Q-47） | 異常系 | `docs/permission-matrix.md` |
| TP-7-8 | 未ログインで開くと、ログイン画面へ移動する | 異常系 | `docs/permission-matrix.md` |
| TP-7-9 | 存在しない ID は 404 になる | 異常系 | `docs/error-handling.md` |

## 8. お気に入り一覧画面

| ID | 何を確かめるか | 区分 | 元になった設計書 |
| --- | --- | --- | --- |
| TP-8-1 | ログイン中のユーザーのお気に入りだけが出る | 正常系 | `docs/permission-matrix.md` |
| TP-8-2 | お気に入りに追加した新しい順に並び、書籍の登録順ではない（Q-23） | 正常系 | `docs/table-definitions.md` |
| TP-8-3 | 解除すると、お気に入り一覧へ戻り、その行が消える（Q-45） | 正常系 | `docs/sequence-diagrams.md` |
| TP-8-4 | 10 件までは 1 ページに収まり、11 件で 2 ページになる | 境界値 | `docs/features.md` |
| TP-8-5 | 0 件のとき「お気に入りに登録された書籍はありません。」と「書籍一覧を見る」が出る | 境界値 | `docs/screen-transitions.md` |
| TP-8-6 | 最後のページの最後の 1 冊を解除すると、書籍がある最後のページへ移動する（Q-56） | 境界値 | `docs/questions.md` |
| TP-8-7 | `?page=99` を開くと、書籍がある最後のページへ移動する（Q-56） | 異常系 | `docs/questions.md` |
| TP-8-8 | 未ログインでは開けない | 異常系 | `docs/permission-matrix.md` |
| TP-8-9 | 追加日時が同じお気に入りは、`favorites.id` の大きい順に並ぶ（Q-50） | 境界値 | `docs/table-definitions.md` |
| TP-8-10 | お気に入りが 0 件のとき `?page=2` を開くと、`?page=1` へ移動し、0 件の表示になる（Q-56） | 境界値 | `docs/questions.md` |
| TP-8-11 | お気に入り・いいねの切り替えで Referer が無いときは、セッションに直前の画面があればそこへ、無ければ `/` へ移動する（Q-70） | 異常系 | `docs/sequence-diagrams.md` |

## 9. ジャンル一覧画面

| ID | 何を確かめるか | 区分 | 元になった設計書 |
| --- | --- | --- | --- |
| TP-9-1 | 全件が名前順で、ページ分けせずに出る（Q-19） | 正常系 | `docs/questions.md` |
| TP-9-2 | 書籍数が、紐付いている書籍の数と合う | 正常系 | `docs/screen-items.md` |
| TP-9-3 | 書籍が紐付いていないジャンルを削除できる | 正常系 | `docs/sequence-diagrams.md` |
| TP-9-4 | 書籍が紐付いているジャンルは削除できず、エラーメッセージが出る（Q-17） | 異常系 | `docs/sequence-diagrams.md`、`docs/screen-input-checks.md` |
| TP-9-5 | ジャンルを作っていない会員でも、編集・削除ができる（Q-16） | 正常系 | `docs/permission-matrix.md` |
| TP-9-6 | 確認ダイアログでキャンセルすると、削除されない | 正常系 | `docs/sequence-diagrams.md` |
| TP-9-7 | 0 件のとき「ジャンルが登録されていません。」が出る | 境界値 | `genres/index.blade.php`（文言は設計書に無い） |
| TP-9-8 | 未ログインでは、一覧も削除の送信も使えず、ログイン画面へ移動する | 異常系 | `docs/permission-matrix.md` |

## 10. ジャンル詳細画面

| ID | 何を確かめるか | 区分 | 元になった設計書 |
| --- | --- | --- | --- |
| TP-10-1 | そのジャンルが紐付いた書籍だけが、新しい順に出る（Q-19・Q-50） | 正常系 | `docs/questions.md`、`docs/crud-matrix.md` |
| TP-10-2 | 各書籍のカードに、選んだジャンル以外のジャンルも出る | 正常系 | `docs/crud-matrix.md` |
| TP-10-3 | 10 件までは 1 ページに収まり、11 件で 2 ページになる | 境界値 | `docs/features.md` |
| TP-10-4 | 0 件のとき「このジャンルの書籍はまだ登録されていません。」が出る | 境界値 | `genres/show.blade.php`（文言は設計書に無い） |
| TP-10-5 | 「← 書籍一覧に戻る」で、ジャンル一覧ではなく書籍一覧へ移動する | 正常系 | `docs/screen-transitions.md` |
| TP-10-6 | 未ログインでは開けない | 異常系 | `docs/permission-matrix.md` |
| TP-10-7 | 存在しない ID は 404 になる | 異常系 | `docs/error-handling.md` |

## 11. ジャンル登録画面

| ID | 何を確かめるか | 区分 | 元になった設計書 |
| --- | --- | --- | --- |
| TP-11-1 | 登録すると `genres` に行が増え、ジャンル一覧へ移動する（Q-46） | 正常系 | `docs/screen-transitions.md` |
| TP-11-2 | 空のときに弾く | 異常系 | `docs/screen-input-checks.md` |
| TP-11-3 | 255 文字で通り、256 文字で弾く（Q-59） | 境界値 | `docs/validation-rules.md` |
| TP-11-4 | 同じ名前を弾く | 異常系 | `docs/screen-input-checks.md` |
| TP-11-5 | 大文字と小文字・全角と半角・ひらがなとカタカナ・濁点と半濁点だけが違う名前も、同じ名前として弾く（Q-48） | 境界値 | `docs/table-definitions.md`、`docs/questions.md` |
| TP-11-6 | キャンセルでジャンル一覧へ戻り、何も増えない | 正常系 | `docs/screen-transitions.md` |
| TP-11-7 | 未ログインでは開けず、送信しても保存されない | 異常系 | `docs/permission-matrix.md` |

## 12. ジャンル編集画面

| ID | 何を確かめるか | 区分 | 元になった設計書 |
| --- | --- | --- | --- |
| TP-12-1 | 今の名前が初期値に入っている | 正常系 | `docs/screen-list.md` |
| TP-12-2 | 更新すると、ジャンル一覧へ移動し、そのジャンルの書籍の表示も新しい名前になる（Q-46） | 正常系 | `docs/screen-transitions.md`、`docs/crud-matrix.md` |
| TP-12-3 | 名前を変えずに更新できる（自分は重複に数えない）。このときも「ジャンルを更新しました。」が出る（Q-65） | 正常系 | `docs/validation-rules.md` |
| TP-12-4 | ほかのジャンルと同じ名前に変えると弾く | 異常系 | `docs/validation-rules.md` |
| TP-12-5 | 255 文字で通り、256 文字で弾き、編集画面へ戻る（Q-59） | 境界値 | `docs/validation-rules.md` |
| TP-12-6 | 未ログインでは開けず、存在しない ID は 404 になる | 異常系 | `docs/permission-matrix.md`、`docs/error-handling.md` |

## 13. ランキング画面

| ID | 何を確かめるか | 区分 | 元になった設計書 |
| --- | --- | --- | --- |
| TP-13-1 | 未ログインでも開ける | 正常系 | `docs/permission-matrix.md` |
| TP-13-2 | 平均評価の高い順に並び、同じなら件数の多い順、それも同じなら ID の大きい順になる。平均評価が「同じ」かどうかは、小数第 2 位に丸めた値で判定する（Q-24・Q-50・Q-72） | 正常系 | `docs/questions.md` |
| TP-13-3 | レビューが無い書籍は対象にならない（Q-24） | 境界値 | `docs/crud-matrix.md` |
| TP-13-4 | 10 件までは全件出て、11 件以上のときは上位 10 件だけが出る | 境界値 | `docs/features.md` |
| TP-13-5 | 対象が 0 件のとき「まだレビューが投稿された書籍がありません。」が出る | 境界値 | `ranking/index.blade.php`（文言は設計書に無い） |
| TP-13-6 | 書籍の件数が増えても、SQL の数が増えない（N+1 が無い） | 正常系 | `docs/screen-items.md` |

## 14. ログアウト

| ID | 何を確かめるか | 区分 | 元になった設計書 |
| --- | --- | --- | --- |
| TP-14-1 | ログアウトすると、ログイン画面へ移動し、セッションが無効になる（Q-07・Q-08） | 正常系 | `docs/routing.md`、`docs/screen-transitions.md` |
| TP-14-2 | どのテーブルも書き換えない | 正常系 | `docs/crud-matrix.md` |
| TP-14-3 | `GET /logout` では、ログアウトされない | 異常系 | `docs/routing.md` |
| TP-14-4 | 未ログインで `POST /logout` を送ると、ログイン画面へ移動する | 異常系 | `docs/permission-matrix.md` |

## 15. 公開API

| ID | 何を確かめるか | 区分 | 元になった設計書 |
| --- | --- | --- | --- |
| TP-15-1 | 一覧は、指定が無ければ 20 件で、`data`・`links`・`meta` の形で返る | 正常系 | `docs/api-spec.md` |
| TP-15-2 | 書籍の項目（型・形式）が仕様のとおりで、`published_date` は `YYYY-MM-DD`、未入力は `null`、`isbn` は文字列（Q-58-1・Q-58-2・Q-86） | 正常系 | `docs/api-spec.md` |
| TP-15-3 | `user` にメールアドレスが入らない（Q-58-4） | 異常系 | `docs/api-spec.md` |
| TP-15-4 | 登録日時の新しい順で、同じ日時は ID の大きい順になる（Q-50） | 正常系 | `docs/api-spec.md`、`docs/questions.md` |
| TP-15-5 | キーワードは、タイトルと著者の部分一致で絞れる | 正常系 | `docs/api-spec.md` |
| TP-15-6 | ジャンル ID で絞れて、キーワードと一緒に指定すると両方に当てはまるものだけが返る（Q-55） | 正常系 | `docs/api-spec.md`、`docs/questions.md` |
| TP-15-7 | キーワードの `%`・`_` が、普通の文字として検索される（Q-55） | 境界値 | `docs/questions.md` |
| TP-15-8 | 当てはまるものが無いときは、200 で `data` が空になる | 境界値 | `docs/api-spec.md` |
| TP-15-9 | `per_page` は 1・100 で通り、0・101 で 422 になる | 境界値 | `docs/validation-rules.md` |
| TP-15-10 | `page` は 1 で通り、0 で 422 になる。キーワードは 255 文字で通り、256 文字で 422 になる | 境界値 | `docs/validation-rules.md` |
| TP-15-11 | 存在しないジャンル ID は 422 になる | 異常系 | `docs/validation-rules.md` |
| TP-15-12 | 詳細は 200 で書籍を返し、存在しない ID は 404 になる | 正常系 | `docs/api-spec.md` |
| TP-15-13 | 登録は 201 で、`books` と `book_genre` に行が増え、`user_id` がトークンの利用者になる（Q-26・Q-128） | 正常系 | `docs/api-spec.md`、`docs/sequence-diagrams.md` |
| TP-15-14 | 登録で `user_id` を送っても無視され、存在しない ID でも 422 にならず、登録者はトークンの利用者になる（Q-128） | 異常系 | `docs/validation-rules.md`、`docs/api-spec.md` |
| TP-15-15 | 登録・更新の書籍の項目は、Web と同じ入力チェックで、エラーは日本語の `errors` で返る（Q-28） | 異常系 | `docs/validation-rules.md`、`docs/api-spec.md` |
| TP-15-16 | 更新は 200 で更新後を返し、ジャンルが入れ替わる | 正常系 | `docs/api-spec.md` |
| TP-15-17 | 更新で `user_id` を送っても無視され、登録者は変わらない（Q-41・Q-128） | 正常系 | `docs/api-spec.md` |
| TP-15-18 | 更新で必須の項目を送らないと 422 になる。`PATCH` も同じ | 異常系 | `docs/api-spec.md`、`docs/routing.md` |
| TP-15-19 | 更新で ISBN を変えなくても通り、ほかの書籍の ISBN は 422 になる | 異常系 | `docs/validation-rules.md` |
| TP-15-20 | 削除は 204 で本文が無く、関連する行も一緒に消える（Q-12） | 正常系 | `docs/api-spec.md`、`docs/crud-matrix.md` |
| TP-15-21 | 更新・削除で存在しない ID は 404 になる | 異常系 | `docs/api-spec.md` |
| TP-15-22 | 書き込み（登録・更新・削除）は、トークンがあれば CSRF トークン無しで通る。`GET` はトークン無しで通る | 正常系 | `docs/permission-matrix.md`、`docs/sequence-diagrams.md` |
| TP-15-23 | `Accept: application/json` を付けなくても、エラーが JSON で返る | 異常系 | `docs/error-handling.md` |
| TP-15-24 | 404（書籍・無いパス）・405 の `error` が日本語で、クラス名が入らない（Q-53・Q-76） | 異常系 | `docs/error-handling.md` |
| TP-15-25 | 422 の `error` の残りの件数の部分が日本語になる（Q-53） | 異常系 | `docs/error-handling.md`、`docs/api-spec.md` |
| TP-15-26 | 1 分に 60 回までは通り、61 回目で 429 になる（Q-78） | 境界値 | `docs/api-spec.md`、`docs/error-handling.md` |
| TP-15-27 | 500 のとき、JSON の `error` だけを返し、エラーの詳細を返さない（本番の設定。Q-75） | 異常系 | `docs/error-handling.md` |
| TP-15-28 | 一覧の各書籍に `reviews_avg_rating`・`reviews_count` が入り、値がその書籍のレビューの平均・件数と合う。平均が整数のときは `5` と、小数点なしで返る（Q-58-1・Q-77） | 正常系 | `docs/api-spec.md` |
| TP-15-29 | レビューが無い書籍は、一覧の `reviews_avg_rating` が `null`、`reviews_count` が 0 になる | 境界値 | `docs/api-spec.md` |
| TP-15-30 | 詳細の `reviews` に全件が新しい順で入り、`user` にメールアドレスが入らない（Q-14・Q-58-3・Q-58-4） | 正常系 | `docs/api-spec.md` |
| TP-15-31 | レビューが無い書籍は、詳細の `reviews` が空の配列、`reviews_avg_rating` が `null`、`reviews_count` が 0 になる | 境界値 | `docs/api-spec.md` |
| TP-15-32 | 登録・更新のレスポンスは書籍詳細と同じ形で、`reviews_avg_rating`・`reviews_count`・`reviews` が入る（Q-57） | 正常系 | `docs/api-spec.md` |
| TP-15-33 | 一覧の `links` の URL に、`keyword`・`genre_id`・`per_page` が引き継がれ、`next` をたどると同じ条件の続きが返る。空の値は付かない（Q-73） | 正常系 | `docs/api-spec.md`、`docs/questions.md` |
| TP-15-34 | 公開API の応答（一覧・詳細・登録・エラー）の日本語が、`\u5c71`（「山」の文字コード）のようにエスケープされず、そのまま出る。`/api/` 以外の JSON は変わらない（Q-74） | 正常系 | `docs/api-spec.md`、`docs/questions.md` |
| TP-15-35 | 公開API のエラーの JSON は、`message` を `error` に変えてもキーの順番が変わらない。422 は `error`・`errors` の順で、開発中の 500 は `error` に続けて詳細（`exception`・`file`・`line`・`trace`）が並ぶ（Q-75・Q-79） | 正常系 | `docs/error-handling.md`、`docs/questions.md` |
| TP-15-36 | 登録は、`published_date` を省いても `null` でも通り、`null` で保存される。`isbn` を省くか、`null`・空文字を送ると 422 になる（Q-80） | 境界値 | `docs/api-spec.md` |
| TP-15-37 | 更新で `published_date`・`description`・`image_url` を省くと元の値が残り、`null` か空文字を送ると消える。`isbn` を省くか、`null`・空文字を送ると 422 になり、元の値が残る（Q-80・Q-92） | 境界値 | `docs/api-spec.md` |
| TP-15-38 | 更新で存在しない日付を送ると 422 になり、元の出版日が残る | 異常系 | `docs/validation-rules.md` |
| TP-15-39 | 読書計画がある書籍の削除は 204 になり、読書計画と通知も消える。ほかの利用者の計画、読了した計画も同じ（Q-82・Q-117） | 正常系 | `docs/api-spec.md` |
| TP-15-40 | トークン無し・でたらめなトークンで、登録・更新（`PUT`・`PATCH`）・削除は 401 になり、`error` が「認証が必要です。」で、書籍は変わらない（Q-127） | 異常系 | `docs/error-handling.md`、`docs/api-spec.md` |
| TP-15-41 | `Accept` ヘッダーもトークンも無しでも、ログイン画面へ移動せず、401 の JSON が返る | 異常系 | `docs/error-handling.md` |
| TP-15-42 | 存在しない ID は、トークンが無ければ 404 ではなく 401 になる（認証が先） | 異常系 | `docs/routing.md`、`docs/error-handling.md` |
| TP-15-43 | 登録者以外のトークンで、更新（`PUT`・`PATCH`）・削除は 403 になり、`error` が「この書籍を操作する権限がありません。」で、書籍は変わらない（Q-127） | 異常系 | `docs/permission-matrix.md`、`docs/error-handling.md` |
| TP-15-44 | 登録者以外が不正な本文で更新を送ると、403 ではなく 422 になる（入力チェックが先。Web と同じ、Q-52） | 異常系 | `docs/error-handling.md` |
| TP-15-45 | 登録者のトークンで、登録・更新・削除ができ、削除後の `GET` は 404 になる。登録は、利用者を問わず、有効なトークンがあればでき、登録した人がその書籍の登録者になる | 正常系 | `docs/permission-matrix.md` |
| TP-15-46 | 失効したトークンは 401 になる。同じ利用者のトークンが複数あっても、失効したものだけが使えなくなる（Q-126） | 異常系 | `docs/features.md` |
| TP-15-47 | `GET`（一覧・詳細）はトークン無しで 200 になり、でたらめなトークンが付いていても 200 になる | 正常系 | `docs/api-spec.md`、`docs/routing.md` |
| TP-15-48 | 書き込み（`store`・`update`・`destroy`）のルートに `auth:sanctum` が付き、`index`・`show` には付かない | 正常系 | `docs/routing.md` |

## 16. 画面をまたぐ観点

| ID | 何を確かめるか | 区分 | 元になった設計書 |
| --- | --- | --- | --- |
| TP-16-1 | ビューの `route('books.index')` などが Web の URL を指し、公開API の URL にならない | 正常系 | `docs/routing.md` |
| TP-16-2 | `/books/create`・`/genres/create` が、詳細画面として扱われない | 正常系 | `docs/routing.md` |
| TP-16-3 | 成功メッセージは 1 回だけ表示され、再読み込みで消える | 正常系 | `docs/screen-transitions.md` |
| TP-16-4 | 成功メッセージの文言が決めたとおりで、9 種類とも出る（Q-54） | 正常系 | `docs/questions.md` |
| TP-16-5 | いいね・お気に入り・ログイン・会員登録・ログアウトでは、メッセージが出ない | 正常系 | `docs/screen-transitions.md` |
| TP-16-6 | 未ログインのとき、ナビゲーションに「書籍登録」「お気に入り」「ジャンル管理」が出て、押すとログイン画面へ移動する（Q-10） | 正常系 | `docs/screen-transitions.md` |
| TP-16-7 | セッションが切れたあとに送信すると、419 の画面になる | 異常系 | `docs/error-handling.md` |
| TP-16-8 | 存在しない URL・メソッド違いは、404・405 の標準の画面になる | 異常系 | `docs/error-handling.md` |
| TP-16-9 | 予期しない例外は 500 の画面になり、ログに残る。入力エラー・403・404 はログに残らない | 異常系 | `docs/error-handling.md` |
| TP-16-10 | ほぼ同時の操作で DB の制約に当たったとき（ISBN・ジャンル名の重複、紐付いたジャンルの削除、ボタンの連打）は、データが壊れず 500 になる | 異常系 | `docs/error-handling.md` |
| TP-16-11 | シーダーを 2 回実行しても、ユーザー・ジャンル・書籍・お気に入り・いいねが重複しない（全体の 2 回目の `db:seed` では、レビュー・いいね・読書計画が増える、Q-93） | 正常系 | `docs/requirements.md` |
| TP-16-12 | シーダーの件数と内容が応用版のとおりになる。ユーザー 5 件・ジャンル 10 件・書籍 11 件（登録者はランダム）。レビューは各書籍 2〜4 件で、1 冊の中の投稿者は重ならず、評価は 1〜5、コメントは評価ごとの定型文。いいねは各レビュー 0〜3 人で、投稿者自身は無い（Q-81）。登録者が複数に分かれることと、いいねが 1 件以上付くことは、偶然に失敗しないように、テストでは確かめない | 正常系 | `docs/requirements.md`、`docs/acceptance-criteria.md` |
| TP-16-13 | 出版日が NULL の書籍を登録できる。ISBN が NULL の書籍と、同じ ISBN の書籍は登録できない（DB の制約、Q-80） | 境界値 | `docs/table-definitions.md` |
| TP-16-14 | 書籍を削除すると、その読書計画と、計画の通知も削除される（DB の外部キー、Q-82・Q-117） | 正常系 | `docs/er-diagram.md` |
| TP-16-15 | 読書計画の状態は、`in_progress`・`completed`・`expired` を保存でき、省くと `in_progress` になる。それ以外は保存できない（Q-83） | 異常系 | `docs/table-definitions.md` |
| TP-16-16 | 同じ利用者・同じ書籍の読書計画は、DB では複数件を保存できる（ユニーク制約を付けない、Q-84） | 正常系 | `docs/table-definitions.md` |
| TP-16-18 | シーダーで読書計画が 6 件入り、利用者・書籍・期日・状態・完了日が受け入れ条件 19 節の表のとおりになる。期日と完了日は、シードした日が基準になる | 正常系 | `docs/acceptance-criteria.md` |

## 17. 読書計画

| ID | 何を確かめるか | 区分 | 元になった設計書 |
| --- | --- | --- | --- |
| TP-17-1 | 未ログインでは、どの画面・操作もログイン画面へ移動し、何も変わらない | 異常系 | `docs/permission-matrix.md` |
| TP-17-2 | 一覧に自分の計画だけが出る。0 件のとき「該当する読書計画はありません。」が出る | 正常系 | `docs/screen-items.md` |
| TP-17-3 | 一覧は進行中・期限切れ・読了の順、同じ状態は期日の早い順、期日も同じなら ID の小さい順（Q-103） | 正常系 | `docs/questions.md` |
| TP-17-4 | 状態で絞り込め、選んだ状態が残る。不正な `status`（知らない値・配列）はエラーにせず「すべて」になる（Q-103） | 異常系 | `docs/validation-rules.md` |
| TP-17-5 | 件数が増えても、一覧の SQL の数が増えない（N+1 が無い） | 正常系 | `docs/screen-items.md` |
| TP-17-6 | 作成画面の書籍の選択欄に、全書籍がタイトル順（同じタイトルは ID の大きい順）で並ぶ（Q-104） | 正常系 | `docs/screen-items.md` |
| TP-17-7 | 作成すると、自分の進行中の計画が増え、一覧へ移動して「読書計画を登録しました。」が出る。ほかの利用者の ID や状態を送っても使わない | 正常系 | `docs/screen-transitions.md` |
| TP-17-8 | 書籍が空・存在しない ID・整数でないとき、期日が空・日付でないときに、決めたメッセージで戻り、計画は増えない | 異常系 | `docs/screen-input-checks.md` |
| TP-17-9 | 期日は今日で通り、昨日は弾く（作成・編集、Q-102） | 境界値 | `docs/validation-rules.md` |
| TP-17-10 | 自分の進行中の計画がある書籍は、2 件目を弾く。自分の計画が期限切れ・読了だけの書籍と、ほかの利用者の進行中の計画がある書籍は作れる（Q-84） | 異常系 | `docs/validation-rules.md` |
| TP-17-11 | 編集画面に書籍名・状態・期日の初期値が出て、更新すると期日が変わり、一覧へ移動してメッセージが出る | 正常系 | `docs/screen-items.md` |
| TP-17-12 | 期限切れの計画の期日を今日以降に変えると、進行中に戻る（Q-106） | 正常系 | `docs/state-transitions.md` |
| TP-17-13 | 読了にすると、状態が読了、完了日が操作した日時になる。期限切れからも読了にできる（Q-106） | 正常系 | `docs/state-transitions.md` |
| TP-17-14 | どの状態の計画も削除できる | 正常系 | `docs/state-transitions.md` |
| TP-17-15 | 読了・削除の後は押した画面（絞り込みつき）へ戻り、戻る先が無ければ一覧へ移動する。メッセージが出る（Q-107・Q-109） | 正常系 | `docs/screen-transitions.md` |
| TP-17-16 | 他人の計画の編集画面・更新・削除・読了は 403 になり、変わらない | 異常系 | `docs/permission-matrix.md` |
| TP-17-17 | 読了した計画の編集画面・更新・読了は 403 になり、完了日も変わらない（Q-105） | 異常系 | `docs/permission-matrix.md` |
| TP-17-18 | 存在しない ID の計画は 404 になる | 異常系 | `docs/routing.md` |
| TP-17-19 | 読書計画がある書籍を画面から削除でき、読書計画と通知も消える。読了した計画も、ほかの利用者の計画も同じ（Q-82・Q-117） | 正常系 | `docs/er-diagram.md` |
| TP-17-20 | 同じ書籍に進行中の計画があると、期限切れの計画の期日の更新は、期日の欄のエラーになり、変わらない。読了にはできる（Q-84） | 異常系 | `docs/validation-rules.md` |
| TP-17-21 | 読書計画の登録と更新のルートは、同じセッションの送信を順番に処理する指定が付いている（Q-120） | 正常系 | `docs/routing.md` |

## 18. 通知・日次バッチ

| ID | 何を確かめるか | 区分 | 元になった設計書 |
| --- | --- | --- | --- |
| TP-18-1 | 日次バッチは、期日が今日より前の進行中の計画だけを期限切れにする。今日・明日の計画、読了した計画は変えない（Q-112） | 境界値 | `docs/state-transitions.md` |
| TP-18-2 | 通知は、期日が 3 日後・今日の進行中と、3 日前の期限切れの計画にだけ出る。2 日・4 日ずれた計画と、読了した計画には出ない（Q-112） | 境界値 | `docs/questions.md` |
| TP-18-3 | 3 種類の件名・本文と、`data` の中身が決めたとおりになり、`reading_plan_id` の列に計画の ID が入る（Q-114・Q-117） | 正常系 | `docs/table-definitions.md` |
| TP-18-4 | 通知は、計画した本人にだけ出る | 正常系 | `docs/crud-matrix.md` |
| TP-18-5 | 何度実行しても、通知を読んだ後でも、同じ通知は増えない。期日を変えると、同じ種類でも新しい期日の通知が出る（Q-113） | 異常系 | `docs/questions.md` |
| TP-18-6 | 読書計画を削除すると、その計画の通知も消え、ほかの通知は残る。読了にしても期日を変えても、出した通知は内容を変えずに残る（Q-117） | 正常系 | `docs/table-definitions.md` |
| TP-18-7 | 途中で失敗すると、期限切れへの変更も通知も残らず、コマンドは失敗する。実行し直すと全部できる（Q-119） | 異常系 | `docs/error-handling.md` |
| TP-18-8 | コマンドが件数を表示して成功で終わる。毎日 20:00 のスケジュールに、重ならない指定で登録されている（Q-111） | 正常系 | `docs/sequence-diagrams.md` |
| TP-18-9 | 応用版シーダーの読書計画 6 件で実行すると、受け入れ条件 19 節のとおりになる。ほかの利用者が計画を作って実行し直すと、その人にだけ通知が増える | 正常系 | `docs/acceptance-criteria.md` |
| TP-18-10 | 未ログインでは、通知一覧も既読化もログイン画面へ移動し、何も変わらない | 異常系 | `docs/permission-matrix.md` |
| TP-18-11 | 一覧に自分の通知だけが、件名・本文・未読の印・「既読にする」つきで出る。0 件のときは「通知はありません。」が出て、ベルに件数が出ない | 正常系 | `docs/screen-items.md` |
| TP-18-12 | 一覧は、既読も含めて全件が出て、未読が上、既読が下になる。未読は通知の日時の新しい順、既読は既読にした日時の新しい順で、同じ日時は読了期日の早い順、ID の降順。既読にすると、既読のまとまりの一番上へ移る（Q-115） | 正常系 | `docs/screen-items.md` |
| TP-18-13 | 既読にすると、その通知だけが既読になり、一覧へ移動して「通知を既読にしました。」が出て、ベルの件数が減る（Q-116） | 正常系 | `docs/screen-transitions.md` |
| TP-18-14 | 既読の通知をもう一度既読にしても、エラーにならず、既読にした日時は変わらない（Q-116） | 異常系 | `docs/questions.md` |
| TP-18-15 | 他人の通知の既読化は 403、存在しない通知は 404 になり、何も変わらない（Q-116） | 異常系 | `docs/permission-matrix.md` |
| TP-18-16 | 日次バッチの 1 回の実行で出た通知は、通知の日時が秒をまたいでも、読了期日の早い順に並ぶ（Q-115） | 境界値 | `docs/screen-items.md` |

## 19. マイ読書レポート

| ID | 何を確かめるか | 区分 | 元になった設計書 |
| --- | --- | --- | --- |
| TP-19-1 | 未ログインで開くと、ログイン画面へ移動する | 異常系 | `docs/permission-matrix.md` |
| TP-19-2 | 基本統計・評価分布・高評価書籍 TOP5・ジャンル別評価傾向 TOP5 の 4 つが、この順に表示される | 正常系 | `docs/screen-items.md` |
| TP-19-3 | 総レビュー数と平均評価は、自分のレビューだけで数える。ほかの利用者のレビューは入らない。平均評価は小数第 1 位で表示する | 正常系 | `docs/screen-items.md` |
| TP-19-4 | 評価分布は、★1〜★5 の件数が出る。0 件の星も出る。ほかの利用者のレビューは入らない | 正常系 | `docs/screen-items.md` |
| TP-19-5 | 高評価書籍は、評価が 4 星以上の書籍だけが、評価の高い順に最大 5 冊出る。3 星以下は出ない（Q-125）。書籍詳細へのリンクがある | 境界値 | `docs/acceptance-criteria.md`、Q-125 |
| TP-19-6 | 同じ書籍に 4 星以上のレビューが複数あっても、高評価書籍には 1 回だけ、最も高い評価で出る。総レビュー数・評価分布は 1 件ずつ数える（Q-123） | 境界値 | `docs/questions.md` |
| TP-19-7 | 高評価書籍で評価が同じものは、書籍 ID の大きい順に並ぶ（Q-122） | 境界値 | `docs/questions.md` |
| TP-19-8 | ジャンル別評価傾向は、平均評価の高い順に最大 5 件出る。ジャンル詳細へのリンクがある | 正常系 | `docs/screen-items.md` |
| TP-19-9 | ジャンル別で平均評価が同じものは、レビュー件数の多い順、それも同じならジャンル ID の大きい順に並ぶ（Q-122） | 境界値 | `docs/questions.md` |
| TP-19-10 | 複数のジャンルを持つ書籍のレビューは、付いているジャンルすべてに 1 件ずつ数える。総レビュー数は 1 件のまま（Q-124） | 境界値 | `docs/questions.md` |
| TP-19-11 | 読了冊数は、読了にした自分の読書計画の書籍の数で、同じ書籍は 1 冊と数える。進行中・期限切れの計画と、ほかの利用者の計画は数えない。レビューの有無に関係しない（Q-121） | 境界値 | `docs/questions.md` |
| TP-19-12 | レビューも読書計画も無い利用者は、総レビュー数 0・読了冊数 0・平均評価「-」で、「4星以上の書籍がありません」「ジャンルが設定された書籍のレビューがありません」が出る | 境界値 | `docs/screen-items.md` |
| TP-19-13 | レビューが増えても、実行される SQL の数が増えない（N+1 が無い） | 正常系 | `CLAUDE.md`「開発ルール」 |
