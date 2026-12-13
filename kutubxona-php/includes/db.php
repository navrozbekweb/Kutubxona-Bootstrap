<?php
/**
 * Ma'lumotlar bazasi bilan ishlash (PDO).
 * Barcha so'rovlar PREPARED STATEMENT orqali bajariladi — SQL injection'dan himoya.
 */

function app_config(?string $key = null, $default = null)
{
    static $cfg = null;
    if ($cfg === null) {
        $cfg = require __DIR__ . '/config.php';
    }
    if ($key === null) {
        return $cfg;
    }
    $val = $cfg;
    foreach (explode('.', $key) as $part) {
        if (!is_array($val) || !array_key_exists($part, $val)) {
            return $default;
        }
        $val = $val[$part];
    }
    return $val;
}

function db(): PDO
{
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }
    $cfg = app_config('db');
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,   // haqiqiy prepared statement
    ];
    if ($cfg['driver'] === 'mysql') {
        $m = $cfg['mysql'];
        $dsnBase = "mysql:host={$m['host']};port={$m['port']};charset={$m['charset']}";
        $pdo = new PDO($dsnBase, $m['user'], $m['pass'], $options);
        $dbName = preg_replace('/[^A-Za-z0-9_]/', '', $m['name']);
        $pdo->exec("CREATE DATABASE IF NOT EXISTS `$dbName` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        $pdo->exec("USE `$dbName`");
    } else {
        $path = $cfg['sqlite_path'];
        if (!is_dir(dirname($path))) {
            mkdir(dirname($path), 0775, true);
        }
        $pdo = new PDO('sqlite:' . $path, null, null, $options);
        $pdo->exec('PRAGMA foreign_keys = ON');
        $pdo->exec('PRAGMA busy_timeout = 5000');
    }
    install_if_needed($pdo, $cfg['driver']);
    return $pdo;
}

function db_driver(): string
{
    return app_config('db.driver', 'sqlite');
}

/** Jadvallar yo'q bo'lsa — sxemani yaratib, boshlang'ich ma'lumotlarni kiritadi. */
function install_if_needed(PDO $pdo, string $driver): void
{
    try {
        if ($pdo->query('SELECT 1 FROM users LIMIT 1')->fetch() !== false) {
            return;                                         // baza tayyor
        }
        // Jadvallar bor (masalan, schema.mysql.sql qo'lda import qilingan), lekin bo'sh — faqat ma'lumot kiritamiz
        if ($pdo->query('SELECT 1 FROM books LIMIT 1')->fetch() === false) {
            seed_database($pdo);
        }
        return;
    } catch (PDOException $e) {
        // jadval yo'q — o'rnatamiz
    }
    $file = __DIR__ . '/../database/schema.' . ($driver === 'mysql' ? 'mysql' : 'sqlite') . '.sql';
    $sql = file_get_contents($file);
    // MySQL faylidagi CREATE DATABASE / USE qatorlarini o'tkazib yuboramiz (yuqorida bajarilgan)
    $sql = preg_replace('/^\s*(CREATE DATABASE|USE)\b.*$/mi', '', $sql);
    foreach (array_filter(array_map('trim', explode(';', $sql))) as $stmt) {
        $pdo->exec($stmt);
    }
    seed_database($pdo);
}

function seed_database(PDO $pdo): void
{
    require_once __DIR__ . '/helpers.php';
    $data = require __DIR__ . '/../database/seed_data.php';
    $pdo->beginTransaction();

    $ins = $pdo->prepare('INSERT INTO users (username, email, full_name, password_hash, role) VALUES (?, ?, ?, ?, ?)');
    foreach (app_config('seed_users') as $u) {
        $ins->execute([$u['username'], $u['email'], $u['full_name'], password_hash($u['password'], PASSWORD_DEFAULT), $u['role']]);
    }

    $insP = $pdo->prepare('INSERT INTO publishers (name, city, about) VALUES (?, ?, ?)');
    $pubIds = [];
    foreach ($data['publishers'] as [$name, $city, $about]) {
        $insP->execute([$name, $city, $about]);
        $pubIds[$name] = (int)$pdo->lastInsertId();
    }

    $insB = $pdo->prepare('INSERT INTO books (title, author, publisher_id, genre, language, year, rating, cover, description, search_key)
                           VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
    $bookIds = [];
    foreach ($data['books'] as [$title, $author, $pub, $genre, $lang, $year, $rating, $cover, $desc]) {
        $key = search_key("$title $author $pub $genre");
        $insB->execute([$title, $author, $pubIds[$pub], $genre, $lang, $year, $rating, $cover, $desc, $key]);
        $bookIds[$title] = (int)$pdo->lastInsertId();
    }

    $uid = $pdo->prepare('SELECT id FROM users WHERE username = ?');
    $insR = $pdo->prepare('INSERT INTO reviews (book_id, user_id, rating, comment) VALUES (?, ?, ?, ?)');
    foreach ($data['reviews'] as [$bookTitle, $username, $rating, $comment]) {
        $uid->execute([$username]);
        $userId = (int)$uid->fetchColumn();
        if ($userId && isset($bookIds[$bookTitle])) {
            $insR->execute([$bookIds[$bookTitle], $userId, $rating, $comment]);
        }
    }
    $pdo->commit();
}

/** Parametrlarni turiga qarab bog'lash (butun son -> INT, qolgani -> STR). */
function bind_all(PDOStatement $st, array $params): void
{
    $i = 1;
    foreach ($params as $v) {
        if (is_int($v)) {
            $st->bindValue($i++, $v, PDO::PARAM_INT);
        } elseif ($v === null) {
            $st->bindValue($i++, null, PDO::PARAM_NULL);
        } else {
            $st->bindValue($i++, (string)$v, PDO::PARAM_STR);
        }
    }
}

/** SELECT: barcha qatorlar */
function db_all(string $sql, array $params = []): array
{
    $st = db()->prepare($sql);
    bind_all($st, $params);
    $st->execute();
    return $st->fetchAll();
}

/** SELECT: bitta qator yoki null */
function db_one(string $sql, array $params = []): ?array
{
    $st = db()->prepare($sql);
    bind_all($st, $params);
    $st->execute();
    $row = $st->fetch();
    return $row === false ? null : $row;
}

/** SELECT: bitta qiymat */
function db_value(string $sql, array $params = [])
{
    $st = db()->prepare($sql);
    bind_all($st, $params);
    $st->execute();
    $v = $st->fetchColumn();
    return $v === false ? null : $v;
}

/** INSERT / UPDATE / DELETE: ta'sirlangan qatorlar soni */
function db_exec(string $sql, array $params = []): int
{
    $st = db()->prepare($sql);
    bind_all($st, $params);
    $st->execute();
    return $st->rowCount();
}
