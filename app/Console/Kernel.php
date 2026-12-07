<?php

namespace App\Console;

use App\Console\Commands\RunReadingPlanDailyBatch;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * 定刻に実行するコマンドを登録する。
     *
     * 読書計画の日次バッチは、毎日 20:00（アプリのタイムゾーン）に実行する（Q-111）。
     * 定刻の実行が重ならないようにし、途中で止まって残った排他は 60 分で外す。
     *
     * @param  Schedule  $schedule  スケジュール
     */
    protected function schedule(Schedule $schedule): void
    {
        $schedule->command(RunReadingPlanDailyBatch::class)->dailyAt('20:00')->withoutOverlapping(60);
    }

    /**
     * Register the commands for the application.
     */
    protected function commands(): void
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}
