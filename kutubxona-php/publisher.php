<?php
require __DIR__ . '/includes/bootstrap.php';
$p = ($id = get_int('id')) > 0 ? get_publisher($id) : null;
if (!$p) {
    http_response_code(404);
    $title = 'Nashriyot topilmadi';
    include __DIR__ . '/partials/header.php';
    echo '<div class="text-center py-5"><h1 class="display-1 fw-bold">404</h1><p>Bunday nashriyot mavjud emas.</p><a class="btn btn-primary" href="' . e(url('publishers.php')) . '">Nashriyotlar</a></div>';
    include __DIR__ . '/partials/footer.php';
    exit;
}
[$books] = find_books(['publisher' => $id, 'sort' => 'rating'], 1, 50);
$favIds  = user_favorite_ids(current_user()['id'] ?? null);
$title   = uz($p['name']);
include __DIR__ . '/partials/header.php';
?>
<nav aria-label="breadcrumb"><ol class="breadcrumb">
    <li class="breadcrumb-item"><a href="<?= e(url('index.php')) ?>">Bosh sahifa</a></li>
    <li class="breadcrumb-item"><a href="<?= e(url('publishers.php')) ?>">Nashriyotlar</a></li>
    <li class="breadcrumb-item active"><?= eu($p['name']) ?></li>
</ol></nav>
<div class="card border-0 shadow-sm mb-4"><div class="card-body">
    <h1 class="h2"><i class="bi bi-building text-primary me-2"></i><?= eu($p['name']) ?></h1>
    <p class="text-body-secondary mb-1"><?= eu($p['about']) ?></p>
    <small><i class="bi bi-geo-alt me-1"></i><?= eu($p['city']) ?> · <?= (int)$p['books_count'] ?> ta kitob</small>
</div></div>
<div class="row row-cols-2 row-cols-md-3 row-cols-lg-4 g-3">
    <?php foreach ($books as $b): ?><div class="col"><?= book_card($b, $favIds) ?></div><?php endforeach; ?>
</div>
<?php if (!$books): ?><div class="alert alert-info">Bu nashriyotda hozircha kitob yo'q.</div><?php endif; ?>
<?php include __DIR__ . '/partials/footer.php'; ?>
