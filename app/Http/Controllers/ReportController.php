<?php

namespace App\Http\Controllers;

use App\Services\ReadingReport;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * マイ読書レポート（F-36）。
 *
 * ルートの `auth` ミドルウェアでログインを確かめる。自分のレビューと読書計画だけを集計する。
 */
class ReportController extends Controller
{
    /**
     * マイ読書レポートを表示する（F-36）。
     *
     * @param  Request  $request  ログイン中のユーザーを持つリクエスト
     * @param  ReadingReport  $report  読書統計を集計する
     * @return View マイ読書レポート画面
     */
    public function index(Request $request, ReadingReport $report): View
    {
        return view('reports.index', ['stats' => $report->for($request->user())]);
    }
}
