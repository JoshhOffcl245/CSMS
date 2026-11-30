<?php
require_once __DIR__ . '/../../includes/auth.php';
require_login();

$q = trim((string) ($_GET['q'] ?? ''));
$services = [];

try {
    $sql = 'SELECT s.*, COUNT(t.id) AS times_used
            FROM services s LEFT JOIN tickets t ON t.service_id = s.id';
    $params = [];
    if ($q !== '') {
        $sql .= ' WHERE s.service_name LIKE ? OR s.description LIKE ?';
        $params = ["%$q%", "%$q%"];
    }
    $sql .= ' GROUP BY s.id ORDER BY s.is_active DESC, s.service_name';

    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    $services = $stmt->fetchAll();
} catch (PDOException $e) {
    log_error('Loading services failed', $e);
    $loadError = 'Services could not be loaded right now.';
}

$pageTitle = 'Services';
$activeNav = 'services';
require __DIR__ . '/../../includes/header.php';
?>
<div class="page-head">
    <div>
        <p class="eyebrow">Price list</p>
        <h1>Services</h1>
    </div>
    <?php if (is_admin()): ?>
        <div class="actions"><a class="btn btn-primary" href="form.php">+ New service</a></div>
    <?php endif; ?>
</div>

<form class="toolbar card" method="get">
    <input type="search" name="q" value="<?= e($q) ?>" placeholder="Search services">
    <button class="btn" type="submit">Search</button>
    <?php if ($q !== ''): ?><a class="btn btn-ghost" href="index.php">Clear</a><?php endif; ?>
</form>

<?php if (!empty($loadError)): ?>
    <div class="alert alert-error"><?= e($loadError) ?></div>
<?php elseif (!$services): ?>
    <div class="card empty">No services found.</div>
<?php else: ?>
    <div class="service-grid">
        <?php foreach ($services as $s): ?>
            <article class="card service-card<?= $s['is_active'] ? '' : ' is-inactive' ?>">
                <div class="service-top">
                    <h3><?= e($s['service_name']) ?></h3>
                    <?php if (!$s['is_active']): ?><span class="badge badge-cancelled">Inactive</span><?php endif; ?>
                </div>
                <p class="muted"><?= $s['description'] ? e($s['description']) : 'No description.' ?></p>
                <div class="service-foot">
                    <strong class="price"><?= format_money($s['base_price']) ?></strong>
                    <small class="muted">used in <?= (int) $s['times_used'] ?> ticket(s)</small>
                </div>
                <?php if (is_admin()): ?>
                    <div class="row-actions">
                        <a class="btn btn-sm btn-ghost" href="form.php?id=<?= (int) $s['id'] ?>">Edit</a>
                        <?= delete_button('delete.php', (int) $s['id'], 'Delete service "' . $s['service_name'] . '"?') ?>
                    </div>
                <?php endif; ?>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
