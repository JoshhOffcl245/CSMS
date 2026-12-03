<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();

$user = current_user();
$statusCounts = [];
$stats = ['customers' => 0, 'open' => 0, 'overdue' => 0, 'revenue' => 0];
$recentTickets = [];
$myQueue = [];

try {
    $pdo = db();

    $scalar = static function (string $sql) use ($pdo): mixed {
        $stmt = $pdo->prepare($sql);
        $stmt->execute();
        return $stmt->fetchColumn();
    };

    $stmt = $pdo->prepare('SELECT status, COUNT(*) FROM tickets GROUP BY status');
    $stmt->execute();
    $statusCounts = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

    $stats['customers'] = (int) $scalar('SELECT COUNT(*) FROM customers');
    $stats['open'] = (int) $scalar("SELECT COUNT(*) FROM tickets WHERE status IN ('pending','diagnosing','in_repair')");
    $stats['overdue'] = (int) $scalar("SELECT COUNT(*) FROM tickets WHERE status IN ('pending','diagnosing','in_repair') AND due_date < CURDATE()");
    $stats['revenue'] = (float) $scalar("SELECT COALESCE(SUM(total_cost), 0) FROM tickets
        WHERE status = 'released' AND YEAR(released_at) = YEAR(CURDATE()) AND MONTH(released_at) = MONTH(CURDATE())");

    $stmt = $pdo->prepare(ticket_list_sql() . ' ORDER BY t.created_at DESC, t.id DESC LIMIT 6');
    $stmt->execute();
    $recentTickets = $stmt->fetchAll();

    $queueWhere = is_admin() ? 't.technician_id IS NULL' : 't.technician_id = ?';
    $stmt = $pdo->prepare(ticket_list_sql() . " WHERE $queueWhere AND t.status IN ('pending','diagnosing','in_repair','ready')
        ORDER BY FIELD(t.priority, 'urgent', 'normal', 'low'), t.due_date IS NULL, t.due_date");
    $stmt->execute(is_admin() ? [] : [$user['id']]);
    $myQueue = $stmt->fetchAll();
} catch (PDOException $e) {
    log_error('Dashboard query failed', $e);
    $loadError = 'Some dashboard data could not be loaded.';
}

$statCards = [
    ['label' => 'Open repairs',        'value' => $stats['open'],                     'hint' => 'pending, diagnosing, in repair'],
    ['label' => 'Overdue',             'value' => $stats['overdue'],                  'hint' => 'past the promised date', 'alert' => $stats['overdue'] > 0],
    ['label' => 'Customers',           'value' => $stats['customers'],                'hint' => 'on record'],
    ['label' => 'Revenue this month',  'value' => format_money($stats['revenue']),    'hint' => 'from released tickets'],
];

$pageTitle = 'Dashboard';
$activeNav = 'dashboard';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
    <div>
        <p class="eyebrow"><?= date('l, F j') ?></p>
        <h1>Hello, <?= e(explode(' ', $user['full_name'])[0]) ?></h1>
    </div>
    <div class="actions">
        <a class="btn btn-primary" href="tickets/form.php">+ New ticket</a>
    </div>
</div>

<?php if (!empty($loadError)): ?>
    <div class="alert alert-error"><?= e($loadError) ?></div>
<?php endif; ?>

<section class="stat-grid">
    <?php foreach ($statCards as $card): ?>
        <div class="stat card<?= !empty($card['alert']) ? ' stat-alert' : '' ?>">
            <span class="stat-label"><?= e($card['label']) ?></span>
            <strong class="stat-value"><?= e($card['value']) ?></strong>
            <small class="muted"><?= e($card['hint']) ?></small>
        </div>
    <?php endforeach; ?>
</section>

<section class="card">
    <div class="card-head">
        <h2>Repair pipeline</h2>
        <span class="muted small">Click a stage to filter tickets</span>
    </div>
    <div class="pipeline">
        <?php foreach (TICKET_STATUSES as $key => $label): ?>
            <a class="stage stage-<?= e($key) ?>" href="tickets/index.php?status=<?= e($key) ?>">
                <strong><?= (int) ($statusCounts[$key] ?? 0) ?></strong>
                <span><?= e($label) ?></span>
            </a>
        <?php endforeach; ?>
    </div>
</section>

<div class="two-col">
    <section class="card">
        <div class="card-head">
            <h2><?= is_admin() ? 'Needs a technician' : 'My queue' ?></h2>
            <?php if (!is_admin()): ?><a class="small" href="tickets/index.php?mine=1">View all mine</a><?php endif; ?>
        </div>
        <?php if (!$myQueue): ?>
            <p class="empty"><?= is_admin() ? 'Every open ticket has a technician.' : 'No open tickets assigned to you.' ?></p>
        <?php else: ?>
            <ul class="queue">
                <?php foreach ($myQueue as $ticket): ?>
                    <li>
                        <a href="tickets/view.php?id=<?= (int) $ticket['id'] ?>" class="queue-item">
                            <span class="code-tag"><?= e($ticket['ticket_code']) ?></span>
                            <span class="queue-main">
                                <strong><?= e($ticket['brand'] . ' ' . $ticket['model']) ?></strong>
                                <small class="muted"><?= e($ticket['service_name']) ?> · <?= e($ticket['customer_name']) ?></small>
                            </span>
                            <span class="queue-meta">
                                <?= status_badge($ticket['status']) ?>
                                <?php if (is_overdue($ticket)): ?><span class="overdue">Overdue</span><?php endif; ?>
                            </span>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>

    <section class="card">
        <div class="card-head">
            <h2>Latest tickets</h2>
            <a class="small" href="tickets/index.php">All tickets</a>
        </div>
        <?php if (!$recentTickets): ?>
            <p class="empty">No tickets yet. Create the first one.</p>
        <?php else: ?>
            <ul class="queue">
                <?php foreach ($recentTickets as $ticket): ?>
                    <li>
                        <a href="tickets/view.php?id=<?= (int) $ticket['id'] ?>" class="queue-item">
                            <span class="code-tag"><?= e($ticket['ticket_code']) ?></span>
                            <span class="queue-main">
                                <strong><?= e($ticket['customer_name']) ?></strong>
                                <small class="muted"><?= e($ticket['device_type'] . ' · ' . $ticket['brand'] . ' ' . $ticket['model']) ?></small>
                            </span>
                            <span class="queue-meta"><?= status_badge($ticket['status']) ?></span>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
