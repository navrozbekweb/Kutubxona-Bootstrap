**O'ZBEKISTON RESPUBLIKASI OLIY TA'LIM, FAN VA INNOVATSIYALAR VAZIRLIGI**
**SHAROF RASHIDOV NOMIDAGI SAMARQAND DAVLAT UNIVERSITETI**

SUN'IY INTELLEKT VA RAQAMLI TEXNOLOGIYALAR INSTITUTI
HISOBLASH TIZIMLARI MUHANDISLIGI KAFEDRASI
Axborot tizimlari va texnologiyalari yo'nalishi

**Veb tizimlari fanidan**

**3 – Mustaqil ish**
**MAVZU: Kutubxona — onlayn kutubxona veb-tizimining dinamik va interaktiv qismlari (PHP, JavaScript, AJAX)**

Bajardi: Mamatov Axror, ATT-302
Qabul qildi: Rashidov A.E.

Samarqand 2026

---

# 1. Maqsad va qisqacha tavsif

1-mustaqil ishda «Kutubxona» tizimi yaratilgan, 2-mustaqil ishda uning dizayni Bootstrap 5 bilan qayta shakllantirilgan. Ushbu ishda xuddi shu tizim (bir xil mavzu, bir xil dizayn, bir xil kitoblar va nashriyotlar) **PHP** serveri, **ma'lumotlar bazasi**, **JavaScript** va **AJAX** yordamida dinamik va interaktiv ko'rinishga keltirildi.

Tizimda foydalanuvchi ro'yxatdan o'tadi, tizimga kiradi, kitoblarni qidiradi va filtrlaydi, baho va sharh qoldiradi, sevimlilarga qo'shadi. Administrator esa admin panel orqali kitob, nashriyot, foydalanuvchi va sharhlarni boshqaradi.

**Texnologiyalar:** PHP 8 (PDO), SQLite / MySQL, Bootstrap 5.3 + Bootstrap Icons (lokal nusxa), JavaScript (ES5+, kutubxonasiz), AJAX (`XMLHttpRequest` + JSON).

# 2. Ishga tushirish

```
php -S localhost:8000 router.php        →  http://localhost:8000
```

yoki XAMPP: papkani `htdocs` ga ko'chirib, Apache'ni yoqing → `http://localhost/kutubxona-php/`. Baza va boshlang'ich ma'lumotlar birinchi so'rovda avtomatik yaratiladi. MySQL ishlatish uchun `includes/config.php` da `'driver' => 'mysql'` qilinadi.

| Rol | Login | Parol |
|---|---|---|
| Administrator | admin | Admin#2026 |
| O'quvchi | demo | Demo#2026 |

# 3. Ma'lumotlar bazasi

| Jadval | Asosiy maydonlar | Vazifasi |
|------|--------------|----------|
| `users` | id, username, email, full_name, password_hash, role, remember_* | foydalanuvchilar va rollar (user / admin) |
| `publishers` | id, name, city, about | nashriyotlar |
| `books` | id, title, author, publisher_id, genre, language, year, rating, cover, description, search_key | kitoblar |
| `reviews` | id, book_id, user_id, rating (1–5), comment, created_at, updated_at | sharh va baholar (bir kitobga bir foydalanuvchi — bitta sharh) |
| `favorites` | user_id, book_id | sevimli kitoblar |

Jadvallar orasidagi bog'lanish `FOREIGN KEY` orqali berilgan; kitob yoki foydalanuvchi o'chirilganda unga tegishli sharh va sevimlilar `ON DELETE CASCADE` bilan o'chadi. Kitobning ko'rsatiladigan reyting qiymati muharrir bahosi va foydalanuvchi baholarining vaznli o'rtachasi sifatida SQL ichida hisoblanadi.

# 4. Baholash mezonlari bo'yicha bajarilgan ishlar

| № | Mezon | Qayerda va qanday bajarilgan |
|---|--------|------------------------------------------|
| 1 | Formadan kelgan ma'lumotlarni qabul qilish | `register.php`, `login.php`, `profile.php` (2 ta forma), `admin/book_edit.php` (rasm yuklash bilan, `multipart/form-data`), `admin/publishers.php`, `api/review.php`. Ma'lumotlar `$_POST` / `$_FILES` dan `post()` yordamchisi orqali olinadi, `clean_line()` / `clean_text()` bilan tozalanadi. |
| 2 | SQL injection va XSS dan himoya | **SQL injection:** barcha so'rovlar PDO *prepared statements* (`includes/db.php`: `db_all`, `db_one`, `db_value`, `db_exec`), qiymatlar `?` orqali bog'lanadi; `EMULATE_PREPARES=false`; saralash maydoni faqat oq ro'yxatdan (`BOOK_SORTS`); `LIKE` dagi `%` va `_` ekranlanadi. **XSS:** chiqarishda hamma matn `e()` (`htmlspecialchars`) orqali o'tadi; kirishda `strip_tags`; JavaScript'da `textContent` ishlatiladi; `Content-Security-Policy: script-src 'self'` — inline skriptlar bajarilmaydi. Qo'shimcha: CSRF token (`csrf_field()`, `X-CSRF-Token`), `HttpOnly` va `SameSite` cookie, yuklangan rasmlarni `finfo` bilan tekshirish. |
| 3 | Validatsiya | Server tomonida `includes/validator.php` (`required`, `min`, `max`, `email`, `username`, `password`, `int`, `between`, `in`, `name`). Mijoz tomonida HTML5 atributlari (`required`, `pattern`, `minlength`) + Bootstrap `was-validated` (`app.js`). Xatolar maydon ostida (`invalid-feedback`) ko'rsatiladi. |
| 4 | Ro'yxatdan o'tish va parol-login tizimi, cookie / session | `register.php`, `login.php`, `logout.php`, `includes/auth.php`. Parol `password_hash()` (bcrypt) bilan saqlanadi, `password_verify()` bilan tekshiriladi. Kirgan foydalanuvchi **sessiya**da (`session_regenerate_id`) saqlanadi; «Meni eslab qol» belgilansa **cookie** (`kt_remember`: selector + xeshlangan validator, 30 kun) orqali qayta kiradi. 5 ta noto'g'ri urinishdan keyin 5 daqiqa bloklanadi. |
| 5 | Admin sahifa va autorizatsiya | `admin/` papkasi: `index.php` (statistika), `books.php`, `book_edit.php`, `publishers.php`, `users.php`, `reviews.php`. Har bir sahifa `require_admin()` bilan himoyalangan: mehmon — kirish sahifasiga, oddiy foydalanuvchi — 403 sahifaga yo'naltiriladi. AJAX endpointlarda `require_admin_json()`. |
| 6 | Forma ma'lumotlarini bazaga qo'shish (INSERT) | Ro'yxatdan o'tish (`users`), yangi kitob (`books`), yangi nashriyot (`publishers`), sharh (`reviews`), sevimlilarga qo'shish (`favorites`). |
| 7 | Ma'lumotlarni turli shartlar bilan chiqarish (SELECT) | `find_books()` (`includes/queries.php`): matn bo'yicha qidiruv (`LIKE`), janr, nashriyot, minimal reyting, yil oralig'i, saralash (reyting / nomi / yil / yangi), sahifalash (`LIMIT/OFFSET`), sevimlilar (`EXISTS`). Qo'shimcha: `top.php` (eng yaxshi 10 ta, janr bo'yicha eng sara, eng ko'p baholangan), `admin/index.php` (`GROUP BY`, `JOIN`), `admin/users.php` (rol va matn bo'yicha), `admin/reviews.php` (baho bo'yicha). |
| 8 | Ma'lumotlarni tahrirlash (UPDATE) | Kitobni tahrirlash (`admin/book_edit.php?id=…`), nashriyotni tahrirlash, profil ma'lumotlari va parolni almashtirish (`profile.php`), sharhni yangilash (`api/review.php`), foydalanuvchi rolini o'zgartirish (`api/admin_action.php`). |
| 9 | Ma'lumotlarni o'chirish (DELETE) | Kitob, nashriyot, foydalanuvchi, sharh o'chirish (`api/admin_action.php`), o'z sharhini o'chirish (`api/review_delete.php`), sevimlilardan olib tashlash. O'chirishdan oldin tasdiqlash oynasi chiqadi; o'zini o'chirish va kitobi bor nashriyotni o'chirish taqiqlangan. |
| 10 | JavaScript: kamida 5 ta interaktiv element | 11 ta element — quyidagi 5.1 bo'limga qarang. |
| 11 | AJAX: kamida 5 ta asinxron jarayon | 8 ta jarayon — quyidagi 5.2 bo'limga qarang. |
| 12 | Barcha ko'rsatkichlar tanlangan mavzuga bog'liq | Hammasi yagona «Kutubxona» tizimi ichida: kitob, nashriyot, muallif, janr, sharh, sevimlilar. |
| 13 | Hisobotni tayyorlash va HEMISga yuklash | Ushbu hisobot (`HISOBOT-3.docx`). |
| 14 | Natijalarni 13.12.2026 gacha himoya qilish | Tizim ishga tushirishga tayyor; kirish ma'lumotlari 2-bo'limda. |

# 5. JavaScript va AJAX

## 5.1. JavaScript yordamida yaratilgan interaktiv elementlar

| № | Element | Fayl |
|---|------------------------------|--------|
| 1 | Yorug' / qorong'i rejim tugmasi (tanlov `localStorage` da saqlanadi) | `theme.js`, `app.js` |
| 2 | Parolni ko'rsatish / yashirish tugmasi | `app.js` |
| 3 | Parol kuchi ko'rsatkichi (progress bar) va talablar ro'yxati (jonli belgilanadi) | `auth.js` |
| 4 | Interaktiv yulduzcha bilan baholash (ustiga kelganda yonadi, izoh: «Yomon … Ajoyib!») | `book.js` + CSS |
| 5 | Belgilar sanagichi (sharh 500, tavsif 2000 belgi) | `app.js` |
| 6 | Kartalar / ro'yxat ko'rinishini almashtirish (tanlov eslab qolinadi) | `catalog.js` |
| 7 | «Tepaga qaytish» tugmasi (sahifa pastga aylantirilganda paydo bo'ladi) | `app.js` |
| 8 | Admin jadvalida jonli filtr va ustun bosib saralash | `admin.js` |
| 9 | Mijoz tomonida forma tekshiruvi (Bootstrap `was-validated`) | `app.js` |
| 10 | Muqovaning oldindan ko'rinishi (ro'yxatdan tanlanganda yoki fayl tanlanganda) | `admin.js` |
| 11 | Havolani nusxalash tugmasi va toast-xabarlar, tasdiqlash oynalari | `book.js`, `app.js` |

## 5.2. AJAX yordamida bajariladigan asinxron jarayonlar

Barcha so'rovlar sahifani qayta yuklamasdan, `XMLHttpRequest` orqali (`KT.ajax()` yordamchisi, `app.js`) PHP endpointga yuboriladi; javob JSON formatida qaytadi.

| № | Jarayon | JavaScript | PHP (fonda) |
|---|----------------------------|------|----------|
| 1 | Jonli qidiruv: yuqori paneldagi maydonga birinchi harfdan boshlab natijalar ro'yxati chiqadi | `app.js` | `api/search.php` |
| 2 | Katalogda filtr, saralash va sahifalash — sahifa yangilanmaydi, manzil qatori yangilanadi | `catalog.js` | `api/books.php` |
| 3 | Sevimlilarga qo'shish / olib tashlash (yurakcha tugmasi) | `app.js` | `api/favorite.php` |
| 4 | Sharh qo'shish va tahrirlash — sharh ro'yxatga darhol qo'shiladi, reyting yangilanadi | `book.js` | `api/review.php` |
| 5 | Sharhni o'chirish | `app.js` | `api/review_delete.php` |
| 6 | Ro'yxatdan o'tishda login va email bandligini fonda tekshirish | `auth.js` | `api/check_user.php` |
| 7 | Adminda kitob / nashriyot / foydalanuvchi / sharhni o'chirish va rolni o'zgartirish | `admin.js` | `api/admin_action.php` |
| 8 | Admin statistikasini har 15 soniyada avtomatik yangilash | `admin.js` | `api/stats.php` |

# 6. Xavfsizlik va tekshiruv natijalari

Tizim avtomatik tekshirildi (SQLite va MySQL/MariaDB rejimlarida, jami 50 dan ortiq tekshiruv, barchasi muvaffaqiyatli o'tdi) va brauzerda (Chromium) interaktiv elementlar sinovdan o'tkazildi; brauzer konsolida xato yoki ogohlantirish kuzatilmadi.

| Tekshiruv | Natija |
|--------------------|--------------|
| Kirish formasiga `admin' OR '1'='1' --` kiritish | rad etildi («Login yoki parol noto'g'ri») |
| Qidiruv va filtrlarga `' UNION SELECT …`, `;DROP TABLE books`, `%` kiritish | xavfsiz, jadval saqlanib qoldi |
| Ism maydoniga `<script>alert(1)</script>`, sharhga `<img onerror=…>` kiritish | skript bajarilmadi, matn ekranlandi |
| CSRF tokensiz POST so'rov | 419 xato bilan rad etildi |
| Mehmon / oddiy foydalanuvchi admin sahifalarida | mos ravishda yo'naltirish / 403 |
| Boshqa foydalanuvchining sharhini o'chirishga urinish | 403 |
| Takroriy login yoki email bilan ro'yxatdan o'tish | rad etildi |
| `includes/`, `storage/` (baza fayli) manzillariga brauzerdan murojaat | 403 |

# 7. Ekran ko'rinishlari

![Bosh sahifa va jonli qidiruv (AJAX #1)](docs/screens/01-bosh-sahifa.png){ width=95% }

![Katalog: filtrlar AJAX orqali, ro'yxat ko'rinishi (JS #6)](docs/screens/02-katalog-ajax.png){ width=95% }

![Ro'yxatdan o'tish: validatsiya, parol kuchi, bandlikni tekshirish](docs/screens/03-royxatdan-otish.png){ width=95% }

![Kitob sahifasi: AJAX sharh va interaktiv yulduzchalar](docs/screens/04-kitob-sharh.png){ width=95% }

![Admin panel: statistika AJAX orqali yangilanadi](docs/screens/05-admin-panel.png){ width=95% }

![Admin: kitoblar jadvali (qidiruv, saralash, tahrirlash, o'chirish)](docs/screens/06-admin-kitoblar.png){ width=95% }

![Qorong'i rejim (JS #1)](docs/screens/07-qorongi-rejim.png){ width=95% }

# 8. Xulosa

3-mustaqil ish davomida «Kutubxona» tizimi statik sahifalardan to'liq dinamik veb ilovaga aylantirildi: PHP va ma'lumotlar bazasi bilan ishlash, foydalanuvchilarni ro'yxatdan o'tkazish va autorizatsiya qilish, admin panel, CRUD amallari, ma'lumotlarni xavfsiz qabul qilish (validatsiya, SQL injection va XSS dan himoya), 11 ta JavaScript interaktiv element va 8 ta AJAX jarayoni amalga oshirildi.
