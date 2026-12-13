<?php
/** AJAX #7: admin amallari — o'chirish va rolni o'zgartirish (sahifa yangilanmaydi). */
require __DIR__ . '/../includes/bootstrap.php';
api_post_guard();
$me = require_admin_json();

$action = post('action');
$id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
if (!$id) {
    json_error('Noto\'g\'ri identifikator.', 422);
}

switch ($action) {
    case 'delete_book':
        $b = db_one('SELECT id, cover FROM books WHERE id = ?', [$id]);
        if (!$b) json_error('Kitob topilmadi.', 404);
        db_exec('DELETE FROM books WHERE id = ?', [$id]);          // sharh va sevimlilar CASCADE bilan o'chadi
        delete_uploaded_cover($b['cover']);
        json_response(['ok' => true, 'message' => 'Kitob o\'chirildi.']);

    case 'delete_review':
        if (!db_value('SELECT COUNT(*) FROM reviews WHERE id = ?', [$id])) json_error('Sharh topilmadi.', 404);
        db_exec('DELETE FROM reviews WHERE id = ?', [$id]);
        json_response(['ok' => true, 'message' => 'Sharh o\'chirildi.']);

    case 'delete_publisher':
        if (!db_value('SELECT COUNT(*) FROM publishers WHERE id = ?', [$id])) json_error('Nashriyot topilmadi.', 404);
        if ((int)db_value('SELECT COUNT(*) FROM books WHERE publisher_id = ?', [$id]) > 0) {
            json_error('Bu nashriyotda kitoblar bor. Avval kitoblarni o\'chiring yoki boshqa nashriyotga o\'tkazing.', 409);
        }
        db_exec('DELETE FROM publishers WHERE id = ?', [$id]);
        json_response(['ok' => true, 'message' => 'Nashriyot o\'chirildi.']);

    case 'delete_user':
        if ($id === (int)$me['id']) json_error('O\'zingizni o\'chira olmaysiz.', 409);
        $u = db_one('SELECT id, role FROM users WHERE id = ?', [$id]);
        if (!$u) json_error('Foydalanuvchi topilmadi.', 404);
        db_exec('DELETE FROM users WHERE id = ?', [$id]);
        json_response(['ok' => true, 'message' => 'Foydalanuvchi o\'chirildi.']);

    case 'set_role':
        $role = post('role');
        if (!in_array($role, ['user', 'admin'], true)) json_error('Noto\'g\'ri rol.', 422);
        if ($id === (int)$me['id']) json_error('O\'z rolingizni o\'zgartira olmaysiz.', 409);
        if (!db_value('SELECT COUNT(*) FROM users WHERE id = ?', [$id])) json_error('Foydalanuvchi topilmadi.', 404);
        db_exec('UPDATE users SET role = ? WHERE id = ?', [$role, $id]);
        json_response(['ok' => true, 'message' => 'Rol yangilandi.', 'role' => $role]);

    default:
        json_error('Noma\'lum amal.', 422);
}
