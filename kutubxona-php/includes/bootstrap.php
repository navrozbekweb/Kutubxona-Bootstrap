<?php
/**
 * Har bir sahifa boshida ulanadi: sozlamalar, xavfsizlik sarlavhalari, sessiya, funksiyalar.
 */
declare(strict_types=1);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/validator.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/queries.php';
require_once __DIR__ . '/../partials/components.php';

mb_internal_encoding('UTF-8');
date_default_timezone_set(app_config('app.timezone', 'Asia/Tashkent'));

if (app_config('app.debug', false)) {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
} else {
    error_reporting(E_ALL);
    ini_set('display_errors', '0');
    ini_set('log_errors', '1');
}

/* ---------- Xavfsizlik sarlavhalari ---------- */
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: strict-origin-when-cross-origin');
// Faqat o'z domenimizdagi skriptlar ishlaydi: inline <script> bajarilmaydi (XSS'ga qarshi qo'shimcha qatlam)
header("Content-Security-Policy: default-src 'self'; img-src 'self' data: blob:; style-src 'self' 'unsafe-inline'; script-src 'self'; font-src 'self'; connect-src 'self'; frame-ancestors 'self'; base-uri 'self'; form-action 'self'");

start_secure_session();

try {
    restore_from_remember_cookie();
} catch (Throwable $e) {
    // baza hali tayyor bo'lmasa, sahifa baribir ochilsin
}

/** Kutilmagan xatolarni foydalanuvchiga chiroyli ko'rsatish (texnik matnsiz). */
set_exception_handler(function (Throwable $e) {
    error_log('[Kutubxona] ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
    $isApi = str_contains($_SERVER['SCRIPT_NAME'] ?? '', '/api/');
    http_response_code(500);
    if ($isApi) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => false, 'message' => 'Serverda xatolik yuz berdi.'], JSON_UNESCAPED_UNICODE);
    } else {
        echo '<!doctype html><meta charset="utf-8"><title>Xatolik</title><body style="font-family:sans-serif;padding:3rem;text-align:center">'
           . '<h1>Serverda xatolik</h1><p>Iltimos, keyinroq qayta urinib ko\'ring.</p>'
           . (app_config('app.debug', false) ? '<pre style="text-align:left">' . htmlspecialchars((string)$e) . '</pre>' : '')
           . '<p><a href="' . htmlspecialchars(url('index.php')) . '">Bosh sahifa</a></p></body>';
    }
});
