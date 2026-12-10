<?php

namespace App\Policies;

use App\Models\Book;
use App\Models\User;

/**
 * 書籍の認可。編集・削除は、書籍を登録した本人だけに許す（Q-33・Q-47）。
 * 公開API の更新・削除（トークンの利用者）も、同じ Policy で許す（F-38）。
 */
class BookPolicy
{
    /**
     * 書籍を編集・更新できるか（F-04）。
     *
     * @param  User  $user  操作するユーザー
     * @param  Book  $book  対象の書籍
     * @return bool 登録者本人なら true
     */
    public function update(User $user, Book $book): bool
    {
        return $user->id === $book->user_id;
    }

    /**
     * 書籍を削除できるか（F-05）。
     *
     * @param  User  $user  操作するユーザー
     * @param  Book  $book  対象の書籍
     * @return bool 登録者本人なら true
     */
    public function delete(User $user, Book $book): bool
    {
        return $user->id === $book->user_id;
    }
}
