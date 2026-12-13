<?php
require __DIR__ . '/includes/bootstrap.php';
$me = require_login();
$errors = [];
$tab = 'info';

if (is_post()) {
    csrf_require();
    $action = post('action');

    if ($action === 'info') {                         // UPDATE: profil ma'lumotlari
        $tab = 'info';
        $data = ['full_name' => clean_line(post('full_name')), 'email' => strtolower(clean_line(post('email')))];
        $errors = validate($data, ['full_name' => 'required|name|min:2|max:80', 'email' => 'required|email|max:120'],
            ['full_name' => 'Ism-familiya', 'email' => 'Email']);
        if (!isset($errors['email']) && db_value('SELECT COUNT(*) FROM users WHERE email = ? AND id <> ?', [$data['email'], $me['id']])) {
            $errors['email'] = 'Bu email boshqa foydalanuvchiga tegishli.';
        }
        if (!$errors) {
            db_exec('UPDATE users SET full_name = ?, email = ? WHERE id = ?', [$data['full_name'], $data['email'], $me['id']]);
            flash('success', 'Profil ma\'lumotlari yangilandi.');
            redirect('profile.php');
        }
    } elseif ($action === 'password') {               // UPDATE: parolni almashtirish
        $tab = 'password';
        $cur = post('current_password'); $new = post('new_password'); $new2 = post('new_password2');
        $errors = validate(['current_password' => $cur, 'new_password' => $new],
            ['current_password' => 'required', 'new_password' => 'required|password|max:72'],
            ['current_password' => 'Joriy parol', 'new_password' => 'Yangi parol']);
        $row = db_one('SELECT password_hash FROM users WHERE id = ?', [$me['id']]);
        if (!isset($errors['current_password']) && !password_verify($cur, $row['password_hash'])) {
            $errors['current_password'] = 'Joriy parol noto\'g\'ri.';
        }
        if (!isset($errors['new_password']) && $new !== $new2) {
            $errors['new_password2'] = 'Yangi parollar mos kelmadi.';
        }
        if (!$errors) {
            db_exec('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($new, PASSWORD_DEFAULT), $me['id']]);
            session_regenerate_id(true);
            flash('success', 'Parol muvaffaqiyatli almashtirildi.');
            redirect('profile.php');
        }
    }
}

$myReviews = db_all('SELECT r.id, r.rating, r.comment, r.created_at, b.id AS book_id, b.title
                     FROM reviews r JOIN books b ON b.id = r.book_id
                     WHERE r.user_id = ? ORDER BY r.created_at DESC', [$me['id']]);
$favCount = (int)db_value('SELECT COUNT(*) FROM favorites WHERE user_id = ?', [$me['id']]);

$title = 'Profil';
$extraScripts = ['auth.js'];
include __DIR__ . '/partials/header.php';
?>
<h1 class="display-6 fw-bold mb-4"><i class="bi bi-person-circle text-primary me-2"></i>Mening profilim</h1>
<div class="row g-4">
    <div class="col-12 col-lg-4">
        <div class="card border-0 shadow-sm text-center"><div class="card-body">
            <div class="avatar mx-auto mb-3"><?= e(mb_strtoupper(mb_substr($me['full_name'], 0, 1))) ?></div>
            <h2 class="h5 mb-0"><?= e($me['full_name']) ?></h2>
            <p class="text-body-secondary mb-2">@<?= e($me['username']) ?></p>
            <span class="badge text-bg-<?= $me['role'] === 'admin' ? 'danger' : 'secondary' ?>"><?= $me['role'] === 'admin' ? 'Administrator' : 'O\'quvchi' ?></span>
            <hr>
            <div class="row small">
                <div class="col"><strong class="d-block fs-5"><?= count($myReviews) ?></strong>Sharh</div>
                <div class="col"><strong class="d-block fs-5"><?= $favCount ?></strong>Sevimli</div>
            </div>
            <p class="small text-body-secondary mt-3 mb-0">Ro'yxatdan o'tgan: <?= e(fmt_date($me['created_at'])) ?></p>
        </div></div>
    </div>
    <div class="col-12 col-lg-8">
        <ul class="nav nav-pills mb-3" role="tablist">
            <li class="nav-item"><button class="nav-link <?= $tab === 'info' ? 'active' : '' ?>" data-bs-toggle="pill" data-bs-target="#p-info" type="button">Ma'lumotlar</button></li>
            <li class="nav-item"><button class="nav-link <?= $tab === 'password' ? 'active' : '' ?>" data-bs-toggle="pill" data-bs-target="#p-pass" type="button">Parol</button></li>
            <li class="nav-item"><button class="nav-link" data-bs-toggle="pill" data-bs-target="#p-reviews" type="button">Sharhlarim <span class="badge text-bg-light border"><?= count($myReviews) ?></span></button></li>
        </ul>
        <div class="tab-content">
            <div class="tab-pane fade <?= $tab === 'info' ? 'show active' : '' ?>" id="p-info">
                <form method="post" class="card border-0 shadow-sm card-body" novalidate>
                    <?= csrf_field() ?><input type="hidden" name="action" value="info">
                    <div class="mb-3"><label class="form-label" for="full_name">Ism-familiya</label>
                        <input class="form-control<?= inv($errors, 'full_name') ?>" id="full_name" name="full_name" value="<?= e($_POST['full_name'] ?? $me['full_name']) ?>" required maxlength="80"><?= err($errors, 'full_name') ?></div>
                    <div class="mb-3"><label class="form-label" for="email">Email</label>
                        <input type="email" class="form-control<?= inv($errors, 'email') ?>" id="email" name="email" value="<?= e($_POST['email'] ?? $me['email']) ?>" required maxlength="120"><?= err($errors, 'email') ?></div>
                    <div class="mb-3"><label class="form-label">Login</label><input class="form-control" value="<?= e($me['username']) ?>" disabled></div>
                    <div><button class="btn btn-primary" type="submit"><i class="bi bi-save me-1"></i>Saqlash</button></div>
                </form>
            </div>
            <div class="tab-pane fade <?= $tab === 'password' ? 'show active' : '' ?>" id="p-pass">
                <form method="post" class="card border-0 shadow-sm card-body" novalidate>
                    <?= csrf_field() ?><input type="hidden" name="action" value="password">
                    <div class="mb-3"><label class="form-label" for="current_password">Joriy parol</label>
                        <input type="password" class="form-control<?= inv($errors, 'current_password') ?>" id="current_password" name="current_password" required autocomplete="current-password"><?= err($errors, 'current_password') ?></div>
                    <div class="mb-3"><label class="form-label" for="password">Yangi parol</label>
                        <div class="input-group has-validation">
                            <input type="password" class="form-control<?= inv($errors, 'new_password') ?>" id="password" name="new_password" required minlength="8" maxlength="72" autocomplete="new-password">
                            <button class="btn btn-outline-secondary toggle-password" type="button" data-target="#password" aria-label="Ko'rsatish"><i class="bi bi-eye"></i></button>
                            <?= err($errors, 'new_password') ?>
                        </div>
                        <div class="progress mt-2" style="height:6px"><div class="progress-bar" id="pwBar" style="width:0%"></div></div>
                    </div>
                    <div class="mb-3"><label class="form-label" for="new_password2">Yangi parolni takrorlang</label>
                        <input type="password" class="form-control<?= inv($errors, 'new_password2') ?>" id="new_password2" name="new_password2" required autocomplete="new-password"><?= err($errors, 'new_password2') ?></div>
                    <div><button class="btn btn-primary" type="submit"><i class="bi bi-key me-1"></i>Parolni almashtirish</button></div>
                </form>
            </div>
            <div class="tab-pane fade" id="p-reviews">
                <?php if ($myReviews): ?>
                    <div class="list-group shadow-sm" id="reviewList" data-delete-url="<?= e(url('api/review_delete.php')) ?>">
                    <?php foreach ($myReviews as $r): ?>
                        <div class="list-group-item review-item" id="review-<?= (int)$r['id'] ?>">
                            <div class="d-flex justify-content-between align-items-start gap-2">
                                <div><a class="fw-semibold" href="<?= e(url('book.php?id=' . (int)$r['book_id'])) ?>"><?= eu($r['title']) ?></a><br><?= stars_html((float)$r['rating'], false) ?>
                                    <small class="text-body-secondary ms-2"><?= e(fmt_date($r['created_at'])) ?></small></div>
                                <button type="button" class="btn btn-sm btn-outline-danger review-delete" data-id="<?= (int)$r['id'] ?>" title="O'chirish"><i class="bi bi-trash"></i></button>
                            </div>
                            <p class="mb-0 mt-2"><?= nl2br(e($r['comment'])) ?></p>
                        </div>
                    <?php endforeach; ?>
                    </div>
                <?php else: ?><div class="alert alert-info">Siz hali sharh yozmagansiz.</div><?php endif; ?>
            </div>
        </div>
    </div>
</div>
<?php include __DIR__ . '/partials/footer.php'; ?>
