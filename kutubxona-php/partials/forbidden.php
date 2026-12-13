<?php $title = $title ?? 'Ruxsat yo\'q'; $extraScripts = []; include __DIR__ . '/header.php'; ?>
<div class="text-center py-5">
    <h1 class="display-1 fw-bold">403</h1>
    <h2 class="h4">Ruxsat yo'q</h2>
    <p class="text-body-secondary">Bu sahifa faqat administratorlar uchun.</p>
    <a href="<?= e(url('index.php')) ?>" class="btn btn-primary"><i class="bi bi-house-door me-2"></i>Bosh sahifaga</a>
</div>
<?php include __DIR__ . '/footer.php'; ?>
