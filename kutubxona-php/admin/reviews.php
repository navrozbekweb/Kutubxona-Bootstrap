<?php
require __DIR__ . '/../includes/bootstrap.php';
require_admin();
$minStars = get_int('max_rating', 5);   // faqat shu bahodan past yoki teng sharhlar (masalan, shikoyatli sharhlar)
$minStars = max(1, min(5, $minStars));
$reviews = db_all('SELECT r.id, r.rating, r.comment, r.created_at, u.username, b.id AS book_id, b.title
                   FROM reviews r JOIN users u ON u.id = r.user_id JOIN books b ON b.id = r.book_id
                   WHERE r.rating <= ? ORDER BY r.created_at DESC, r.id DESC LIMIT 200', [$minStars]);
$title = 'Sharhlarni boshqarish';
$extraScripts = ['admin.js'];
include __DIR__ . '/../partials/header.php';
include __DIR__ . '/../partials/admin_nav.php';
?>
<form class="d-flex align-items-center gap-2 mb-3" method="get">
    <label for="max_rating" class="form-label mb-0">Baho:</label>
    <select class="form-select w-auto" id="max_rating" name="max_rating" data-autosubmit>
        <?php for ($i = 5; $i >= 1; $i--): ?><option value="<?= $i ?>" <?= $i === $minStars ? 'selected' : '' ?>><?= $i === 5 ? 'Barchasi' : $i . ' va undan past' ?></option><?php endfor; ?>
    </select>
</form>
<div class="table-responsive shadow-sm rounded">
<table class="table table-hover table-striped align-middle mb-0">
    <thead class="table-dark"><tr><th>ID</th><th>Kitob</th><th>Foydalanuvchi</th><th>Baho</th><th>Fikr</th><th>Sana</th><th class="text-end">Amal</th></tr></thead>
    <tbody>
    <?php foreach ($reviews as $r): ?>
        <tr id="row-review-<?= (int)$r['id'] ?>">
            <td><?= (int)$r['id'] ?></td>
            <td><a href="<?= e(url('book.php?id=' . (int)$r['book_id'])) ?>"><?= eu($r['title']) ?></a></td>
            <td>@<?= e($r['username']) ?></td><td><?= stars_html((float)$r['rating'], false) ?></td>
            <td style="max-width:320px"><?= nl2br(e($r['comment'])) ?></td><td><?= e(fmt_date($r['created_at'])) ?></td>
            <td class="text-end"><button type="button" class="btn btn-sm btn-outline-danger admin-action" data-action="delete_review" data-id="<?= (int)$r['id'] ?>"
                data-row="#row-review-<?= (int)$r['id'] ?>" data-confirm="Bu sharhni o'chirasizmi?"><i class="bi bi-trash"></i></button></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table></div>
<?php if (!$reviews): ?><div class="alert alert-info mt-3">Sharhlar topilmadi.</div><?php endif; ?>
<?php include __DIR__ . '/../partials/footer.php'; ?>
