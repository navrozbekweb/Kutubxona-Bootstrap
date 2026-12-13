<?php $cur = basename($_SERVER['SCRIPT_NAME']); ?>
<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
    <h1 class="h3 mb-0"><i class="bi bi-speedometer2 text-primary me-2"></i>Admin panel</h1>
    <ul class="nav nav-pills flex-wrap">
        <?php foreach ([
            'index.php' => ['Bosh', 'bi-house'], 'books.php' => ['Kitoblar', 'bi-journal-bookmark'],
            'publishers.php' => ['Nashriyotlar', 'bi-building'], 'users.php' => ['Foydalanuvchilar', 'bi-people'],
            'reviews.php' => ['Sharhlar', 'bi-chat-quote']] as $file => [$label, $icon]): ?>
            <li class="nav-item"><a class="nav-link py-1 <?= ($cur === $file || ($file === 'books.php' && $cur === 'book_edit.php')) ? 'active' : '' ?>" href="<?= e(url('admin/' . $file)) ?>"><i class="bi <?= $icon ?> me-1"></i><?= e($label) ?></a></li>
        <?php endforeach; ?>
    </ul>
</div>
