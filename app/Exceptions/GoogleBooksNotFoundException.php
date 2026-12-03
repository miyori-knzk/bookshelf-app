<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Google Books API に、該当する書籍が無い（ISBN 検索、F-27）。
 *
 * 利用者に返す文言とステータスは、`Handler` が決める（404、Q-101）。
 */
class GoogleBooksNotFoundException extends RuntimeException {}
