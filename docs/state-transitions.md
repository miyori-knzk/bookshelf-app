# 状態遷移図

状態の列を持つデータは、★応用機能の読書計画（★DR09）だけ。基本機能には無い。
画面に出すメッセージ（成功・エラー・入力エラー）は、どの操作でどの画面に出るかを `docs/screen-transitions.md` の「処理後の移動先」にまとめている。

## 読書計画の状態

| 状態の値      | 画面の名前 | 色 | 意味                           |
| ------------- | ---------- | -- | ------------------------------ |
| `in_progress` | 進行中     | 青 | 期日に向けて読んでいる（初期値） |
| `expired`     | 期限切れ   | 赤 | 期日を過ぎても読み終えていない |
| `completed`   | 読了       | 緑 | 読み終えた                     |

名前と色は Q-107。値は `App\Enums\ReadingPlanStatus`（`reading_plans.status`）。

```mermaid
stateDiagram-v2
    state "進行中（in_progress）" as InProgress
    state "期限切れ（expired）" as Expired
    state "読了（completed）" as Completed

    [*] --> InProgress : 作成（F-29）
    InProgress --> InProgress : 期日の変更（F-30）
    InProgress --> Expired : 日次バッチ。期日を過ぎた（F-33、Q-112）
    Expired --> InProgress : 期日を今日以降に変更（F-30、Q-106）
    InProgress --> Completed : 読了する（F-32）
    Expired --> Completed : 読了する（F-32、Q-106）
    InProgress --> [*] : 削除（F-31）
    Expired --> [*] : 削除（F-31）
    Completed --> [*] : 削除（F-31）
```

## 状態ごとにできる操作

| 状態     | 編集・期日の更新 | 読了する | 削除 |
| -------- | ---------------- | -------- | ---- |
| 進行中   | ○                | ○        | ○    |
| 期限切れ | ○                | ○        | ○    |
| 読了     | ×                | ×        | ○    |

- 表の操作は、どれも計画した本人だけができる。
- × の操作は、画面にボタンを出さない（`reading-plans/index`）。URL を直接入力するなどして送っても、`ReadingPlanPolicy` が 403 にする（Q-105）。
- 完了日（`completed_at`）は、読了にした日時を入れる。読了から戻る操作は無い。
- 進行中から期限切れへの変更は、日次バッチ（毎日 0:00、`reading-plans:daily`）が行う（Q-83・Q-111・Q-112）。期日が今日の計画は変えない。次の実行までは、期日を過ぎた計画も進行中のまま。
