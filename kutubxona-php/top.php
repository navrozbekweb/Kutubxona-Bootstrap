<?php
require __DIR__ . '/includes/bootstrap.php';

[$top10]    = find_books(['sort' => 'rating'], 1, 10);
// Eng ko'p baholangan kitoblar: GROUP BY emas, hisoblangan ustun bo'yicha tartiblash
$mostReviewed = db_all('SELECT t.id, t.title, t.author, t.reviews_count, t.avg_rating
                        FROM (' . BOOK_SELECT . ') t WHERE t.reviews_count > 0
                        ORDER BY t.reviews_count DESC, t.avg_rating DESC LIMIT 5');
// Har bir janrning eng yaxshi kitobi (har janr uchun alohida shartli SELECT)
$byGenre = [];
foreach (get_genres() as $g) {
    [$one] = find_books(['genre' => $g, 'sort' => 'rating'], 1, 1);
    if ($one) $byGenre[$g] = $one[0];
}
$title = 'Reyting';
include __DIR__ . '/partials/header.php';
?>
<nav aria-label="breadcrumb"><ol class="breadcrumb">
    <li class="breadcrumb-item"><a href="<?= e(url('index.php')) ?>">Bosh sahifa</a></li>
    <li class="breadcrumb-item active">Reyting</li>
</ol></nav>
<h1 class="display-6 fw-bold mb-4"><i class="bi bi-trophy text-primary me-2"></i>Eng yaxshi 10 kitob</h1>

<div class="table-responsive shadow-sm rounded mb-5">
    <table class="table table-hover table-striped align-middle mb-0" id="topTable">
        <thead class="table-dark"><tr><th>#</th><th>Muqova</th><th>Nomi</th><th>Muallif</th><th>Janr</th><th>Yil</th><th>Reyting</th></tr></thead>
        <tbody>
        <?php foreach ($top10 as $i => $b): ?>
            <tr>
                <th scope="row"><?= $i + 1 ?></th>
                <td style="width:56px"><?= book_cover($b['cover'], $b['title']) ?></td>
                <td><a class="fw-semibold" href="<?= e(url('book.php?id=' . (int)$b['id'])) ?>"><?= eu($b['title']) ?></a></td>
                <td><?= eu($b['author']) ?></td>
                <td><span class="badge text-bg-secondary"><?= eu($b['genre']) ?></span></td>
                <td><?= (int)$b['year'] ?></td>
                <td><?= stars_html((float)$b['avg_rating']) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<div class="row g-4">
    <div class="col-12 col-lg-6">
        <h2 class="h4">Janrlar bo'yicha eng sara</h2>
        <ul class="list-group list-group-flush shadow-sm rounded">
            <?php foreach ($byGenre as $g => $b): ?>
                <li class="list-group-item d-flex justify-content-between align-items-center">
                    <span><span class="badge text-bg-light border me-2"><?= eu($g) ?></span>
                    <a href="<?= e(url('book.php?id=' . (int)$b['id'])) ?>"><?= eu($b['title']) ?></a></span>
                    <?= stars_html((float)$b['avg_rating']) ?>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>
    <div class="col-12 col-lg-6">
        <h2 class="h4">Eng ko'p baholanganlar</h2>
        <?php if ($mostReviewed): ?>
        <ol class="list-group list-group-numbered shadow-sm">
            <?php foreach ($mostReviewed as $b): ?>
                <li class="list-group-item d-flex justify-content-between align-items-start">
                    <div class="ms-2 me-auto"><a class="fw-semibold" href="<?= e(url('book.php?id=' . (int)$b['id'])) ?>"><?= eu($b['title']) ?></a><br><small class="text-body-secondary"><?= eu($b['author']) ?></small></div>
                    <span class="badge text-bg-primary rounded-pill"><?= (int)$b['reviews_count'] ?> ta baho</span>
                </li>
            <?php endforeach; ?>
        </ol>
        <?php else: ?><div class="alert alert-info">Hozircha foydalanuvchi baholari yo'q.</div><?php endif; ?>
    </div>
</div>
<?php include __DIR__ . '/partials/footer.php'; ?>
