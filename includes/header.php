<?php
$pageTitle = $pageTitle ?? APP_NAME;
$activeNav = $activeNav ?? '';
$flash = get_flash();
$user = current_user();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> — <?= e(APP_NAME) ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js" defer></script>
    <script src="assets/js/app.js" defer></script>
</head>
<body>
<?php if ($user): ?>
<div class="app-shell">
    <aside class="sidebar">
        <div class="brand">
            <span class="brand-dot"></span>
            <span class="brand-name"><?= e(APP_NAME) ?></span>
        </div>
        <nav class="nav-links">
            <a href="index.php" class="<?= $activeNav === 'dashboard' ? 'active' : '' ?>">Dashboard</a>
            <a href="transactions.php" class="<?= $activeNav === 'transactions' ? 'active' : '' ?>">Transactions</a>
            <a href="budgets.php" class="<?= $activeNav === 'budgets' ? 'active' : '' ?>">Budgets</a>
            <a href="categories.php" class="<?= $activeNav === 'categories' ? 'active' : '' ?>">Categories</a>
            <a href="settings.php" class="<?= $activeNav === 'settings' ? 'active' : '' ?>">Settings</a>
        </nav>
        <div class="sidebar-footer">
            <div class="user-badge">
                <div class="avatar"><?= e(strtoupper(substr($user['name'], 0, 1))) ?></div>
                <div class="user-meta">
                    <div class="user-name"><?= e($user['name']) ?></div>
                    <div class="user-email"><?= e($user['email']) ?></div>
                </div>
            </div>
            <a href="logout.php" class="btn btn-ghost btn-sm full-width">Log out</a>
        </div>
    </aside>

    <main class="main-content">
        <?php if ($flash): ?>
            <div class="alert alert-<?= e($flash['type']) ?>">
                <?= e($flash['message']) ?>
            </div>
        <?php endif; ?>
<?php else: ?>
<main class="auth-wrapper">
    <?php if ($flash): ?>
        <div class="alert alert-<?= e($flash['type']) ?>">
            <?= e($flash['message']) ?>
        </div>
    <?php endif; ?>
<?php endif; ?>
