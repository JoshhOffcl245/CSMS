<?php
require_once __DIR__ . '/../includes/auth.php';
require_admin();

$q = trim((string) ($_GET['q'] ?? ''));
$lines = read_log_lines(LOG_DIR . '/activity.log', 300);

if ($q !== '') {
    $lines = array_filter($lines, fn(string $line): bool => stripos($line, $q) !== false);
}

$pageTitle = 'Activity log';
$activeNav = 'activity';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
    <div>
        <p class="eyebrow">Admin · logs/activity.log</p>
        <h1>Activity log</h1>
    </div>
</div>

<form class="toolbar card" method="get">
    <input type="search" name="q" value="<?= e($q) ?>" placeholder="Filter by user, action, ticket code">
    <button class="btn" type="submit">Filter</button>
    <?php if ($q !== ''): ?><a class="btn btn-ghost" href="activity.php">Clear</a><?php endif; ?>
</form>

<?php if (!$lines): ?>
    <div class="card empty">No activity recorded<?= $q !== '' ? ' for "' . e($q) . '"' : '' ?>.</div>
<?php else: ?>
    <div class="card log-view">
        <?php foreach ($lines as $line): ?>
            <div class="log-line"><?= e($line) ?></div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
