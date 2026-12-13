<?php
require __DIR__ . '/includes/bootstrap.php';
$me = require_login();
[$books, $total] = find_books(['fav_user' => $me['id'], 'sort' => 'title'], 1, 100);
$favIds = array_map(fn($b) => (int)$b['id'], $books);
$title = 'Sevimlilar';
include __DIR__ . '/partials/header.php';
?>
<h1 class="display-6 fw-bold mb-4"><i class="bi bi-heart-fill text-danger me-2"></i>Sevimli kitoblarim</h1>
<div class="row row-cols-2 row-cols-md-3 row-cols-lg-4 g-3" id="favGrid" data-remove-on-unfav="1">
    <?php foreach ($books as $b): ?><div class="col fav-col"><?= book_card($b, $favIds) ?></div><?php endforeach; ?>
</div>
<div class="alert alert-info <?= $books ? 'd-none' : '' ?>" id="favEmpty">
    Sevimli kitoblar yo'q. <a href="<?= e(url('books.php')) ?>">Katalogga o'ting</a> va yurakcha tugmasini bosing.
</div>
<?php include __DIR__ . '/partials/footer.php'; ?>
