<?php
require_once __DIR__ . '/../../includes/auth.php';
require_login();

$q = trim((string) ($_GET['q'] ?? ''));
$customers = [];

try {
    $sql = 'SELECT c.id, c.full_name, c.phone, c.email, c.address, COUNT(d.id) AS device_count
            FROM customers c
            LEFT JOIN devices d ON d.customer_id = c.id';
    $params = [];
    if ($q !== '') {
        $sql .= ' WHERE c.full_name LIKE ? OR c.phone LIKE ? OR c.email LIKE ?';
        $params = array_fill(0, 3, "%$q%");
    }
    $sql .= ' GROUP BY c.id ORDER BY c.full_name';

    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    $customers = $stmt->fetchAll();
} catch (PDOException $e) {
    log_error('Loading customers failed', $e);
    $loadError = 'Customers could not be loaded right now.';
}

$pageTitle = 'Customers';
$activeNav = 'customers';
require __DIR__ . '/../../includes/header.php';
?>
<div class="page-head">
    <div>
        <p class="eyebrow">Clients</p>
        <h1>Customers</h1>
    </div>
    <div class="actions"><a class="btn btn-primary" href="form.php">+ New customer</a></div>
</div>

<form class="toolbar card" method="get">
    <input type="search" name="q" value="<?= e($q) ?>" placeholder="Search name, phone or email">
    <button class="btn" type="submit">Search</button>
    <?php if ($q !== ''): ?><a class="btn btn-ghost" href="index.php">Clear</a><?php endif; ?>
</form>

<?php if (!empty($loadError)): ?>
    <div class="alert alert-error"><?= e($loadError) ?></div>
<?php elseif (!$customers): ?>
    <div class="card empty"><?= $q !== '' ? 'No customers match "' . e($q) . '".' : 'No customers yet.' ?></div>
<?php else: ?>
    <div class="table-wrap card">
        <table>
            <thead><tr><th>Name</th><th>Phone</th><th>Email</th><th>Address</th><th class="num">Devices</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($customers as $c): ?>
                <tr>
                    <td><a href="view.php?id=<?= (int) $c['id'] ?>"><strong><?= e($c['full_name']) ?></strong></a></td>
                    <td class="mono"><?= e($c['phone']) ?></td>
                    <td><?= $c['email'] ? e($c['email']) : '<span class="muted">—</span>' ?></td>
                    <td><?= $c['address'] ? e($c['address']) : '<span class="muted">—</span>' ?></td>
                    <td class="num"><?= (int) $c['device_count'] ?></td>
                    <td class="row-actions">
                        <a class="btn btn-sm btn-ghost" href="form.php?id=<?= (int) $c['id'] ?>">Edit</a>
                        <?php if (is_admin()): ?>
                            <?= delete_button('delete.php', (int) $c['id'], 'Delete customer ' . $c['full_name'] . '?') ?>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
