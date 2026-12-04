<?php

namespace App\Http\Controllers;

use App\Services\NotificationList;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;

/**
 * 通知の一覧と既読化（F-34・F-35）。
 *
 * どれもルートの `auth` ミドルウェアでログインを確かめる。既読化は NotificationPolicy で
 * 受信者本人だけに許す（`$this->authorize()`、Q-116）。
 */
class NotificationController extends Controller
{
    /**
     * 自分の通知の一覧を表示する（F-34）。
     *
     * 既読も含めて全件を、未読を上、既読を下にして出す（Q-115）。
     *
     * @param  Request  $request  ログイン中のユーザーを持つリクエスト
     * @param  NotificationList  $notifications  一覧の順で通知を用意する
     * @return View 通知一覧画面
     */
    public function index(Request $request, NotificationList $notifications): View
    {
        return view('notifications.index', [
            'notifications' => $notifications->for($request->user()),
        ]);
    }

    /**
     * 通知を既読にする（F-35）。既読の通知は、既読の日時を変えない（Q-116）。
     *
     * @param  string  $id  通知の ID（UUID）
     * @return RedirectResponse 通知一覧への移動
     */
    public function read(string $id): RedirectResponse
    {
        $notification = DatabaseNotification::findOrFail($id);

        $this->authorize('read', $notification);

        $notification->markAsRead();

        return redirect()->route('notifications.index')->with('success', '通知を既読にしました。');
    }
}
