<?php
/**
 * Top part of every page: sidebar, page title, and notification bell.
 * Set $pageTitle and $activePage before including this file.
 * Optional: $topbarExtra (HTML shown beside the bell).
 */
$user = current_user();

// Sidebar links: [file, label, icon]
if ($user['role'] === 'tenant') {
    $menu = [
        ['my_home.php',     'My Dashboard',     'house'],
        ['my_payments.php', 'Bills & Payments', 'credit-card'],
        ['my_receipts.php', 'My Receipts',      'receipt-text'],
        ['account.php',     'My Account',       'user-round'],
    ];
    $alertCount = fetch_value(
        'SELECT COUNT(*) FROM reminders r JOIN bills b ON b.bill_id = r.bill_id
         WHERE b.tenant_id = ? AND r.read_at IS NULL',
        [$user['tenant_id']]
    );
    $alertLink  = 'my_home.php#reminders';
    $alertLabel = 'unread reminders';
} else {
    $menu = [
        ['dashboard.php', 'Dashboard',       'house'],
        ['tenants.php',   'Tenants',         'user-round'],
        ['rooms.php',     'Rooms & Beds',    'bed'],
        ['payments.php',  'Payment Records', 'credit-card'],
        ['due.php',       'Due & Overdue',   'circle-alert'],
        ['receipts.php',  'Receipts',        'receipt-text'],
        ['reports.php',   'Reports',         'chart-no-axes-column'],
    ];
    if ($user['role'] === 'admin') {
        $menu[] = ['users.php', 'User Accounts', 'users-round'];
    }
    $alertCount = fetch_value("SELECT COUNT(DISTINCT tenant_id) FROM v_bills WHERE status = 'Overdue'");
    $alertLink  = 'due.php';
    $alertLabel = 'overdue tenants';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?> · <?= APP_NAME ?></title>
    <link rel="icon" href="assets/img/icon.png">
    <link rel="stylesheet" href="assets/vendor/bootstrap.min.css">
    <link rel="stylesheet" href="assets/vendor/dataTables.bootstrap5.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="app">

    <!-- Sidebar (slides in from the left on phones) -->
    <aside class="sidebar offcanvas-lg offcanvas-start" tabindex="-1" id="sidebar" aria-label="Main menu">
        <a class="brand" href="<?= home_page($user) ?>">
            <img src="assets/img/logo.png" alt="<?= APP_NAME ?>">
            <span><?= e(DORM_NAME) ?></span>
        </a>
        <nav>
            <?php foreach ($menu as [$file, $label, $icon]): ?>
                <a href="<?= $file ?>" <?= $activePage === $file ? 'class="active" aria-current="page"' : '' ?>>
                    <i data-lucide="<?= $icon ?>"></i><?= e($label) ?>
                </a>
            <?php endforeach; ?>
        </nav>
        <nav class="help-nav" aria-label="Help">
            <a href="help.php" <?= $activePage === 'help.php' ? 'class="active" aria-current="page"' : '' ?>>
                <i data-lucide="circle-help"></i>Help &amp; User Manual
            </a>
        </nav>
        <div class="dropup user-menu">
            <button type="button" data-bs-toggle="dropdown" aria-expanded="false">
                <?php if ($user['role'] === 'tenant'): ?>
                    <img class="avatar" src="<?= e(photo_url($user['tenant_id'], $user['photo'])) ?>" alt="">
                <?php else: ?>
                    <span class="avatar"><?= e(initials($user['full_name'])) ?></span>
                <?php endif; ?>
                <span class="user-name">
                    <strong><?= e($user['full_name']) ?></strong>
                    <small><?= ROLE_NAMES[$user['role']] ?></small>
                </span>
                <i data-lucide="chevron-down"></i>
            </button>
            <ul class="dropdown-menu">
                <li><a class="dropdown-item" href="account.php">My account</a></li>
                <li>
                    <form method="post" action="logout.php">
                        <?= csrf_field() ?>
                        <button class="dropdown-item" type="submit">Log out</button>
                    </form>
                </li>
            </ul>
        </div>
    </aside>

    <div class="main">
        <header class="topbar">
            <button class="icon-button d-lg-none" type="button" data-bs-toggle="offcanvas"
                    data-bs-target="#sidebar" aria-label="Open menu"><i data-lucide="menu"></i></button>
            <h1><?= e($pageTitle) ?></h1>
            <div class="topbar-actions">
                <?= $topbarExtra ?? '' ?>
                <a class="icon-button bell" href="<?= $alertLink ?>" title="<?= $alertCount . ' ' . $alertLabel ?>">
                    <i data-lucide="bell"></i>
                    <?php if ($alertCount > 0): ?><span class="bell-dot"></span><?php endif; ?>
                    <span class="visually-hidden"><?= $alertCount . ' ' . $alertLabel ?></span>
                </a>
            </div>
        </header>

        <main class="content">
            <?php foreach ($_SESSION['flash'] ?? [] as $message): ?>
                <div class="alert alert-<?= e($message['type']) ?> alert-dismissible" role="alert">
                    <?= e($message['message']) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endforeach; unset($_SESSION['flash']); ?>
