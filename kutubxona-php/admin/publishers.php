<?php
require __DIR__ . '/../includes/bootstrap.php';
require_admin();
$errors = [];
$editId = get_int('edit');
$edit   = $editId ? get_publisher($editId) : null;
$form   = ['name' => $edit['name'] ?? '', 'city' => $edit['city'] ?? '', 'about' => $edit['about'] ?? ''];

if (is_post()) {
    csrf_require();
    $pid  = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT) ?: 0;
    $form = ['name' => clean_line(post('name')), 'city' => clean_line(post('city')), 'about' => clean_text(post('about'))];
    $errors = validate($form, ['name' => 'required|min:2|max:80', 'city' => 'required|min:2|max:60', 'about' => 'required|min:10|max:500'],
        ['name' => 'Nomi', 'city' => 'Shahar', 'about' => 'Tavsif']);
    if (!isset($errors['name']) && db_value('SELECT COUNT(*) FROM publishers WHERE name = ? AND id <> ?', [$form['name'], $pid])) {
        $errors['name'] = 'Bunday nomli nashriyot mavjud.';
    }
    if (!$errors) {
        if ($pid && get_publisher($pid)) {                 // UPDATE
            db_exec('UPDATE publishers SET name = ?, city = ?, about = ? WHERE id = ?', [$form['name'], $form['city'], $form['about'], $pid]);
            rebuild_search_keys($pid);
            flash('success', 'Nashriyot yangilandi.');
        } else {                                           // INSERT
            db_exec('INSERT INTO publishers (name, city, about) VALUES (?, ?, ?)', [$form['name'], $form['city'], $form['about']]);
            flash('success', 'Nashriyot qo\'shildi.');
        }
        redirect('admin/publishers.php');
    }
    $edit = $pid ? get_publisher($pid) : null;
}

$publishers = get_publishers();
$title = 'Nashriyotlarni boshqarish';
$extraScripts = ['admin.js'];
include __DIR__ . '/../partials/header.php';
include __DIR__ . '/../partials/admin_nav.php';
?>
<div class="row g-4">
    <div class="col-12 col-lg-7">
        <div class="table-responsive shadow-sm rounded">
        <table class="table table-hover table-striped align-middle mb-0">
            <thead class="table-dark"><tr><th>ID</th><th>Nomi</th><th>Shahar</th><th>Kitoblar</th><th class="text-end">Amallar</th></tr></thead>
            <tbody>
            <?php foreach ($publishers as $p): ?>
                <tr id="row-pub-<?= (int)$p['id'] ?>">
                    <td><?= (int)$p['id'] ?></td><td><?= eu($p['name']) ?></td><td><?= eu($p['city']) ?></td><td><?= (int)$p['books_count'] ?></td>
                    <td class="text-end text-nowrap">
                        <a class="btn btn-sm btn-outline-primary" href="<?= e(url('admin/publishers.php?edit=' . (int)$p['id'])) ?>" title="Tahrirlash"><i class="bi bi-pencil"></i></a>
                        <button type="button" class="btn btn-sm btn-outline-danger admin-action" data-action="delete_publisher" data-id="<?= (int)$p['id'] ?>"
                                data-row="#row-pub-<?= (int)$p['id'] ?>" data-confirm="“<?= eu($p['name']) ?>” nashriyotini o'chirasizmi?" title="O'chirish"><i class="bi bi-trash"></i></button>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
    </div>
    <div class="col-12 col-lg-5">
        <form method="post" class="card border-0 shadow-sm card-body" novalidate>
            <?= csrf_field() ?>
            <h2 class="h5"><?= $edit ? 'Tahrirlash: ' . eu($edit['name']) : 'Yangi nashriyot' ?></h2>
            <?php if ($edit): ?><input type="hidden" name="id" value="<?= (int)$edit['id'] ?>"><?php endif; ?>
            <div class="mb-3"><label class="form-label" for="name">Nomi *</label>
                <input class="form-control<?= inv($errors, 'name') ?>" id="name" name="name" value="<?= e($form['name']) ?>" required maxlength="80"><?= err($errors, 'name') ?></div>
            <div class="mb-3"><label class="form-label" for="city">Shahar *</label>
                <input class="form-control<?= inv($errors, 'city') ?>" id="city" name="city" value="<?= e($form['city']) ?>" required maxlength="60"><?= err($errors, 'city') ?></div>
            <div class="mb-3"><label class="form-label" for="about">Tavsif *</label>
                <textarea class="form-control<?= inv($errors, 'about') ?>" id="about" name="about" rows="3" required maxlength="500"><?= e($form['about']) ?></textarea><?= err($errors, 'about') ?></div>
            <div class="d-flex gap-2"><button class="btn btn-primary"><i class="bi bi-save me-1"></i>Saqlash</button>
                <?php if ($edit): ?><a class="btn btn-outline-secondary" href="<?= e(url('admin/publishers.php')) ?>">Bekor qilish</a><?php endif; ?></div>
        </form>
    </div>
</div>
<?php include __DIR__ . '/../partials/footer.php'; ?>
