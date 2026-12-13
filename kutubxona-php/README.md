# Kutubxona — 3-mustaqil ish (PHP + JavaScript + AJAX)

1- va 2-mustaqil ishda yaratilgan **Kutubxona** veb tizimining (Bootstrap 5 dizayni) dinamik va interaktiv versiyasi:
ma'lumotlar bazasi, ro'yxatdan o'tish / kirish, admin panel, CRUD amallari, JavaScript va AJAX.

Batafsil hisobot: `HISOBOT-3.md` (Word nusxasi: `HISOBOT-3.docx`).

## Ishga tushirish

### 1-usul: PHP ichki serveri (eng oson)
PHP 8.1+ kerak (`pdo_sqlite`, `mbstring`, `fileinfo` kengaytmalari — odatda yoqilgan).

```sh
cd kutubxona-php
php -S localhost:8000 router.php
```
Brauzerda: <http://localhost:8000>. Baza (SQLite) va boshlang'ich ma'lumotlar **birinchi so'rovda avtomatik yaratiladi**.

### 2-usul: XAMPP (Apache)
1. Papkani `C:\xampp\htdocs\kutubxona-php` ga ko'chiring.
2. XAMPP Control Panel'da **Apache**ni ishga tushiring.
3. Brauzerda: <http://localhost/kutubxona-php/>

### MySQL (phpMyAdmin) bilan ishlatish — ixtiyoriy
1. XAMPP'da **MySQL**ni ham ishga tushiring.
2. `includes/config.php` da `'driver' => 'mysql'` qiling (login/parol kerak bo'lsa `mysql` bo'limida o'zgartiring).
3. Sahifani oching — `kutubxona` bazasi va jadvallar avtomatik yaratiladi.
   (Qo'lda: phpMyAdmin → Import → `database/schema.mysql.sql`; ma'lumotlar keyin avtomatik to'ldiriladi.)

## Tayyor hisoblar (birinchi ishga tushirishda yaratiladi)
| Rol | Login | Parol |
|---|---|---|
| Administrator | `admin` | `Admin#2026` |
| O'quvchi | `demo` | `Demo#2026` |

> Haqiqiy serverga joylashdan oldin parollarni o'zgartiring (`includes/config.php`, yoki profil sahifasi orqali).
> Bazani noldan boshlash: `storage/kutubxona.sqlite` faylini o'chiring (MySQL'da — `kutubxona` bazasini).

## Tuzilma
```
index.php, books.php, book.php, publishers.php, publisher.php, top.php   — ochiq sahifalar
register.php, login.php, logout.php, profile.php, favorites.php          — foydalanuvchi bo'limi
admin/                    — admin panel (kitoblar, nashriyotlar, foydalanuvchilar, sharhlar)
api/                      — AJAX endpointlar (JSON)
includes/                 — config, db (PDO), auth (sessiya/cookie), validator, helpers, queries
partials/                 — header, footer, qayta ishlatiladigan komponentlar
assets/                   — css, js, rasmlar, Bootstrap (lokal nusxa — internet shart emas)
database/                 — schema.sqlite.sql, schema.mysql.sql, seed_data.php
storage/                  — SQLite fayli (brauzerdan yopiq)
```
