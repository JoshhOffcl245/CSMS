<?php
$user  = current_user();
$flash = get_flash();
$theme = current_theme();

$navItems = [
    ['key' => 'dashboard', 'icon' => 'dashboard', 'label' => 'Dashboard',    'path' => 'pages/dashboard.php',       'admin' => false],
    ['key' => 'tickets',   'icon' => 'ticket',    'label' => 'Tickets',      'path' => 'pages/tickets/index.php',   'admin' => false],
    ['key' => 'customers', 'icon' => 'users',     'label' => 'Customers',    'path' => 'pages/customers/index.php', 'admin' => false],
    ['key' => 'devices',   'icon' => 'laptop',    'label' => 'Devices',      'path' => 'pages/devices/index.php',   'admin' => false],
    ['key' => 'services',  'icon' => 'wrench',    'label' => 'Services',     'path' => 'pages/services/index.php',  'admin' => false],
    ['key' => 'users',     'icon' => 'shield',    'label' => 'Users',        'path' => 'pages/users/index.php',     'admin' => true],
    ['key' => 'activity',  'icon' => 'pulse',     'label' => 'Activity Log', 'path' => 'pages/activity.php',        'admin' => true],
];
?>
<!doctype html>
<html lang="en" data-theme="<?= $theme ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle ?? 'Welcome') ?> · CSMS</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Chakra+Petch:wght@500;600;700&family=JetBrains+Mono:wght@500;600;700&family=Manrope:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(url('assets/css/style.css')) . '?v=' . filemtime(ROOT_PATH . '/assets/css/style.css') ?>">
</head>
<body>
<?php if ($user): ?>
<header class="topbar">
    <div class="topbar-row">
        <a class="brand" href="<?= e(url('pages/dashboard.php')) ?>">
            <span class="brand-mark" aria-hidden="true">CS</span>
            <span class="brand-text"><strong>CSMS</strong><small>Computer Service Desk</small></span>
        </a>

        <div class="topbar-tools">
            <form method="post" action="<?= e(url('pages/theme.php')) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="return" value="<?= e($_SERVER['REQUEST_URI']) ?>">
                <button type="submit" class="icon-btn" title="<?= $theme === 'dark' ? 'Switch to light mode' : 'Switch to dark mode' ?>" aria-label="Toggle theme">
                    <?= icon($theme === 'dark' ? 'sun' : 'moon') ?>
                </button>
            </form>
            <a class="user-chip" href="<?= e(url('pages/profile.php')) ?>" title="My profile">
                <?= avatar($user) ?>
                <span class="user-meta"><strong><?= e($user['full_name']) ?></strong><small><?= e(ROLES[$user['role']]) ?></small></span>
            </a>
            <a class="icon-btn" href="<?= e(url('pages/logout.php')) ?>" title="Log out" aria-label="Log out"><?= icon('logout') ?></a>
        </div>
    </div>

    <nav class="nav" aria-label="Main">
        <?php foreach ($navItems as $item): ?>
            <?php if ($item['admin'] && !is_admin()) continue; ?>
            <?php $isActive = ($activeNav ?? '') === $item['key']; ?>
            <a class="nav-link<?= $isActive ? ' active' : '' ?>" href="<?= e(url($item['path'])) ?>"<?= $isActive ? ' aria-current="page"' : '' ?>>
                <?= icon($item['icon']) ?><span><?= e($item['label']) ?></span>
            </a>
        <?php endforeach; ?>
    </nav>
</header>

<main class="main">
<?php else: ?>
<main class="auth-main">
<?php endif; ?>

<?php if ($flash): ?>
    <div class="alert alert-<?= e($flash['type']) ?>" role="status" data-flash><?= e($flash['message']) ?></div>
<?php endif; ?>
