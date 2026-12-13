<?php
require __DIR__ . '/includes/bootstrap.php';
if (current_user()) redirect('index.php');

$errors = [];
if (is_post()) {
    csrf_require();
    $data = [
        'full_name' => clean_line(post('full_name')),
        'username'  => strtolower(clean_line(post('username'))),
        'email'     => strtolower(clean_line(post('email'))),
        'password'  => post('password'),
        'password2' => post('password2'),
    ];
    $errors = validate($data, [
        'full_name' => 'required|name|min:2|max:80',
        'username'  => 'required|username',
        'email'     => 'required|email|max:120',
        'password'  => 'required|password|max:72',
    ], ['full_name' => 'Ism-familiya', 'username' => 'Login', 'email' => 'Email', 'password' => 'Parol']);

    if (!isset($errors['password2']) && $data['password'] !== $data['password2']) {
        $errors['password2'] = 'Parollar bir-biriga mos kelmadi.';
    }
    if (!isset($errors['username']) && db_value('SELECT COUNT(*) FROM users WHERE username = ?', [$data['username']])) {
        $errors['username'] = 'Bu login band. Boshqasini tanlang.';
    }
    if (!isset($errors['email']) && db_value('SELECT COUNT(*) FROM users WHERE email = ?', [$data['email']])) {
        $errors['email'] = 'Bu email bilan allaqachon ro\'yxatdan o\'tilgan.';
    }

    if (!$errors) {
        try {
            // INSERT: ma'lumotlar formadan bazaga yoziladi, parol esa faqat xesh (password_hash) ko'rinishida saqlanadi
            db_exec('INSERT INTO users (username, email, full_name, password_hash, role) VALUES (?, ?, ?, ?, ?)',
                [$data['username'], $data['email'], $data['full_name'], password_hash($data['password'], PASSWORD_DEFAULT), 'user']);
            $user = db_one('SELECT id FROM users WHERE username = ?', [$data['username']]);
            login_user($user, false);
            clear_old();
            flash('success', 'Xush kelibsiz, ' . $data['full_name'] . '! Ro\'yxatdan muvaffaqiyatli o\'tdingiz.');
            redirect('index.php');
        } catch (PDOException $ex) {
            $errors['username'] = 'Bu login yoki email band. Qayta urinib ko\'ring.';
        }
    }
    set_old($data);
}

$title = 'Ro\'yxatdan o\'tish';
$extraScripts = ['auth.js'];
include __DIR__ . '/partials/header.php';
?>
<div class="row justify-content-center"><div class="col-12 col-md-9 col-lg-6 col-xl-5">
<div class="card border-0 shadow-sm"><div class="card-body p-4">
    <h1 class="h3 text-center mb-1"><i class="bi bi-person-plus text-primary me-2"></i>Ro'yxatdan o'tish</h1>
    <p class="text-center text-body-secondary small">Sharh yozish va sevimli kitoblarni saqlash uchun hisob yarating.</p>

    <form method="post" action="<?= e(url('register.php')) ?>" id="registerForm" novalidate data-check-url="<?= e(url('api/check_user.php')) ?>">
        <?= csrf_field() ?>
        <div class="form-floating mb-3">
            <input type="text" class="form-control<?= inv($errors, 'full_name') ?>" id="full_name" name="full_name" placeholder="Ism-familiya" value="<?= old('full_name') ?>" required minlength="2" maxlength="80" autocomplete="name">
            <label for="full_name">Ism-familiya</label>
            <?= err($errors, 'full_name') ?>
        </div>
        <div class="form-floating mb-3">
            <input type="text" class="form-control<?= inv($errors, 'username') ?>" id="username" name="username" placeholder="Login" value="<?= old('username') ?>" required minlength="3" maxlength="30" pattern="[A-Za-z][A-Za-z0-9_]{2,29}" autocomplete="username">
            <label for="username">Login (lotin harf, raqam, _)</label>
            <?= err($errors, 'username') ?>
            <div class="form-text" id="usernameHint"></div>
        </div>
        <div class="form-floating mb-3">
            <input type="email" class="form-control<?= inv($errors, 'email') ?>" id="email" name="email" placeholder="Email" value="<?= old('email') ?>" required maxlength="120" autocomplete="email">
            <label for="email">Email</label>
            <?= err($errors, 'email') ?>
            <div class="form-text" id="emailHint"></div>
        </div>
        <div class="mb-3">
            <div class="input-group has-validation">
                <div class="form-floating flex-grow-1">
                    <input type="password" class="form-control<?= inv($errors, 'password') ?>" id="password" name="password" placeholder="Parol" required minlength="8" maxlength="72" autocomplete="new-password">
                    <label for="password">Parol</label>
                </div>
                <!-- JS #2: parolni ko'rsatish / yashirish -->
                <button class="btn btn-outline-secondary toggle-password" type="button" data-target="#password" aria-label="Parolni ko'rsatish"><i class="bi bi-eye"></i></button>
                <?= err($errors, 'password') ?>
            </div>
            <!-- JS #3: parol kuchi ko'rsatkichi -->
            <div class="progress mt-2" style="height:6px"><div class="progress-bar" id="pwBar" role="progressbar" style="width:0%"></div></div>
            <ul class="list-unstyled small mt-2 mb-0 pw-rules" id="pwRules">
                <li data-rule="len"><i class="bi bi-circle me-1"></i>Kamida 8 ta belgi</li>
                <li data-rule="alpha"><i class="bi bi-circle me-1"></i>Harf</li>
                <li data-rule="digit"><i class="bi bi-circle me-1"></i>Raqam</li>
                <li data-rule="mix"><i class="bi bi-circle me-1"></i>Katta/kichik harf yoki belgi (ixtiyoriy, kuchliroq)</li>
            </ul>
        </div>
        <div class="form-floating mb-3">
            <input type="password" class="form-control<?= inv($errors, 'password2') ?>" id="password2" name="password2" placeholder="Parolni takrorlang" required autocomplete="new-password">
            <label for="password2">Parolni takrorlang</label>
            <?= err($errors, 'password2') ?>
        </div>
        <button class="btn btn-primary w-100 btn-lg" type="submit"><i class="bi bi-check2-circle me-1"></i>Ro'yxatdan o'tish</button>
    </form>
    <p class="text-center small mt-3 mb-0">Hisobingiz bormi? <a href="<?= e(url('login.php')) ?>">Kirish</a></p>
</div></div>
</div></div>
<?php clear_old(); include __DIR__ . '/partials/footer.php'; ?>
