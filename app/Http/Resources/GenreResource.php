<?php

namespace App\Http\Resources;

use App\Models\Genre;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * 公開API で返すジャンル。ID と名前を返す（Q-58-5）。
 *
 * @mixin Genre
 */
class GenreResource extends JsonResource
{
    /**
     * ジャンルを、公開API で返す形の配列にする。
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
