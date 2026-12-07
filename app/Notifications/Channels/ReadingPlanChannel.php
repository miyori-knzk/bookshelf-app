<?php

namespace App\Notifications\Channels;

use Illuminate\Notifications\Channels\DatabaseChannel;
use Illuminate\Notifications\Notification;

/**
 * 読書計画の通知を保存するチャンネル。
 *
 * 標準の保存に、`notifications.reading_plan_id` の列を足す。この列の外部キーで、読書計画を削除すると
 * 通知も消える（Q-117）。
 */
class ReadingPlanChannel extends DatabaseChannel
{
    /**
     * 保存する内容。`data` の `reading_plan_id` を、列にも入れる。
     *
     * @param  mixed  $notifiable  受信者
     * @param  Notification  $notification  読書計画の通知
     * @return array<string, mixed> `notifications` に保存する列と値
     */
    protected function buildPayload(mixed $notifiable, Notification $notification): array
    {
        $payload = parent::buildPayload($notifiable, $notification);

        return [...$payload, 'reading_plan_id' => $payload['data']['reading_plan_id']];
    }
}
