<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Google Books API が、こちらの要求を拒否した（ISBN 検索、F-27）。
 *
 * キーが不正・無効（400・403）など、こちらの設定の誤りが当たる。試し直しても直らない。
 * 利用者に返す文言とステータスは、`Handler` が決める（500、Q-101）。
 */
class GoogleBooksRejectedException extends RuntimeException {}
