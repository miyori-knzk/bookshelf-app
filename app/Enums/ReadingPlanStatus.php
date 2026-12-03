<?php

namespace App\Enums;

/**
 * 読書計画の状態（Q-83）。
 *
 * 定義の順は、一覧の絞り込みの選択肢と、一覧の並び順（進行中・期限切れ・読了。Q-103）になる。
 * 名前と色は Q-107。
 */
enum ReadingPlanStatus: string
{
    case InProgress = 'in_progress';
    case Expired = 'expired';
    case Completed = 'completed';

    /**
     * 画面に出す状態の名前。
     *
     * @return string 状態の名前
     */
    public function label(): string
    {
        return match ($this) {
            self::InProgress => '進行中',
            self::Expired => '期限切れ',
            self::Completed => '読了',
        };
    }

    /**
     * 状態のラベルに付ける色（Tailwind のクラス名）。
     *
     * このファイルは `tailwind.config.js` の `content` に入れている。外すと、色の CSS が作られないことがある。
     *
     * @return string 背景色と文字色のクラス名
     */
    public function badgeClass(): string
    {
        return match ($this) {
            self::InProgress => 'bg-blue-100 text-blue-800',
            self::Expired => 'bg-red-100 text-red-800',
            self::Completed => 'bg-green-100 text-green-800',
        };
    }

    /**
     * 一覧で並べるときの順番（定義の順。Q-103）。
     *
     * @return int 状態の順番（進行中 0・期限切れ 1・読了 2）。小さい状態の計画ほど、一覧の上に出る
     */
    public function sortOrder(): int
    {
        return array_search($this, self::cases(), true);
    }
}
