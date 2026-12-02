<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Google Books API から、書籍情報を一時的に取得できなかった（ISBN 検索、F-27）。
 *
 * 上限超過（429）・Google 側のエラー（5xx）・接続の失敗・時間切れ・壊れた応答が当たる。
 * 利用者に返す文言とステータスは、`Handler` が決める（502、Q-101）。
 */
class GoogleBooksUnavailableException extends RuntimeException {}
