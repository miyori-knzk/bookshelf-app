<?php

namespace Database\Seeders;

use App\Models\Book;
use App\Models\ReadingPlan;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class ReadingPlanSeeder extends Seeder
{
    /**
     * 読書計画 6 件を登録する（山田太郎に 5 件、鈴木花子に 1 件）。
     * 期日と完了日は、実行した日を起点にする。書籍は、登録した順の 1〜6 冊目を順に割り当てる。
     * `create` を使うため、2 回実行すると、利用者と書籍の組が重複してエラーになる（Q-93）。
     */
    public function run(): void
    {
        $userIds = User::pluck('id', 'email');
        $bookIds = Book::orderBy('id')->pluck('id')->values();

        // [利用者のメールアドレス, 期日, 状態, 完了日]
        collect([
            ['yamada@example.com', Carbon::today()->addDays(3), 'in_progress', null],
            ['yamada@example.com', Carbon::today(), 'in_progress', null],
            ['yamada@example.com', Carbon::today()->subDays(3), 'in_progress', null],
            ['yamada@example.com', Carbon::today()->addDays(7), 'in_progress', null],
            ['yamada@example.com', Carbon::today()->subDays(10), 'completed', Carbon::today()->subDays(5)],
            ['suzuki@example.com', Carbon::today()->addDays(5), 'in_progress', null],
        ])->each(fn (array $plan, int $index) => ReadingPlan::create([
            'user_id' => $userIds[$plan[0]],
            'book_id' => $bookIds[$index],
            'target_date' => $plan[1],
            'status' => $plan[2],
            'completed_at' => $plan[3],
        ]));
    }
}
