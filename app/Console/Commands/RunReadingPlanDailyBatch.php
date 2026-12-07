<?php

namespace App\Console\Commands;

use App\Services\ReadingPlanDailyBatch;
use Illuminate\Console\Command;

/**
 * 読書計画の日次バッチを実行するコマンド（F-33）。毎日 20:00 に実行する（`App\Console\Kernel`、Q-111）。
 */
class RunReadingPlanDailyBatch extends Command
{
    /**
     * コマンドの名前。
     *
     * @var string
     */
    protected $signature = 'reading-plans:daily';

    /**
     * コマンドの説明。
     *
     * @var string
     */
    protected $description = '期日を過ぎた読書計画を期限切れにして、リマインダー通知を出す';

    /**
     * バッチを実行して、件数を表示する。失敗したときは例外のまま終わる（ログに残り、終了コードは 0 以外、Q-119）。
     *
     * @param  ReadingPlanDailyBatch  $batch  日次バッチ
     * @return int 終了コード
     */
    public function handle(ReadingPlanDailyBatch $batch): int
    {
        $result = $batch->run();

        $this->info("期限切れにした計画: {$result['expired']}件、出した通知: {$result['notified']}件");

        return self::SUCCESS;
    }
}
