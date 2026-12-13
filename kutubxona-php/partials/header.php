<?php
/** Umumiy sarlavha: <head> + navbar. Sahifa oldin $title va ixtiyoriy $pageClass ni belgilaydi. */
$title      = $title ?? 'Kutubxona';
$me         = current_user();
$current    = basename($_SERVER['SCRIPT_NAME']);
$navGenres  = get_genres();
$navItems   = [
    'index.php'      => ['Bosh sahifa', 'bi-house-door'],
    'books.php'      => ['Kitoblar', 'bi-journal-bookmark'],
    'publishers.php' => ['Nashriyotlar', 'bi-building'],
    'top.php'        => ['Reyting', 'bi-trophy'],
];
$inAdmin = str_contains($_SERVER['SCRIPT_NAME'], '/admin/');
?><!doctype html>
<html lang="uz" data-bs-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?> — Kutubxona</title>
    <meta name="description" content="O'zbek va jahon klassikasi onlayn kutubxonasi.">
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <link rel="stylesheet" href="<?= e(asset('vendor/bootstrap.min.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('vendor/bootstrap-icons.min.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/style.css')) ?>">
    <script src="<?= e(asset('js/theme.js')) ?>"></script>
</head>
<body data-base="<?= e(url('')) ?>" data-logged-in="<?= $me ? '1' : '0' ?>">

<nav class="navbar navbar-expand-xl bg-body sticky-top border-bottom shadow-sm">
    <div class="container">
        <a class="navbar-brand d-flex align-items-center gap-2" href="<?= e(url('index.php')) ?>">
            <span class="d-inline-grid bg-primary text-white rounded p-1 px-2"><i class="bi bi-book-half"></i></span>Kutubxona
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav"
                aria-controls="mainNav" aria-expanded="false" aria-label="Menyuni ochish"><span class="navbar-toggler-icon"></span></button>

        <div class="collapse navbar-collapse" id="mainNav">
            <ul class="navbar-nav me-auto mb-2 mb-xl-0">
                <?php foreach ($navItems as $file => [$label, $icon]): ?>
                    <li class="nav-item">
                        <a class="nav-link <?= $current === $file && !$inAdmin ? 'active fw-semibold' : '' ?>" href="<?= e(url($file)) ?>"><i class="bi <?= $icon ?> me-1"></i><?= e($label) ?></a>
                    </li>
                <?php endforeach; ?>
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false"><i class="bi bi-tags me-1"></i>Janrlar</a>
                    <ul class="dropdown-menu shadow">
                        <li><h6 class="dropdown-header">Janr bo'yicha qidiruv</h6></li>
                        <?php foreach ($navGenres as $g): ?>
                            <li><a class="dropdown-item" href="<?= e(url('books.php?genre=' . rawurlencode($g))) ?>"><?= eu($g) ?></a></li>
                        <?php endforeach; ?>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item" href="<?= e(url('books.php')) ?>">Barcha kitoblar</a></li>
                    </ul>
                </li>
            </ul>

            <!-- AJAX #1: jonli qidiruv (har harf yozilganda server bilan fonda aloqa) -->
            <form class="position-relative me-xl-3 mb-2 mb-xl-0" role="search" action="<?= e(url('books.php')) ?>" method="get" autocomplete="off">
                <div class="input-group input-group-sm flex-nowrap">
                    <span class="input-group-text"><i class="bi bi-search"></i></span>
                    <input type="search" name="q" id="navSearch" class="form-control" placeholder="Kitob yoki muallif..." aria-label="Qidiruv"
                           data-url="<?= e(url('api/search.php')) ?>" maxlength="60">
                </div>
                <div id="navSearchResults" class="list-group shadow position-absolute w-100 mt-1 d-none live-results" role="listbox"></div>
            </form>

            <button class="btn btn-outline-secondary btn-sm me-2" type="button" id="themeToggle" title="Yorug' / qorong'i rejim" aria-label="Mavzuni almashtirish">
                <i class="bi bi-moon-stars"></i>
            </button>

            <?php if ($me): ?>
                <div class="btn-group">
                    <a href="<?= e(url('profile.php')) ?>" class="btn btn-outline-primary btn-sm"><i class="bi bi-person-circle me-1"></i><?= e($me['username']) ?></a>
                    <button type="button" class="btn btn-outline-primary btn-sm dropdown-toggle dropdown-toggle-split" data-bs-toggle="dropdown" aria-expanded="false">
                        <span class="visually-hidden">Menyuni ochish</span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow">
                        <li><span class="dropdown-item-text small text-body-secondary text-break"><?= e($me['email']) ?></span></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item" href="<?= e(url('profile.php')) ?>"><i class="bi bi-person me-2"></i>Profil</a></li>
                        <li><a class="dropdown-item" href="<?= e(url('favorites.php')) ?>"><i class="bi bi-heart me-2"></i>Sevimlilar</a></li>
                        <?php if ($me['role'] === 'admin'): ?>
                            <li><a class="dropdown-item" href="<?= e(url('admin/index.php')) ?>"><i class="bi bi-speedometer2 me-2"></i>Admin panel</a></li>
                        <?php endif; ?>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <form action="<?= e(url('logout.php')) ?>" method="post" class="m-0">
                                <?= csrf_field() ?>
                                <button type="submit" class="dropdown-item text-danger"><i class="bi bi-box-arrow-right me-2"></i>Chiqish</button>
                            </form>
                        </li>
                    </ul>
                </div>
            <?php else: ?>
                <a href="<?= e(url('login.php')) ?>" class="btn btn-primary btn-sm me-1"><i class="bi bi-box-arrow-in-right me-1"></i>Kirish</a>
                <a href="<?= e(url('register.php')) ?>" class="btn btn-outline-primary btn-sm">Ro'yxatdan o'tish</a>
            <?php endif; ?>
        </div>
    </div>
</nav>

<main class="container py-4">
<?php foreach (take_flashes() as $f): ?>
    <div class="alert alert-<?= e($f['type']) ?> alert-dismissible fade show" role="alert">
        <?= e($f['message']) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Yopish"></button>
    </div>
<?php endforeach; ?>
