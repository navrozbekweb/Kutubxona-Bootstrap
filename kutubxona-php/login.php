<?php
require __DIR__ . '/includes/bootstrap.php';
if (current_user()) redirect('index.php');

$errors = [];
$locked = (int)($_SESSION['login_lock'] ?? 0) > time();

if (is_post()) {
    csrf_require();
    $login    = strtolower(clean_line(post('login')));
    $password = post('password');
    $remember = post('remember') === '1';

    $errors = validate(['login' => $login, 'password' => $password], [
        'login' => 'required|max:120', 'password' => 'required|max:72',
    ], ['login' => 'Login yoki email', 'password' => 'Parol']);

    if ($locked) {
        $errors['login'] = 'Juda ko\'p noto\'g\'ri urinish. ' . max(1, (int)ceil(($_SESSION['login_lock'] - time()) / 60)) . ' daqiqadan keyin qayta urinib ko\'ring.';
    } elseif (!$errors) {
        // SELECT: login yoki email bo'yicha (prepared statement — SQL injection mumkin emas)
        $user = db_one('SELECT id, password_hash FROM users WHERE username = ? OR email = ?', [$login, $login]);
        // Foydalanuvchi topilmasa ham xesh solishtiriladi (vaqt bo'yicha farqni yashirish uchun)
        $hash = $user['password_hash'] ?? '$2y$10$usesomesillystringforsaltthatisnotreal.......................';
        if ($user && password_verify($password, $hash)) {
            if (password_needs_rehash($hash, PASSWORD_DEFAULT)) {
                db_exec('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($password, PASSWORD_DEFAULT), $user['id']]);
            }
            $next = safe_local_path($_SESSION['intended'] ?? null);
            login_user($user, $remember);
            clear_old();
            flash('success', 'Tizimga muvaffaqiyatli kirdingiz.');
            redirect($next ?: 'index.php');
        }
        $_SESSION['login_fail'] = (int)($_SESSION['login_fail'] ?? 0) + 1;
        if ($_SESSION['login_fail'] >= 5) {
            $_SESSION['login_lock'] = time() + 300;
            $_SESSION['login_fail'] = 0;
        }
        $errors['password'] = 'Login yoki parol noto\'g\'ri.';
    }
    set_old(['login' => $login, 'remember' => $remember ? '1' : '']);
}

$title = 'Kirish';
$extraScripts = ['auth.js'];
include __DIR__ . '/partials/header.php';
?>
<div class="row justify-content-center"><div class="col-12 col-md-8 col-lg-5 col-xl-4">
<div class="card border-0 shadow-sm"><div class="card-body p-4">
    <h1 class="h3 text-center mb-1"><i class="bi bi-box-arrow-in-right text-primary me-2"></i>Kirish</h1>
    <p class="text-center text-body-secondary small">Hisobingizga kiring.</p>
    <form method="post" action="<?= e(url('login.php')) ?>" novalidate id="loginForm">
        <?= csrf_field() ?>
        <div class="form-floating mb-3">
            <input type="text" class="form-control<?= inv($errors, 'login') ?>" id="login" name="login" placeholder="Login" value="<?= old('login') ?>" required maxlength="120" autocomplete="username">
            <label for="login">Login yoki email</label>
            <?= err($errors, 'login') ?>
        </div>
        <div class="input-group has-validation mb-3">
            <div class="form-floating flex-grow-1">
                <input type="password" class="form-control<?= inv($errors, 'password') ?>" id="password" name="password" placeholder="Parol" required maxlength="72" autocomplete="current-password">
                <label for="password">Parol</label>
            </div>
            <button class="btn btn-outline-secondary toggle-password" type="button" data-target="#password" aria-label="Parolni ko'rsatish"><i class="bi bi-eye"></i></button>
            <?= err($errors, 'password') ?>
        </div>
        <div class="form-check mb-3">
            <input class="form-check-input" type="checkbox" id="remember" name="remember" value="1" <?= old('remember') ? 'checked' : '' ?>>
            <label class="form-check-label" for="remember">Meni eslab qol (30 kun, cookie)</label>
        </div>
        <button class="btn btn-primary w-100 btn-lg" type="submit">Kirish</button>
    </form>
    <p class="text-center small mt-3 mb-0">Hisobingiz yo'qmi? <a href="<?= e(url('register.php')) ?>">Ro'yxatdan o'ting</a></p>
</div></div>
</div></div>
<?php clear_old(); include __DIR__ . '/partials/footer.php'; ?>
