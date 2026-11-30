<?php
require_once __DIR__ . '/../../includes/auth.php';
require_login();

$filters = clean_input($_GET, ['q', 'status', 'priority', 'mine']);
[$whereSql, $params] = ticket_filters($filters, current_user());
$tickets = [];

try {
    $stmt = db()->prepare(ticket_list_sql() . $whereSql . ' ORDER BY t.date_received DESC, t.id DESC');
    $stmt->execute($params);
    $tickets = $stmt->fetchAll();
} catch (PDOException $e) {
    log_error('Loading tickets failed', $e);
    $loadError = 'Tickets could not be loaded right now.';
}

$hasFilters = implode('', $filters) !== '';
$pageTitle = 'Tickets';
$activeNav = 'tickets';
require __DIR__ . '/../../includes/header.php';
?>
<div class="page-head">
    <div>
        <p class="eyebrow">Repair jobs</p>
        <h1>Tickets</h1>
    </div>
    <div class="actions">
        <?php if (is_admin()): ?>
            <a class="btn btn-ghost" href="export.php?<?= e(http_build_query($filters)) ?>">Export CSV</a>
        <?php endif; ?>
        <a class="btn btn-primary" href="form.php">+ New ticket</a>
    </div>
</div>

<form class="toolbar card" method="get">
    <input type="search" name="q" value="<?= e($filters['q']) ?>" placeholder="Search code, customer, brand, model">
    <select name="status">
        <option value="">All statuses</option>
        <?php foreach (TICKET_STATUSES as $key => $label): ?>
            <option value="<?= e($key) ?>" <?= $filters['status'] === $key ? 'selected' : '' ?>><?= e($label) ?></option>
        <?php endforeach; ?>
    </select>
    <select name="priority">
        <option value="">Any priority</option>
        <?php foreach (PRIORITIES as $key => $label): ?>
            <option value="<?= e($key) ?>" <?= $filters['priority'] === $key ? 'selected' : '' ?>><?= e($label) ?></option>
        <?php endforeach; ?>
    </select>
    <label class="check"><input type="checkbox" name="mine" value="1" <?= $filters['mine'] ? 'checked' : '' ?>> Assigned to me</label>
    <button class="btn" type="submit">Filter</button>
    <?php if ($hasFilters): ?><a class="btn btn-ghost" href="index.php">Clear</a><?php endif; ?>
</form>

<?php if (!empty($loadError)): ?>
    <div class="alert alert-error"><?= e($loadError) ?></div>
<?php elseif (!$tickets): ?>
    <div class="card empty"><?= $hasFilters ? 'No tickets match your search.' : 'No tickets yet.' ?></div>
<?php else: ?>
    <p class="muted small"><?= count($tickets) ?> ticket<?= count($tickets) === 1 ? '' : 's' ?></p>
    <div class="table-wrap card">
        <table>
            <thead>
            <tr>
                <th>Ticket</th><th>Customer</th><th>Device</th><th>Service</th>
                <th>Technician</th><th>Status</th><th>Due</th><th class="num">Cost</th><th></th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($tickets as $t): ?>
                <tr>
                    <td><a class="code-tag" href="view.php?id=<?= (int) $t['id'] ?>"><?= e($t['ticket_code']) ?></a><br><?= priority_badge($t['priority']) ?></td>
                    <td><?= e($t['customer_name']) ?><br><small class="muted"><?= e($t['customer_phone']) ?></small></td>
                    <td><?= e($t['brand'] . ' ' . $t['model']) ?><br><small class="muted"><?= e($t['device_type']) ?></small></td>
                    <td><?= e($t['service_name']) ?></td>
                    <td><?= $t['technician_name'] ? e($t['technician_name']) : '<span class="muted">Unassigned</span>' ?></td>
                    <td><?= status_badge($t['status']) ?></td>
                    <td><?= format_date($t['due_date']) ?><?= is_overdue($t) ? '<br><span class="overdue">Overdue</span>' : '' ?></td>
                    <td class="num"><?= format_money($t['total_cost']) ?></td>
                    <td class="row-actions">
                        <a class="btn btn-sm btn-ghost" href="form.php?id=<?= (int) $t['id'] ?>">Edit</a>
                        <?php if (is_admin()): ?>
                            <?= delete_button('delete.php', (int) $t['id'], 'Delete ticket ' . $t['ticket_code'] . ' and its notes? This cannot be undone.') ?>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
