<?php
require __DIR__ . '/../includes/bootstrap.php';
require_admin();

// SELECT turli shartlar bilan: janr bo'yicha filtr va saralash (admin ro'yxati)
$genre = mb_substr(clean_line(get('genre')), 0, 40);
$sort  = isset(BOOK_SORTS[get('sort')]) ? get('sort') : 'new';
[$books, $total] = find_books(['genre' => $genre, 'sort' => $sort], 1, 200);
$genres = get_genres();

$title = 'Kitoblarni boshqarish';
$extraScripts = ['admin.js'];
include __DIR__ . '/../partials/header.php';
include __DIR__ . '/../partials/admin_nav.php';
?>
<div class="d-flex flex-wrap gap-2 justify-content-between align-items-end mb-3">
    <form class="d-flex flex-wrap gap-2" method="get">
        <select name="genre" class="form-select w-auto" data-autosubmit aria-label="Janr">
            <option value="">Barcha janrlar</option>
            <?php foreach ($genres as $g): ?><option value="<?= e($g) ?>" <?= $g === $genre ? 'selected' : '' ?>><?= eu($g) ?></option><?php endforeach; ?>
        </select>
        <select name="sort" class="form-select w-auto" aria-label="Saralash">
            <?php foreach (BOOK_SORTS as $k => $s): ?><option value="<?= e($k) ?>" <?= $k === $sort ? 'selected' : '' ?>><?= e($s['label']) ?></option><?php endforeach; ?>
        </select>
        <button class="btn btn-outline-secondary">Saralash</button>
    </form>
    <!-- JS #8: jadval ichida jonli filtr -->
    <div class="input-group w-auto"><span class="input-group-text"><i class="bi bi-funnel"></i></span>
        <input type="search" id="tableFilter" class="form-control" placeholder="Jadvaldan qidirish..." data-table="#booksTable"></div>
    <a class="btn btn-primary" href="<?= e(url('admin/book_edit.php')) ?>"><i class="bi bi-plus-lg me-1"></i>Yangi kitob</a>
</div>

<div class="table-responsive shadow-sm rounded">
<table class="table table-hover table-striped align-middle mb-0" id="booksTable">
    <thead class="table-dark"><tr>
        <th data-sort="num">ID</th><th>Muqova</th><th data-sort="text">Nomi</th><th data-sort="text">Muallif</th><th data-sort="text">Nashriyot</th>
        <th data-sort="text">Janr</th><th data-sort="num">Yil</th><th data-sort="num">Reyting</th><th class="text-end">Amallar</th></tr></thead>
    <tbody>
    <?php foreach ($books as $b): ?>
        <tr id="row-book-<?= (int)$b['id'] ?>">
            <td><?= (int)$b['id'] ?></td>
            <td style="width:48px"><?= book_cover($b['cover'], $b['title']) ?></td>
            <td><a class="fw-semibold" href="<?= e(url('book.php?id=' . (int)$b['id'])) ?>"><?= eu($b['title']) ?></a></td>
            <td><?= eu($b['author']) ?></td>
            <td><?= eu($b['publisher_name']) ?></td>
            <td><span class="badge text-bg-secondary"><?= eu($b['genre']) ?></span></td>
            <td><?= (int)$b['year'] ?></td>
            <td data-value="<?= e(number_format((float)$b['avg_rating'], 2, '.', '')) ?>"><?= number_format((float)$b['avg_rating'], 1) ?> <small class="text-body-secondary">(<?= (int)$b['reviews_count'] ?>)</small></td>
            <td class="text-end text-nowrap">
                <a class="btn btn-sm btn-outline-primary" href="<?= e(url('admin/book_edit.php?id=' . (int)$b['id'])) ?>" title="Tahrirlash"><i class="bi bi-pencil"></i></a>
                <button type="button" class="btn btn-sm btn-outline-danger admin-action" data-action="delete_book" data-id="<?= (int)$b['id'] ?>"
                        data-row="#row-book-<?= (int)$b['id'] ?>" data-confirm="“<?= eu($b['title']) ?>” kitobini o'chirishni tasdiqlaysizmi? Uning sharhlari ham o'chadi." title="O'chirish"><i class="bi bi-trash"></i></button>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
<p class="text-body-secondary small mt-2">Jami: <span id="rowCount"><?= $total ?></span> ta kitob</p>
<?php include __DIR__ . '/../partials/footer.php'; ?>
