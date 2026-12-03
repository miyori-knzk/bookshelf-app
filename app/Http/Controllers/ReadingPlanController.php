<?php

namespace App\Http\Controllers;

use App\Enums\ReadingPlanStatus;
use App\Http\Requests\IndexReadingPlanRequest;
use App\Http\Requests\StoreReadingPlanRequest;
use App\Http\Requests\UpdateReadingPlanRequest;
use App\Models\Book;
use App\Models\ReadingPlan;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

/**
 * 読書計画の一覧・作成・編集・削除・読了（F-28〜F-32）。
 *
 * どれもルートの `auth` ミドルウェアでログインを確かめる。編集・更新・削除・読了は ReadingPlanPolicy で
 * 計画した本人だけに許し、読了した計画の編集・更新・読了は許さない（`$this->authorize()`、Q-105）。
 */
class ReadingPlanController extends Controller
{
    /**
     * 自分の読書計画の一覧を表示する（F-28）。状態で絞り込める。
     *
     * @param  IndexReadingPlanRequest  $request  絞り込む状態（不正な値は取り除き済み、Q-103）
     * @return View 読書計画一覧画面
     */
    public function index(IndexReadingPlanRequest $request): View
    {
        $status = $request->validated('status');

        return view('reading-plans.index', [
            'readingPlans' => ReadingPlan::listFor($request->user(), $request->enum('status', ReadingPlanStatus::class)),
            'currentStatus' => $status,
        ]);
    }

    /**
     * 読書計画の作成画面を表示する（F-29）。
     *
     * 書籍の選択欄は、全書籍をタイトル順に並べる。同じタイトルは ID の大きい順（Q-104）。
     *
     * @return View 読書計画の作成画面
     */
    public function create(): View
    {
        return view('reading-plans.create', ['books' => Book::orderBy('title')->orderByDesc('id')->get()]);
    }

    /**
     * 読書計画を登録する（F-29）。状態は進行中になる。
     *
     * @param  StoreReadingPlanRequest  $request  書籍と期日（入力チェック済み）
     * @return RedirectResponse 読書計画一覧への移動
     */
    public function store(StoreReadingPlanRequest $request): RedirectResponse
    {
        $request->user()->readingPlans()->create($request->validated());

        return redirect()->route('reading-plans.index')->with('success', '読書計画を登録しました。');
    }

    /**
     * 読書計画の編集画面を表示する（F-30）。
     *
     * @param  ReadingPlan  $plan  編集する読書計画
     * @return View 読書計画の編集画面
     */
    public function edit(ReadingPlan $plan): View
    {
        $this->authorize('update', $plan);

        return view('reading-plans.edit', ['readingPlan' => $plan->load('book')]);
    }

    /**
     * 読書計画の期日を更新する（F-30）。
     *
     * 入力チェックは認可より先に動く（Q-105）。
     *
     * @param  UpdateReadingPlanRequest  $request  期日（入力チェック済み）
     * @param  ReadingPlan  $plan  更新する読書計画
     * @return RedirectResponse 読書計画一覧への移動
     */
    public function update(UpdateReadingPlanRequest $request, ReadingPlan $plan): RedirectResponse
    {
        $this->authorize('update', $plan);

        $plan->reschedule($request->validated('target_date'));

        return redirect()->route('reading-plans.index')->with('success', '読書計画を更新しました。');
    }

    /**
     * 読書計画を削除する（F-31）。
     *
     * 終わったら、押した画面（絞り込んだ一覧）へ戻る。Referer が無く、直前の画面も無ければ一覧へ移動する（Q-109）。
     *
     * @param  ReadingPlan  $plan  削除する読書計画
     * @return RedirectResponse 押した画面への移動
     */
    public function destroy(ReadingPlan $plan): RedirectResponse
    {
        $this->authorize('delete', $plan);

        $plan->delete();

        return back(fallback: route('reading-plans.index'))->with('success', '読書計画を削除しました。');
    }

    /**
     * 読書計画を読了にする（F-32）。
     *
     * 終わったら、押した画面（絞り込んだ一覧）へ戻る。Referer が無く、直前の画面も無ければ一覧へ移動する（Q-109）。
     *
     * @param  ReadingPlan  $plan  読了にする読書計画
     * @return RedirectResponse 押した画面への移動
     */
    public function complete(ReadingPlan $plan): RedirectResponse
    {
        $this->authorize('complete', $plan);

        $plan->complete();

        return back(fallback: route('reading-plans.index'))->with('success', '読書計画を読了にしました。');
    }
}
