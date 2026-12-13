<?php
/* =====================================================================
   Autorizatsiya: sessiya + "meni eslab qol" cookie
   ===================================================================== */

const REMEMBER_COOKIE = 'kt_remember';
const REMEMBER_DAYS   = 30;

function is_https(): bool
{
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
}

function cookie_options(int $expires = 0): array
{
    return [
        'expires'  => $expires,
        'path'     => base_url() === '' ? '/' : base_url() . '/',
        'secure'   => is_https(),
        'httponly' => true,       // JavaScript cookie'ni o'qiy olmaydi (XSS'dan himoya)
        'samesite' => 'Lax',      // boshqa saytdan kelgan POST so'rovlarda yuborilmaydi (CSRF)
    ];
}

function start_secure_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_name('KTSESSID');
    $opts = cookie_options(0);
    unset($opts['expires']);              // session_set_cookie_params() 'expires' kalitini qabul qilmaydi
    $opts['lifetime'] = 0;                // brauzer yopilguncha
    session_set_cookie_params($opts);
    session_start();
}

/** Joriy foydalanuvchi (bazadan har so'rovda yangilanadi) yoki null. */
function current_user(): ?array
{
    static $cache = false;
    if ($cache !== false) {
        return $cache;
    }
    $cache = null;
    $id = (int)($_SESSION['user_id'] ?? 0);
    if ($id > 0) {
        $cache = db_one('SELECT id, username, email, full_name, role, created_at FROM users WHERE id = ?', [$id]);
        if (!$cache) {
            unset($_SESSION['user_id']);
        }
    }
    return $cache;
}

function is_admin(): bool
{
    $u = current_user();
    return $u !== null && $u['role'] === 'admin';
}

function login_user(array $user, bool $remember = false): void
{
    session_regenerate_id(true);           // session fixation hujumidan himoya
    $_SESSION['user_id'] = (int)$user['id'];
    unset($_SESSION['login_fail'], $_SESSION['login_lock']);
    if ($remember) {
        issue_remember_cookie((int)$user['id']);
    }
}

function logout_user(): void
{
    $uid = (int)($_SESSION['user_id'] ?? 0);
    if ($uid) {
        db_exec('UPDATE users SET remember_selector = NULL, remember_hash = NULL, remember_expires = NULL WHERE id = ?', [$uid]);
    }
    setcookie(REMEMBER_COOKIE, '', cookie_options(time() - 3600));
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        setcookie(session_name(), '', cookie_options(time() - 3600));
    }
    session_destroy();
}

function require_login(): array
{
    $u = current_user();
    if (!$u) {
        flash('warning', 'Bu sahifani ko\'rish uchun tizimga kiring.');
        $_SESSION['intended'] = ($_SERVER['REQUEST_METHOD'] === 'GET') ? basename($_SERVER['SCRIPT_NAME']) . (empty($_SERVER['QUERY_STRING']) ? '' : '?' . $_SERVER['QUERY_STRING']) : null;
        redirect('login.php');
    }
    return $u;
}

function require_admin(): array
{
    $u = require_login();
    if ($u['role'] !== 'admin') {
        http_response_code(403);
        $title = '403 — Ruxsat yo\'q';
        include __DIR__ . '/../partials/forbidden.php';
        exit;
    }
    return $u;
}

/** AJAX uchun: kirmagan bo'lsa JSON xato qaytaradi. */
function require_login_json(): array
{
    $u = current_user();
    if (!$u) {
        json_error('Bu amalni bajarish uchun tizimga kiring.', 401);
    }
    return $u;
}

function require_admin_json(): array
{
    $u = require_login_json();
    if ($u['role'] !== 'admin') {
        json_error('Bu amal faqat administrator uchun.', 403);
    }
    return $u;
}

/* ---------- "Meni eslab qol" (cookie orqali kirish) ---------- */

function issue_remember_cookie(int $userId): void
{
    $selector  = bin2hex(random_bytes(9));
    $validator = bin2hex(random_bytes(32));
    $expires   = time() + REMEMBER_DAYS * 86400;
    db_exec('UPDATE users SET remember_selector = ?, remember_hash = ?, remember_expires = ? WHERE id = ?',
        [$selector, hash('sha256', $validator), $expires, $userId]);
    setcookie(REMEMBER_COOKIE, $selector . ':' . $validator, cookie_options($expires));
}

/** Sessiya yo'q, lekin cookie bor bo'lsa — foydalanuvchini tiklaydi. */
function restore_from_remember_cookie(): void
{
    if (!empty($_SESSION['user_id']) || empty($_COOKIE[REMEMBER_COOKIE]) || !is_string($_COOKIE[REMEMBER_COOKIE])) {
        return;
    }
    $parts = explode(':', $_COOKIE[REMEMBER_COOKIE], 2);
    if (count($parts) !== 2 || !ctype_xdigit($parts[0]) || !ctype_xdigit($parts[1])) {
        setcookie(REMEMBER_COOKIE, '', cookie_options(time() - 3600));
        return;
    }
    [$selector, $validator] = $parts;
    $row = db_one('SELECT id, remember_hash, remember_expires FROM users WHERE remember_selector = ?', [$selector]);
    if ($row && (int)$row['remember_expires'] > time() && hash_equals((string)$row['remember_hash'], hash('sha256', $validator))) {
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int)$row['id'];
        issue_remember_cookie((int)$row['id']);   // token yangilanadi
    } else {
        setcookie(REMEMBER_COOKIE, '', cookie_options(time() - 3600));
    }
}
