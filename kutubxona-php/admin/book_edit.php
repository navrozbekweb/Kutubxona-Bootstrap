<?php
require __DIR__ . '/../includes/bootstrap.php';
require_admin();

$id   = get_int('id');
$book = $id ? db_one('SELECT * FROM books WHERE id = ?', [$id]) : null;
if ($id && !$book) {
    flash('danger', 'Kitob topilmadi.');
    redirect('admin/books.php');
}
$publishers = get_publishers();
$pubIds = array_map(fn($p) => (string)$p['id'], $publishers);
$errors = [];

// Mavjud muqovalar ro'yxati
function available_covers(): array
{
    $dir = __DIR__ . '/../assets/img/covers/';
    $list = array_map('basename', glob($dir . 'cover*.jpg') ?: []);
    sort($list);
    foreach (glob($dir . 'uploads/*.{jpg,jpeg,png,webp}', GLOB_BRACE) ?: [] as $f) $list[] = 'uploads/' . basename($f);
    return $list;
}

/** Yuklangan rasmni tekshirish va saqlash. Muvaffaqiyatda nisbiy nom, aks holda xato matni. */
function handle_cover_upload(array $file, ?string &$error): ?string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return null;
    if ($file['error'] !== UPLOAD_ERR_OK) { $error = 'Rasm yuklashda xatolik yuz berdi.'; return null; }
    if ($file['size'] > 2 * 1024 * 1024) { $error = 'Rasm hajmi 2 MB dan oshmasligi kerak.'; return null; }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$mime] ?? null;
    if (!$ext || @getimagesize($file['tmp_name']) === false) { $error = 'Faqat JPG, PNG yoki WEBP rasm yuklash mumkin.'; return null; }
    $dir = __DIR__ . '/../assets/img/covers/uploads';
    if (!is_dir($dir)) mkdir($dir, 0775, true);
    $name = 'u' . bin2hex(random_bytes(8)) . '.' . $ext;     // foydalanuvchi bergan nom ishlatilmaydi
    if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $name)) { $error = 'Rasmni saqlab bo\'lmadi.'; return null; }
    return 'uploads/' . $name;
}

$covers = available_covers();
$form = [
    'title' => $book['title'] ?? '', 'author' => $book['author'] ?? '', 'publisher_id' => (string)($book['publisher_id'] ?? ''),
    'genre' => $book['genre'] ?? '', 'language' => $book['language'] ?? "O'zbek", 'year' => (string)($book['year'] ?? date('Y')),
    'rating' => number_format((float)($book['rating'] ?? 4.0), 1, '.', ''), 'cover' => $book['cover'] ?? 'cover1.jpg',
    'description' => $book['description'] ?? '',
];

if (is_post()) {
    csrf_require();
    $form = [
        'title' => clean_line(post('title')), 'author' => clean_line(post('author')), 'publisher_id' => post('publisher_id'),
        'genre' => clean_line(post('genre')), 'language' => clean_line(post('language')), 'year' => clean_line(post('year')),
        'rating' => clean_line(post('rating')), 'cover' => post('cover'), 'description' => clean_text(post('description')),
    ];
    $errors = validate($form, [
        'title' => 'required|min:2|max:150', 'author' => 'required|min:3|max:100', 'publisher_id' => 'required|int',
        'genre' => 'required|min:3|max:40', 'language' => 'required|max:30', 'year' => 'required|int|between:1,2100',
        'rating' => 'required|between:0,5', 'description' => 'required|min:10|max:2000',
    ], ['title' => 'Nomi', 'author' => 'Muallif', 'publisher_id' => 'Nashriyot', 'genre' => 'Janr', 'language' => 'Til',
        'year' => 'Yil', 'rating' => 'Reyting', 'description' => 'Tavsif']);
    if (!isset($errors['publisher_id']) && !in_array($form['publisher_id'], $pubIds, true)) $errors['publisher_id'] = 'Nashriyot tanlanmagan.';
    if (!in_array($form['cover'], $covers, true)) $form['cover'] = 'cover1.jpg';

    $upErr = null;
    $uploaded = handle_cover_upload($_FILES['cover_file'] ?? [], $upErr);
    if ($upErr) $errors['cover_file'] = $upErr;

    if (!$errors) {
        $cover = $uploaded ?? $form['cover'];
        $pubName = db_value('SELECT name FROM publishers WHERE id = ?', [(int)$form['publisher_id']]);
        $key = search_key("{$form['title']} {$form['author']} $pubName {$form['genre']}");
        $vals = [$form['title'], $form['author'], (int)$form['publisher_id'], $form['genre'], $form['language'],
                 (int)$form['year'], round((float)$form['rating'], 1), $cover, $form['description'], $key];
        if ($book) {                                   // UPDATE
            db_exec('UPDATE books SET title=?, author=?, publisher_id=?, genre=?, language=?, year=?, rating=?, cover=?, description=?, search_key=? WHERE id=?',
                array_merge($vals, [$book['id']]));
            if ($uploaded && $book['cover'] !== $cover) delete_uploaded_cover($book['cover']);
            flash('success', 'Kitob ma\'lumotlari yangilandi.');
        } else {                                       // INSERT
            db_exec('INSERT INTO books (title, author, publisher_id, genre, language, year, rating, cover, description, search_key) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', $vals);
            flash('success', 'Yangi kitob qo\'shildi.');
        }
        redirect('admin/books.php');
    }
    if ($uploaded) delete_uploaded_cover($uploaded);   // xato bo'lsa, yuklangan faylni qoldirmaymiz
}

$genres = get_genres();
$title = $book ? 'Kitobni tahrirlash' : 'Yangi kitob';
$extraScripts = ['admin.js'];
include __DIR__ . '/../partials/header.php';
include __DIR__ . '/../partials/admin_nav.php';
?>
<h2 class="h4 mb-3"><?= $book ? 'Kitobni tahrirlash: ' . eu($book['title']) : 'Yangi kitob qo\'shish' ?></h2>
<form method="post" enctype="multipart/form-data" class="card border-0 shadow-sm card-body" novalidate id="bookForm">
    <?= csrf_field() ?>
    <div class="row g-3">
        <div class="col-12 col-md-8">
            <div class="row g-3">
                <div class="col-12"><label class="form-label" for="title">Nomi *</label>
                    <input class="form-control<?= inv($errors, 'title') ?>" id="title" name="title" value="<?= e($form['title']) ?>" required maxlength="150"><?= err($errors, 'title') ?></div>
                <div class="col-12 col-md-6"><label class="form-label" for="author">Muallif *</label>
                    <input class="form-control<?= inv($errors, 'author') ?>" id="author" name="author" value="<?= e($form['author']) ?>" required maxlength="100"><?= err($errors, 'author') ?></div>
                <div class="col-12 col-md-6"><label class="form-label" for="publisher_id">Nashriyot *</label>
                    <select class="form-select<?= inv($errors, 'publisher_id') ?>" id="publisher_id" name="publisher_id" required>
                        <option value="">— tanlang —</option>
                        <?php foreach ($publishers as $p): ?><option value="<?= (int)$p['id'] ?>" <?= $form['publisher_id'] === (string)$p['id'] ? 'selected' : '' ?>><?= eu($p['name']) ?></option><?php endforeach; ?>
                    </select><?= err($errors, 'publisher_id') ?></div>
                <div class="col-6 col-md-4"><label class="form-label" for="genre">Janr *</label>
                    <input class="form-control<?= inv($errors, 'genre') ?>" id="genre" name="genre" list="genreList" value="<?= e($form['genre']) ?>" required maxlength="40">
                    <datalist id="genreList"><?php foreach ($genres as $g): ?><option value="<?= e($g) ?>"><?php endforeach; ?></datalist><?= err($errors, 'genre') ?></div>
                <div class="col-6 col-md-3"><label class="form-label" for="language">Til *</label>
                    <input class="form-control<?= inv($errors, 'language') ?>" id="language" name="language" value="<?= e($form['language']) ?>" required maxlength="30"><?= err($errors, 'language') ?></div>
                <div class="col-6 col-md-2"><label class="form-label" for="year">Yil *</label>
                    <input type="number" class="form-control<?= inv($errors, 'year') ?>" id="year" name="year" value="<?= e($form['year']) ?>" min="1" max="2100" required><?= err($errors, 'year') ?></div>
                <div class="col-6 col-md-3"><label class="form-label" for="rating">Reyting (0–5) *</label>
                    <input type="number" step="0.1" class="form-control<?= inv($errors, 'rating') ?>" id="rating" name="rating" value="<?= e($form['rating']) ?>" min="0" max="5" required><?= err($errors, 'rating') ?></div>
                <div class="col-12"><label class="form-label" for="description">Tavsif *</label>
                    <textarea class="form-control<?= inv($errors, 'description') ?>" id="description" name="description" rows="4" required minlength="10" maxlength="2000"><?= e($form['description']) ?></textarea>
                    <div class="d-flex justify-content-between"><?= err($errors, 'description') ?><small class="text-body-secondary ms-auto"><span id="descCount">0</span>/2000</small></div></div>
            </div>
        </div>
        <div class="col-12 col-md-4">
            <label class="form-label">Muqova</label>
            <!-- JS #10: tanlangan muqovaning oldindan ko'rinishi -->
            <div style="max-width:180px" class="mb-2" id="coverPreviewBox"><?= book_cover($form['cover'], 'Muqova') ?></div>
            <select class="form-select mb-2" name="cover" id="coverSelect" data-base="<?= e(asset('img/covers/')) ?>">
                <?php foreach ($covers as $c): ?><option value="<?= e($c) ?>" <?= $form['cover'] === $c ? 'selected' : '' ?>><?= e($c) ?></option><?php endforeach; ?>
            </select>
            <label class="form-label small" for="cover_file">yoki yangi rasm yuklang (JPG/PNG/WEBP, ≤ 2 MB)</label>
            <input type="file" class="form-control<?= inv($errors, 'cover_file') ?>" id="cover_file" name="cover_file" accept="image/jpeg,image/png,image/webp"><?= err($errors, 'cover_file') ?>
        </div>
    </div>
    <div class="mt-4 d-flex gap-2">
        <button class="btn btn-primary" type="submit"><i class="bi bi-save me-1"></i>Saqlash</button>
        <a class="btn btn-outline-secondary" href="<?= e(url('admin/books.php')) ?>">Bekor qilish</a>
    </div>
</form>
<?php include __DIR__ . '/../partials/footer.php'; ?>
