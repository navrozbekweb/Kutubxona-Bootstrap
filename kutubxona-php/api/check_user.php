<?php
/** AJAX #6: ro'yxatdan o'tishda login / email bandligini fonda tekshirish. GET ?field=username|email&value=... */
require __DIR__ . '/../includes/bootstrap.php';

$field = get('field');
$value = strtolower(clean_line(get('value')));
if (!in_array($field, ['username', 'email'], true)) {
    json_error('Noto\'g\'ri maydon.', 422);
}
$errors = validate(['v' => $value], ['v' => $field === 'username' ? 'required|username' : 'required|email|max:120'],
    ['v' => $field === 'username' ? 'Login' : 'Email']);
if ($errors) {
    json_response(['ok' => true, 'valid' => false, 'available' => false, 'message' => $errors['v']]);
}
// Ustun nomi foydalanuvchidan emas, yuqoridagi oq ro'yxatdan olinadi (SQL'ga to'g'ridan-to'g'ri qo'yilmaydi)
$col = $field === 'username' ? 'username' : 'email';
$taken = (int)db_value("SELECT COUNT(*) FROM users WHERE $col = ?", [$value]) > 0;
json_response([
    'ok' => true, 'valid' => true, 'available' => !$taken,
    'message' => $taken ? ($field === 'username' ? 'Bu login band.' : 'Bu email allaqachon ro\'yxatdan o\'tgan.')
                        : ($field === 'username' ? 'Login bo\'sh — foydalanish mumkin.' : 'Email bo\'sh.'),
]);
