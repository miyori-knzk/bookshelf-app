<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * 読書計画。
 */
class ReadingPlan extends Model
{
    /**
     * 一括代入できる属性。
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'user_id',
        'book_id',
        'target_date',
        'status',
        'completed_at',
    ];
}
