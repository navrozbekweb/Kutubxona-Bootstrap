<?php
require __DIR__ . '/includes/bootstrap.php';
$publishers = get_publishers();
$title = 'Nashriyotlar';
include __DIR__ . '/partials/header.php';
?>
<nav aria-label="breadcrumb"><ol class="breadcrumb">
    <li class="breadcrumb-item"><a href="<?= e(url('index.php')) ?>">Bosh sahifa</a></li>
    <li class="breadcrumb-item active">Nashriyotlar</li>
</ol></nav>
<h1 class="display-6 fw-bold mb-4">Nashriyotlar</h1>
<div class="list-group shadow-sm">
    <?php foreach ($publishers as $p): ?>
        <a href="<?= e(url('publisher.php?id=' . (int)$p['id'])) ?>" class="list-group-item list-group-item-action d-flex justify-content-between align-items-start gap-3">
            <div>
                <h2 class="h5 mb-1"><i class="bi bi-building text-primary me-2"></i><?= eu($p['name']) ?></h2>
                <p class="mb-1 text-body-secondary"><?= eu($p['about']) ?></p>
                <small><i class="bi bi-geo-alt me-1"></i><?= eu($p['city']) ?></small>
            </div>
            <span class="badge text-bg-primary rounded-pill"><?= (int)$p['books_count'] ?> ta kitob</span>
        </a>
    <?php endforeach; ?>
</div>
<?php include __DIR__ . '/partials/footer.php'; ?>
