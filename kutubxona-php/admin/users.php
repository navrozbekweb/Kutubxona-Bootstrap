<?php
require __DIR__ . '/../includes/bootstrap.php';
$me = require_admin();
$role = get('role');
$q    = clean_line(get('q'));
$where = []; $args = [];
if (in_array($role, ['user', 'admin'], true)) { $where[] = 'u.role = ?'; $args[] = $role; }
if ($q !== '') { $where[] = '(u.username LIKE ? ESCAPE \'!\' OR u.email LIKE ? ESCAPE \'!\' OR u.full_name LIKE ? ESCAPE \'!\')'; $like = '%' . like_escape($q) . '%'; array_push($args, $like, $like, $like); }
$users = db_all('SELECT u.id, u.username, u.email, u.full_name, u.role, u.created_at,
                 (SELECT COUNT(*) FROM reviews r WHERE r.user_id = u.id) AS reviews_count
                 FROM users u' . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY u.id', $args);

$title = 'Foydalanuvchilar';
$extraScripts = ['admin.js'];
include __DIR__ . '/../partials/header.php';
include __DIR__ . '/../partials/admin_nav.php';
?>
<form class="row g-2 mb-3" method="get">
    <div class="col-12 col-md-5"><input class="form-control" name="q" value="<?= e($q) ?>" placeholder="Login, email yoki ism..."></div>
    <div class="col-6 col-md-3"><select name="role" class="form-select"><option value="">Barcha rollar</option>
        <option value="user" <?= $role === 'user' ? 'selected' : '' ?>>O'quvchi</option><option value="admin" <?= $role === 'admin' ? 'selected' : '' ?>>Administrator</option></select></div>
    <div class="col-6 col-md-2"><button class="btn btn-outline-secondary w-100">Qidirish</button></div>
</form>
<div class="table-responsive shadow-sm rounded">
<table class="table table-hover table-striped align-middle mb-0">
    <thead class="table-dark"><tr><th>ID</th><th>Ism</th><th>Login</th><th>Email</th><th>Rol</th><th>Sharhlar</th><th>Sana</th><th class="text-end">Amal</th></tr></thead>
    <tbody>
    <?php foreach ($users as $u): $self = (int)$u['id'] === (int)$me['id']; ?>
        <tr id="row-user-<?= (int)$u['id'] ?>">
            <td><?= (int)$u['id'] ?></td><td><?= e($u['full_name']) ?></td><td>@<?= e($u['username']) ?></td><td class="text-break"><?= e($u['email']) ?></td>
            <td>
                <!-- AJAX: rolni sahifa yangilanmasdan o'zgartirish -->
                <select class="form-select form-select-sm role-select w-auto" data-id="<?= (int)$u['id'] ?>" <?= $self ? 'disabled' : '' ?> aria-label="Rol">
                    <option value="user" <?= $u['role'] === 'user' ? 'selected' : '' ?>>O'quvchi</option>
                    <option value="admin" <?= $u['role'] === 'admin' ? 'selected' : '' ?>>Administrator</option>
                </select>
            </td>
            <td><?= (int)$u['reviews_count'] ?></td><td><?= e(fmt_date($u['created_at'])) ?></td>
            <td class="text-end"><?php if (!$self): ?>
                <button type="button" class="btn btn-sm btn-outline-danger admin-action" data-action="delete_user" data-id="<?= (int)$u['id'] ?>" data-row="#row-user-<?= (int)$u['id'] ?>"
                        data-confirm="@<?= e($u['username']) ?> foydalanuvchisini o'chirasizmi? Uning sharhlari va sevimlilari ham o'chadi."><i class="bi bi-trash"></i></button>
            <?php else: ?><span class="badge text-bg-light border">Siz</span><?php endif; ?></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table></div>
<?php if (!$users): ?><div class="alert alert-info mt-3">Hech narsa topilmadi.</div><?php endif; ?>
<?php include __DIR__ . '/../partials/footer.php'; ?>
