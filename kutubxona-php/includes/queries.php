<?php
/* =====================================================================
   Ma'lumotlar bazasidan o'qish (SELECT) — turli shartlar bilan.
   Barcha qiymatlar "?" bilan bog'lanadi (prepared statements).
   ===================================================================== */

/**
 * Kitoblar uchun asosiy SELECT.
 * Reyting = (muharrir bahosi × 5 + foydalanuvchi baholari yig'indisi) / (5 + baholar soni)
 */
const BOOK_SELECT = "SELECT b.id, b.title, b.author, b.publisher_id, b.genre, b.language, b.year, b.cover,
        b.description, b.rating AS base_rating, b.search_key, b.created_at,
        p.name AS publisher_name,
        (SELECT COUNT(*) FROM reviews r WHERE r.book_id = b.id) AS reviews_count,
        ROUND((b.rating * 5 + COALESCE((SELECT SUM(r2.rating) FROM reviews r2 WHERE r2.book_id = b.id), 0))
            / (5 + (SELECT COUNT(*) FROM reviews r3 WHERE r3.book_id = b.id)), 2) AS avg_rating
    FROM books b
    JOIN publishers p ON p.id = b.publisher_id";

const BOOK_SORTS = [
    'rating' => ['label' => 'Reyting bo\'yicha',  'sql' => 'avg_rating DESC, title ASC'],
    'title'  => ['label' => 'Nomi bo\'yicha',     'sql' => 'title ASC'],
    'year'   => ['label' => 'Eng yangi (yil)',    'sql' => 'year DESC, title ASC'],
    'new'    => ['label' => 'Yangi qo\'shilgan',  'sql' => 'id DESC'],
];

/** LIKE uchun maxsus belgilarni (%, _, !) ekranlash. ESCAPE '!' har ikkala bazada ishlaydi. */
function like_escape(string $s): string
{
    return str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $s);
}

/**
 * Kitoblarni filtrlar bilan qidirish.
 * $f: q, genre, publisher, min_rating, year_from, year_to, sort, fav_user
 * @return array{0: array, 1: int}  [qatorlar, jami soni]
 */
function find_books(array $f, int $page = 1, int $perPage = 8): array
{
    $where = [];
    $args  = [];

    $q = search_key((string)($f['q'] ?? ''));
    if ($q !== '') {
        foreach (explode(' ', $q) as $word) {            // har bir so'z alohida shart (AND)
            $where[] = "t.search_key LIKE ? ESCAPE '!'";
            $args[]  = '%' . like_escape($word) . '%';
        }
    }
    if (!empty($f['genre'])) {
        $where[] = 't.genre = ?';
        $args[]  = (string)$f['genre'];
    }
    if (!empty($f['publisher'])) {
        $where[] = 't.publisher_id = ?';
        $args[]  = (int)$f['publisher'];
    }
    if (isset($f['min_rating']) && (float)$f['min_rating'] > 0) {
        $where[] = 't.avg_rating >= ? + 0';
        $args[]  = (string)(float)$f['min_rating'];
    }
    if (!empty($f['year_from'])) {
        $where[] = 't.year >= ?';
        $args[]  = (int)$f['year_from'];
    }
    if (!empty($f['year_to'])) {
        $where[] = 't.year <= ?';
        $args[]  = (int)$f['year_to'];
    }
    if (!empty($f['fav_user'])) {
        $where[] = 'EXISTS (SELECT 1 FROM favorites fv WHERE fv.book_id = t.id AND fv.user_id = ?)';
        $args[]  = (int)$f['fav_user'];
    }

    $whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';
    $sortKey  = isset(BOOK_SORTS[$f['sort'] ?? '']) ? $f['sort'] : 'rating';
    $orderSql = ' ORDER BY ' . BOOK_SORTS[$sortKey]['sql'];     // faqat oq ro'yxatdan (whitelist)

    $total = (int)db_value('SELECT COUNT(*) FROM (' . BOOK_SELECT . ') t' . $whereSql, $args);

    $page   = max(1, $page);
    $offset = ($page - 1) * $perPage;
    $st = db()->prepare('SELECT t.* FROM (' . BOOK_SELECT . ') t' . $whereSql . $orderSql . ' LIMIT ? OFFSET ?');
    bind_all($st, array_merge($args, [$perPage, $offset]));
    $st->execute();
    return [$st->fetchAll(), $total];
}

function get_book(int $id): ?array
{
    return db_one('SELECT t.* FROM (' . BOOK_SELECT . ') t WHERE t.id = ?', [$id]);
}

function get_publishers(): array
{
    return db_all('SELECT p.id, p.name, p.city, p.about,
                   (SELECT COUNT(*) FROM books b WHERE b.publisher_id = p.id) AS books_count
                   FROM publishers p ORDER BY p.name');
}

function get_publisher(int $id): ?array
{
    return db_one('SELECT p.id, p.name, p.city, p.about,
                   (SELECT COUNT(*) FROM books b WHERE b.publisher_id = p.id) AS books_count
                   FROM publishers p WHERE p.id = ?', [$id]);
}

function get_genres(): array
{
    return array_column(db_all('SELECT genre, COUNT(*) AS n FROM books GROUP BY genre ORDER BY genre'), 'genre');
}

function get_reviews(int $bookId): array
{
    return db_all('SELECT r.id, r.book_id, r.user_id, r.rating, r.comment, r.created_at, r.updated_at,
                          u.full_name, u.username
                   FROM reviews r JOIN users u ON u.id = r.user_id
                   WHERE r.book_id = ? ORDER BY r.created_at DESC, r.id DESC', [$bookId]);
}

function user_favorite_ids(?int $userId): array
{
    if (!$userId) return [];
    return array_map('intval', array_column(db_all('SELECT book_id FROM favorites WHERE user_id = ?', [$userId]), 'book_id'));
}

function site_stats(): array
{
    return [
        'books'      => (int)db_value('SELECT COUNT(*) FROM books'),
        'publishers' => (int)db_value('SELECT COUNT(*) FROM publishers'),
        'users'      => (int)db_value('SELECT COUNT(*) FROM users'),
        'reviews'    => (int)db_value('SELECT COUNT(*) FROM reviews'),
        'favorites'  => (int)db_value('SELECT COUNT(*) FROM favorites'),
    ];
}

/** Qidiruv kalitlarini qayta hisoblash (nashriyot nomi o'zgarganda kerak). */
function rebuild_search_keys(?int $publisherId = null): void
{
    $sql = 'SELECT b.id, b.title, b.author, b.genre, p.name AS pub FROM books b JOIN publishers p ON p.id = b.publisher_id';
    $args = [];
    if ($publisherId) {
        $sql .= ' WHERE b.publisher_id = ?';
        $args[] = $publisherId;
    }
    foreach (db_all($sql, $args) as $b) {
        db_exec('UPDATE books SET search_key = ? WHERE id = ?', [search_key("{$b['title']} {$b['author']} {$b['pub']} {$b['genre']}"), $b['id']]);
    }
}

/** GET parametrlaridan katalog filtrlarini xavfsiz o'qiydi. */
function read_book_filters(array $src): array
{
    $str = fn($k, $max = 60) => isset($src[$k]) && is_string($src[$k]) ? mb_substr(clean_line($src[$k]), 0, $max) : '';
    $int = function ($k, $min, $max) use ($src) {
        $v = filter_var($src[$k] ?? null, FILTER_VALIDATE_INT);
        return ($v !== false && $v !== null && $v >= $min && $v <= $max) ? $v : 0;
    };
    $rating = filter_var($src['min_rating'] ?? 0, FILTER_VALIDATE_FLOAT);
    $rating = ($rating === false) ? 0.0 : max(0.0, min(5.0, (float)$rating));
    $sort = $str('sort', 10);
    return [
        'q'          => $str('q'),
        'genre'      => $str('genre', 40),
        'publisher'  => $int('publisher', 1, PHP_INT_MAX),
        'min_rating' => $rating,
        'year_from'  => $int('year_from', 1, 2100),
        'year_to'    => $int('year_to', 1, 2100),
        'sort'       => isset(BOOK_SORTS[$sort]) ? $sort : 'rating',
    ];
}

/** Sahifalash havolalari uchun faqat standart bo'lmagan filtrlar. */
function book_query_params(array $f): array
{
    return [
        'q' => $f['q'], 'genre' => $f['genre'],
        'publisher' => $f['publisher'] ?: '',
        'min_rating' => $f['min_rating'] > 0 ? $f['min_rating'] : '',
        'year_from' => $f['year_from'] ?: '', 'year_to' => $f['year_to'] ?: '',
        'sort' => $f['sort'] !== 'rating' ? $f['sort'] : '',
    ];
}
