<?php
/** AJAX #3: kitobni sevimlilarga qo'shish / olib tashlash (toggle). */
require __DIR__ . '/../includes/bootstrap.php';
api_post_guard();
$me = require_login_json();

$bookId = filter_var($_POST['book_id'] ?? null, FILTER_VALIDATE_INT);
if (!$bookId || !db_value('SELECT COUNT(*) FROM books WHERE id = ?', [$bookId])) {
    json_error('Kitob topilmadi.', 404);
}

$exists = db_value('SELECT COUNT(*) FROM favorites WHERE user_id = ? AND book_id = ?', [$me['id'], $bookId]);
if ($exists) {
    db_exec('DELETE FROM favorites WHERE user_id = ? AND book_id = ?', [$me['id'], $bookId]);
    $fav = false;
} else {
    db_exec('INSERT INTO favorites (user_id, book_id) VALUES (?, ?)', [$me['id'], $bookId]);
    $fav = true;
}
json_response([
    'ok'      => true,
    'fav'     => $fav,
    'total'   => (int)db_value('SELECT COUNT(*) FROM favorites WHERE user_id = ?', [$me['id']]),
    'message' => $fav ? 'Sevimlilarga qo\'shildi.' : 'Sevimlilardan olib tashlandi.',
]);
