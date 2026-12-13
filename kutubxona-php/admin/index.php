<?php
require __DIR__ . '/../includes/bootstrap.php';
$me = require_admin();

$stats   = site_stats();
$byGenre = db_all('SELECT genre, COUNT(*) AS n FROM books GROUP BY genre ORDER BY n DESC, genre');
$maxN    = max(1, ...array_column($byGenre, 'n'));
$latestReviews = db_all('SELECT r.id, r.rating, r.comment, r.created_at, u.username, b.id AS book_id, b.title
                         FROM reviews r JOIN users u ON u.id = r.user_id JOIN books b ON b.id = r.book_id
                         ORDER BY r.created_at DESC, r.id DESC LIMIT 5');
$latestUsers = db_all('SELECT id, username, full_name, role, created_at FROM users ORDER BY id DESC LIMIT 5');
$mostFav = db_all('SELECT b.id, b.title, COUNT(f.book_id) AS favs FROM books b
                   JOIN favorites f ON f.book_id = b.id GROUP BY b.id, b.title ORDER BY favs DESC, b.title LIMIT 5');

$title = 'Admin panel';
$extraScripts = ['admin.js'];
include __DIR__ . '/../partials/header.php';
include __DIR__ . '/../partials/admin_nav.php';
?>
<div class="d-flex justify-content-between align-items-center mb-2">
    <p class="text-body-secondary mb-0">Salom, <strong><?= e($me['full_name']) ?></strong>!</p>
    <small class="text-body-secondary"><i class="bi bi-arrow-repeat me-1"></i>Statistika har 15 soniyada fonda yangilanadi: <span id="statsTime">—</span></small>
</div>
<div class="row row-cols-2 row-cols-md-5 g-3 mb-4" id="statsRow" data-url="<?= e(url('api/stats.php')) ?>">
    <?php foreach ([['books', 'Kitoblar', 'bi-journal-bookmark'], ['publishers', 'Nashriyotlar', 'bi-building'], ['users', 'Foydalanuvchilar', 'bi-people'], ['reviews', 'Sharhlar', 'bi-chat-quote'], ['favorites', 'Sevimlilar', 'bi-heart']] as [$k, $label, $icon]): ?>
        <div class="col"><div class="card border-0 shadow-sm h-100 text-center"><div class="card-body py-3">
            <i class="bi <?= $icon ?> fs-3 text-primary"></i>
            <div class="display-6 fw-bold" data-stat="<?= $k ?>"><?= (int)$stats[$k] ?></div>
            <div class="small text-body-secondary"><?= e($label) ?></div>
        </div></div></div>
    <?php endforeach; ?>
</div>

<div class="row g-4">
    <div class="col-12 col-lg-6">
        <div class="card border-0 shadow-sm h-100"><div class="card-header bg-transparent fw-semibold">Janrlar bo'yicha kitoblar</div>
        <div class="card-body">
            <?php foreach ($byGenre as $g): ?>
                <div class="mb-2"><div class="d-flex justify-content-between small"><span><?= eu($g['genre']) ?></span><span><?= (int)$g['n'] ?></span></div>
                <div class="progress" style="height:8px"><div class="progress-bar" style="width:<?= round($g['n'] / $maxN * 100) ?>%"></div></div></div>
            <?php endforeach; ?>
        </div></div>
    </div>
    <div class="col-12 col-lg-6">
        <div class="card border-0 shadow-sm h-100"><div class="card-header bg-transparent fw-semibold">Eng ko'p sevimlilarga qo'shilgan</div>
        <ul class="list-group list-group-flush">
            <?php foreach ($mostFav as $m): ?>
                <li class="list-group-item d-flex justify-content-between"><a href="<?= e(url('book.php?id=' . (int)$m['id'])) ?>"><?= eu($m['title']) ?></a><span class="badge text-bg-danger rounded-pill"><i class="bi bi-heart-fill me-1"></i><?= (int)$m['favs'] ?></span></li>
            <?php endforeach; ?>
            <?php if (!$mostFav): ?><li class="list-group-item text-body-secondary">Hozircha yo'q.</li><?php endif; ?>
        </ul></div>
    </div>
    <div class="col-12 col-lg-6">
        <div class="card border-0 shadow-sm h-100"><div class="card-header bg-transparent fw-semibold">So'nggi sharhlar</div>
        <ul class="list-group list-group-flush">
            <?php foreach ($latestReviews as $r): ?>
                <li class="list-group-item"><div class="d-flex justify-content-between"><a href="<?= e(url('book.php?id=' . (int)$r['book_id'])) ?>"><?= eu($r['title']) ?></a><?= stars_html((float)$r['rating'], false) ?></div>
                <small class="text-body-secondary">@<?= e($r['username']) ?>: <?= e(mb_strimwidth($r['comment'], 0, 80, '…')) ?></small></li>
            <?php endforeach; ?>
            <?php if (!$latestReviews): ?><li class="list-group-item text-body-secondary">Hozircha yo'q.</li><?php endif; ?>
        </ul></div>
    </div>
    <div class="col-12 col-lg-6">
        <div class="card border-0 shadow-sm h-100"><div class="card-header bg-transparent fw-semibold">Yangi foydalanuvchilar</div>
        <ul class="list-group list-group-flush">
            <?php foreach ($latestUsers as $u): ?>
                <li class="list-group-item d-flex justify-content-between"><span><?= e($u['full_name']) ?> <small class="text-body-secondary">@<?= e($u['username']) ?></small></span>
                <span class="badge text-bg-<?= $u['role'] === 'admin' ? 'danger' : 'secondary' ?>"><?= e($u['role']) ?></span></li>
            <?php endforeach; ?>
        </ul></div>
    </div>
</div>
<?php include __DIR__ . '/../partials/footer.php'; ?>
