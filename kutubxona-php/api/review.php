<?php
/** AJAX #4: sharh qo'shish yoki tahrirlash (INSERT / UPDATE). */
require __DIR__ . '/../includes/bootstrap.php';
api_post_guard();
$me = require_login_json();

$data = [
    'book_id' => post('book_id'),
    'rating'  => post('rating'),
    'comment' => clean_text(post('comment')),
];
$errors = validate($data, [
    'book_id' => 'required|int',
    'rating'  => 'required|int|between:1,5',
    'comment' => 'required|min:5|max:500',
], ['book_id' => 'Kitob', 'rating' => 'Baho', 'comment' => 'Fikr']);
if ($errors) {
    json_error('Formada xatolar bor.', 422, $errors);
}

$bookId = (int)$data['book_id'];
if (!db_value('SELECT COUNT(*) FROM books WHERE id = ?', [$bookId])) {
    json_error('Kitob topilmadi.', 404);
}

$existing = db_one('SELECT id FROM reviews WHERE book_id = ? AND user_id = ?', [$bookId, $me['id']]);
if ($existing) {
    db_exec('UPDATE reviews SET rating = ?, comment = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?',
        [(int)$data['rating'], $data['comment'], $existing['id']]);
    $reviewId = (int)$existing['id'];
    $created  = false;
} else {
    db_exec('INSERT INTO reviews (book_id, user_id, rating, comment) VALUES (?, ?, ?, ?)',
        [$bookId, $me['id'], (int)$data['rating'], $data['comment']]);
    $reviewId = (int)db()->lastInsertId();
    $created  = true;
}

$row = db_one('SELECT r.id, r.book_id, r.user_id, r.rating, r.comment, r.created_at, r.updated_at, u.full_name, u.username
               FROM reviews r JOIN users u ON u.id = r.user_id WHERE r.id = ?', [$reviewId]);
json_response([
    'ok'      => true,
    'created' => $created,
    'message' => $created ? 'Sharhingiz qo\'shildi. Rahmat!' : 'Sharhingiz yangilandi.',
    'html'    => review_item($row, $me),
    'review_id' => $reviewId,
    'rating'  => book_rating_payload($bookId),
]);
