<?php

namespace App\Http\Resources;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * 公開API で返すユーザー（登録者・投稿者）。ID と名前だけを返し、メールアドレスは返さない（Q-58-4）。
 *
 * @mixin User
 */
class UserResource extends JsonResource
{
    /**
     * ユーザーを、公開API で返す形の配列にする。
     *
     * @param  Request  $request  受け付けたリクエスト
     * @return array<string, mixed> ID と名前
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
        ];
    }
}
