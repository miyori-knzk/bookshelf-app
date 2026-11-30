<?php

namespace App\Http\Resources;

use App\Models\Review;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * 公開API で返すレビュー（書籍詳細の `reviews` の要素。Q-58-3）。
 *
 * @mixin Review
 */
class ReviewResource extends JsonResource
{
    /**
     * レビューを、公開API で返す形の配列にする。
     *
     * @param  Request  $request  受け付けたリクエスト
     * @return array<string, mixed> ID・評価・コメント・投稿者・投稿日時
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'rating' => $this->rating,
            'comment' => $this->comment,
            'user' => new UserResource($this->user),
            'created_at' => $this->created_at,
        ];
    }
}
