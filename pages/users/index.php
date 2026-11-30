<?php
require_once __DIR__ . '/../../includes/auth.php';
require_admin();

$filters = clean_input($_GET, ['q', 'role']);
$users = [];

try {
    $where = [];
    $params = [];
    if ($filters['q'] !== '') {
        $where[] = '(u.full_name LIKE ? OR u.username LIKE ? OR u.email LIKE ?)';
        array_push($params, ...array_fill(0, 3, '%' . $filters['q'] . '%'));
    }
    if (isset(ROLES[$filters['role']])) {
        $where[] = 'u.role = ?';
        $params[] = $filters['role'];
    }

    $sql = "SELECT u.id, u.full_name, u.username, u.email, u.role, u.is_active, u.profile_photo, u.created_at,
                   SUM(t.status IN ('pending','diagnosing','in_repair')) AS open_tickets
            FROM users u LEFT JOIN tickets t ON t.technician_id = u.id"
        . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
        . ' GROUP BY u.id ORDER BY u.is_active, u.role, u.full_name';

    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    $users = $stmt->fetchAll();
} catch (PDOException $e) {
    log_error('Loading users failed', $e);
    $loadError = 'Users could not be loaded right now.';
}

$pageTitle = 'Users';
$activeNav = 'users';
require __DIR__ . '/../../includes/header.php';
?>
<div class="page-head">
    <div>
        <p class="eyebrow">Admin</p>
        <h1>Users</h1>
    </div>
</div>

<form class="toolbar card" method="get">
    <input type="search" name="q" value="<?= e($filters['q']) ?>" placeholder="Search name, username, email">
    <select name="role">
        <option value="">All roles</option>
        <?php foreach (ROLES as $key => $label): ?>
            <option value="<?= e($key) ?>" <?= $filters['role'] === $key ? 'selected' : '' ?>><?= e($label) ?></option>
        <?php endforeach; ?>
    </select>
    <button class="btn" type="submit">Filter</button>
    <?php if (implode('', $filters) !== ''): ?><a class="btn btn-ghost" href="index.php">Clear</a><?php endif; ?>
</form>

<?php if (!empty($loadError)): ?>
    <div class="alert alert-error"><?= e($loadError) ?></div>
<?php elseif (!$users): ?>
    <div class="card empty">No users found.</div>
<?php else: ?>
    <div class="table-wrap card">
        <table>
            <thead><tr><th>User</th><th>Username</th><th>Email</th><th>Role</th><th>Status</th><th class="num">Open jobs</th><th>Joined</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($users as $u): ?>
                <tr>
                    <td><span class="user-cell"><?= avatar($u, 'avatar avatar-sm') ?><?= e($u['full_name']) ?></span></td>
                    <td class="mono"><?= e($u['username']) ?></td>
                    <td><?= e($u['email']) ?></td>
                    <td><span class="role role-<?= e($u['role']) ?>"><?= e(ROLES[$u['role']]) ?></span></td>
                    <td><span class="account account-<?= $u['is_active'] ? 'active' : 'pending' ?>"><?= $u['is_active'] ? 'Active' : 'Pending / Disabled' ?></span></td>
                    <td class="num"><?= (int) $u['open_tickets'] ?></td>
                    <td><?= format_date($u['created_at']) ?></td>
                    <td class="row-actions">
                        <a class="btn btn-sm btn-ghost" href="edit.php?id=<?= (int) $u['id'] ?>">Edit</a>
                        <?php if ((int) $u['id'] !== current_user()['id']): ?>
                            <form method="post" action="toggle.php" class="inline">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
                                <button type="submit" class="btn btn-sm <?= $u['is_active'] ? 'btn-ghost' : 'btn-primary' ?>"><?= $u['is_active'] ? 'Disable' : 'Approve' ?></button>
                            </form>
                            <?= delete_button('delete.php', (int) $u['id'], 'Delete user ' . $u['username'] . '? Their tickets will become unassigned.') ?>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
