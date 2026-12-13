<?php
/** AJAX #5: sharhni o'chirish (DELETE) — faqat egasi yoki administrator. */
require __DIR__ . '/../includes/bootstrap.php';
api_post_guard();
$me = require_login_json();

$id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
$review = $id ? db_one('SELECT id, book_id, user_id FROM reviews WHERE id = ?', [$id]) : null;
if (!$review) {
    json_error('Sharh topilmadi.', 404);
}
if ((int)$review['user_id'] !== (int)$me['id'] && $me['role'] !== 'admin') {
    json_error('Bu sharhni o\'chirishga ruxsatingiz yo\'q.', 403);
}
db_exec('DELETE FROM reviews WHERE id = ?', [$review['id']]);
json_response(['ok' => true, 'message' => 'Sharh o\'chirildi.', 'rating' => book_rating_payload((int)$review['book_id'])]);
