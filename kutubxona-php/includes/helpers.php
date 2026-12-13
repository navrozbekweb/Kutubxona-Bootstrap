<?php
/* =====================================================================
   Umumiy yordamchi funksiyalar
   ===================================================================== */

/** XSS'dan himoya: chiqarishdan oldin barcha matn shu funksiya orqali o'tadi. */
function e($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Sayt manzili (papka ichida joylashgan bo'lsa ham to'g'ri ishlaydi). */
function base_url(): string
{
    static $base = null;
    if ($base === null) {
        $dir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
        $dir = preg_replace('#/(admin|api)$#', '', $dir);
        $base = rtrim($dir, '/');
    }
    return $base;
}

function url(string $path = ''): string
{
    return base_url() . '/' . ltrim($path, '/');
}

function asset(string $path): string
{
    return url('assets/' . ltrim($path, '/'));
}

function redirect(string $path): void
{
    header('Location: ' . (preg_match('#^https?://#', $path) ? '/' : url($path)));
    exit;
}

/* ---------- O'zbek alifbosi (1-mustaqil ishdagi toUzbek bilan bir xil) ---------- */

function uz(?string $text): string
{
    $text = (string)$text;
    $q = "['\x{2018}\x{2019}\x{02BB}\x{02BC}`]";
    $map = [
        "/G$q/u" => 'Ğ', "/g$q/u" => 'ğ',
        "/O$q/u" => 'Ö', "/o$q/u" => 'ö',
        '/SH/u' => 'Ş', '/Sh/u' => 'Ş', '/sh/u' => 'ş',
        '/CH/u' => 'Ç', '/Ch/u' => 'Ç', '/ch/u' => 'ç',
    ];
    return preg_replace(array_keys($map), array_values($map), $text);
}

/** Uzbek alifbosi: ma'lumotlar bazasidagi qiymatni ekranga xavfsiz chiqarish */
function eu($value): string
{
    return e(uz((string)$value));
}

/**
 * Qidiruv kaliti: apostrof va diakritiklarsiz, kichik harfda.
 * Ikkala alifbo (o', g', sh, ch  va  ö, ğ, ş, ç) bir xil kalitga keladi: "O'tkan" = "Ötkan" = "otkan".
 */
function search_key(string $text): string
{
    $s = mb_strtolower($text, 'UTF-8');
    $s = preg_replace("/['\x{2018}\x{2019}\x{02BB}\x{02BC}`]/u", '', $s);
    $s = strtr($s, ['ğ' => 'g', 'ö' => 'o', 'ş' => 'sh', 'ç' => 'ch', 'ü' => 'u', 'ı' => 'i']);
    return trim(preg_replace('/\s+/u', ' ', $s));
}

/* ---------- Kirish ma'lumotlarini tozalash ---------- */

/** Bir qatorli matn: bo'sh joylar, boshqaruv belgilari va HTML teglar olib tashlanadi. */
function clean_line($value): string
{
    $v = is_string($value) ? $value : '';
    $v = preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $v);
    $v = strip_tags($v);
    return trim(preg_replace('/\s+/u', ' ', $v));
}

/** Ko'p qatorli matn (izoh, tavsif): qator uzilishlari saqlanadi, teglar olib tashlanadi. */
function clean_text($value): string
{
    $v = is_string($value) ? $value : '';
    $v = str_replace("\r\n", "\n", $v);
    $v = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $v);
    $v = strip_tags($v);
    return trim($v);
}

function post(string $key, string $default = ''): string
{
    return isset($_POST[$key]) && is_string($_POST[$key]) ? $_POST[$key] : $default;
}

function get(string $key, string $default = ''): string
{
    return isset($_GET[$key]) && is_string($_GET[$key]) ? $_GET[$key] : $default;
}

function get_int(string $key, int $default = 0): int
{
    $v = filter_var($_GET[$key] ?? null, FILTER_VALIDATE_INT);
    return $v === false || $v === null ? $default : $v;
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

/* ---------- Flash xabarlar va eski qiymatlar ---------- */

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function take_flashes(): array
{
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

function old(string $key, $default = ''): string
{
    return e($_SESSION['old'][$key] ?? $default);
}

function set_old(array $data, array $skip = ['password', 'password2', 'csrf_token']): void
{
    $_SESSION['old'] = array_diff_key($data, array_flip($skip));
}

function clear_old(): void
{
    unset($_SESSION['old']);
}

/* ---------- JSON javob (AJAX uchun) ---------- */

function json_response(array $data, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

function json_error(string $message, int $status = 400, array $errors = []): void
{
    json_response(['ok' => false, 'message' => $message, 'errors' => $errors], $status);
}

/* ---------- CSRF himoyasi ---------- */

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function csrf_valid(): bool
{
    $sent = $_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    return is_string($sent) && $sent !== '' && hash_equals($_SESSION['csrf'] ?? '', $sent);
}

/** Oddiy sahifa uchun: noto'g'ri token bo'lsa to'xtatadi. */
function csrf_require(): void
{
    if (!csrf_valid()) {
        http_response_code(419);
        exit('Sessiya muddati tugagan yoki so\'rov noto\'g\'ri (CSRF). Sahifani yangilab qayta urinib ko\'ring.');
    }
}

/* ---------- Ko'rsatish yordamchilari ---------- */

function cover_url(string $cover): string
{
    // Faqat "cover1.jpg" yoki "uploads/xxxx.jpg" ko'rinishidagi nomlarga ruxsat beriladi (path traversal'dan himoya)
    if (!preg_match('#^(uploads/)?[A-Za-z0-9_\-]+\.(jpg|jpeg|png|webp)$#', $cover)
        || !is_file(__DIR__ . '/../assets/img/covers/' . $cover)) {
        $cover = 'cover1.jpg';
    }
    return asset('img/covers/' . $cover);
}

function stars_html(float $value, bool $showNumber = true): string
{
    $html = '<span class="stars d-inline-flex align-items-center gap-1 small text-body-secondary" title="Reyting: '
        . number_format($value, 1) . ' / 5"><span aria-hidden="true">';
    for ($i = 1; $i <= 5; $i++) {
        $html .= $i <= round($value)
            ? '<i class="bi bi-star-fill text-star me-1"></i>'
            : '<i class="bi bi-star text-body-tertiary me-1"></i>';
    }
    $html .= '</span>';
    if ($showNumber) {
        $html .= '<span>' . number_format($value, 1) . '</span>';
    }
    return $html . '</span>';
}

function fmt_date(?string $dt): string
{
    if (!$dt) {
        return '';
    }
    $ts = strtotime($dt . ' UTC');
    return $ts ? date('d.m.Y H:i', $ts) : e($dt);
}

function plural_books(int $n): string
{
    return $n . ' ta kitob';
}

/* ---------- Forma xatolarini ko'rsatish ---------- */

function inv(array $errors, string $key): string
{
    return isset($errors[$key]) ? ' is-invalid' : '';
}

function err(array $errors, string $key): string
{
    return '<div class="invalid-feedback">' . e($errors[$key] ?? '') . '</div>';
}

/** Faqat sayt ichidagi xavfsiz manzilga yo'naltirish (open redirect'dan himoya). */
function safe_local_path(?string $p): ?string
{
    if ($p && preg_match('#^[A-Za-z0-9_\-/]+\.php(\?[A-Za-z0-9_=&%.\-]*)?$#', $p) && !str_contains($p, '//')) {
        return $p;
    }
    return null;
}

/** API: faqat POST va to'g'ri CSRF token bilan. */
function api_post_guard(): void
{
    if (!is_post()) {
        header('Allow: POST');
        json_error('Faqat POST so\'rov qabul qilinadi.', 405);
    }
    if (!csrf_valid()) {
        json_error('Sessiya muddati tugagan. Sahifani yangilang.', 419);
    }
}

/** Kitobning yangilangan reytingi (AJAX javoblari uchun). */
function book_rating_payload(int $bookId): array
{
    $b = get_book($bookId);
    return $b ? [
        'avg'     => round((float)$b['avg_rating'], 1),
        'count'   => (int)$b['reviews_count'],
        'stars'   => stars_html((float)$b['avg_rating']),
    ] : ['avg' => 0, 'count' => 0, 'stars' => ''];
}

/** Foydalanuvchi yuklagan muqovani (uploads/) diskdan o'chirish. Standart muqovalarga tegmaydi. */
function delete_uploaded_cover(string $cover): void
{
    if (str_starts_with($cover, 'uploads/')) {
        $path = __DIR__ . '/../assets/img/covers/uploads/' . basename($cover);
        if (is_file($path)) @unlink($path);
    }
}
