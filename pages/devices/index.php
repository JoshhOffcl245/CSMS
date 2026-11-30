<?php
require_once __DIR__ . '/../../includes/auth.php';
require_login();

$filters = clean_input($_GET, ['q', 'type']);
$devices = [];

try {
    $where = [];
    $params = [];
    if ($filters['q'] !== '') {
        $where[] = '(d.brand LIKE ? OR d.model LIKE ? OR d.serial_number LIKE ? OR c.full_name LIKE ?)';
        array_push($params, ...array_fill(0, 4, '%' . $filters['q'] . '%'));
    }
    if (in_array($filters['type'], DEVICE_TYPES, true)) {
        $where[] = 'd.device_type = ?';
        $params[] = $filters['type'];
    }

    $sql = 'SELECT d.*, c.full_name AS customer_name, COUNT(t.id) AS ticket_count
            FROM devices d
            INNER JOIN customers c ON c.id = d.customer_id
            LEFT JOIN tickets t ON t.device_id = d.id'
        . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
        . ' GROUP BY d.id ORDER BY d.created_at DESC, d.id DESC';

    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    $devices = $stmt->fetchAll();
} catch (PDOException $e) {
    log_error('Loading devices failed', $e);
    $loadError = 'Devices could not be loaded right now.';
}

$hasFilters = implode('', $filters) !== '';
$pageTitle = 'Devices';
$activeNav = 'devices';
require __DIR__ . '/../../includes/header.php';
?>
<div class="page-head">
    <div>
        <p class="eyebrow">Units on record</p>
        <h1>Devices</h1>
    </div>
    <div class="actions"><a class="btn btn-primary" href="form.php">+ New device</a></div>
</div>

<form class="toolbar card" method="get">
    <input type="search" name="q" value="<?= e($filters['q']) ?>" placeholder="Search brand, model, serial, owner">
    <select name="type">
        <option value="">All types</option>
        <?php foreach (DEVICE_TYPES as $type): ?>
            <option value="<?= e($type) ?>" <?= $filters['type'] === $type ? 'selected' : '' ?>><?= e($type) ?></option>
        <?php endforeach; ?>
    </select>
    <button class="btn" type="submit">Filter</button>
    <?php if ($hasFilters): ?><a class="btn btn-ghost" href="index.php">Clear</a><?php endif; ?>
</form>

<?php if (!empty($loadError)): ?>
    <div class="alert alert-error"><?= e($loadError) ?></div>
<?php elseif (!$devices): ?>
    <div class="card empty"><?= $hasFilters ? 'No devices match your search.' : 'No devices yet.' ?></div>
<?php else: ?>
    <div class="table-wrap card">
        <table>
            <thead><tr><th>Device</th><th>Type</th><th>Serial no.</th><th>Owner</th><th class="num">Tickets</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($devices as $d): ?>
                <tr>
                    <td><strong><?= e($d['brand'] . ' ' . $d['model']) ?></strong></td>
                    <td><span class="device-type"><?= e($d['device_type']) ?></span></td>
                    <td class="mono"><?= $d['serial_number'] ? e($d['serial_number']) : '<span class="muted">—</span>' ?></td>
                    <td><a href="<?= e(url('pages/customers/view.php?id=' . $d['customer_id'])) ?>"><?= e($d['customer_name']) ?></a></td>
                    <td class="num"><?= (int) $d['ticket_count'] ?></td>
                    <td class="row-actions">
                        <a class="btn btn-sm btn-ghost" href="<?= e(url('pages/tickets/form.php?device_id=' . $d['id'])) ?>">New ticket</a>
                        <a class="btn btn-sm btn-ghost" href="form.php?id=<?= (int) $d['id'] ?>">Edit</a>
                        <?php if (is_admin()): ?>
                            <?= delete_button('delete.php', (int) $d['id'], 'Delete device ' . $d['brand'] . ' ' . $d['model'] . '?') ?>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
