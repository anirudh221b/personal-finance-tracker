<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

$user = require_auth();
$pdo = get_db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'update_profile') {
        $name = trim($_POST['name'] ?? '');
        $currency = $_POST['currency'] ?? DEFAULT_CURRENCY;

        if ($name === '') {
            set_flash('error', 'Name cannot be empty.');
        } else {
            $stmt = $pdo->prepare('UPDATE users SET name = ?, currency = ? WHERE id = ?');
            $stmt->execute([$name, $currency, $user['id']]);
            set_flash('success', 'Profile preferences updated.');
        }
        header('Location: settings.php');
        exit;
    }

    if ($action === 'update_password') {
        $current = $_POST['current_password'] ?? '';
        $newPass = $_POST['new_password'] ?? '';

        $stmt = $pdo->prepare('SELECT password_hash FROM users WHERE id = ?');
        $stmt->execute([$user['id']]);
        $row = $stmt->fetch();

        if (!$row || !password_verify($current, $row['password_hash'])) {
            set_flash('error', 'Current password is incorrect.');
        } elseif (strlen($newPass) < 6) {
            set_flash('error', 'New password must be at least 6 characters.');
        } else {
            $upd = $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
            $upd->execute([password_hash($newPass, PASSWORD_DEFAULT), $user['id']]);
            set_flash('success', 'Password updated successfully.');
        }
        header('Location: settings.php');
        exit;
    }
}

$pageTitle = 'Settings';
$activeNav = 'settings';
require __DIR__ . '/includes/header.php';
?>
<div class="page-header">
    <div>
        <h1>Settings</h1>
        <p class="muted">Personalize your profile and currency</p>
    </div>
</div>

<section class="split-grid">
    <div class="card">
        <div class="card-header">
            <h2>Profile & Currency</h2>
        </div>
        <form method="POST" class="stack">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="update_profile">
            <label class="field">
                <span>Display Name</span>
                <input type="text" name="name" required value="<?= e($user['name']) ?>">
            </label>
            <label class="field">
                <span>Email</span>
                <input type="email" value="<?= e($user['email']) ?>" disabled>
            </label>
            <label class="field">
                <span>Currency Symbol</span>
                <select name="currency">
                    <?php foreach (['₹' => 'INR (₹)', '$' => 'USD ($)', '€' => 'EUR (€)', '£' => 'GBP (£)', '¥' => 'JPY (¥)'] as $sym => $label): ?>
                        <option value="<?= e($sym) ?>" <?= $sym === $user['currency'] ? 'selected' : '' ?>>
                            <?= e($label) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
            <button type="submit" class="btn btn-primary">Save Preferences</button>
        </form>
    </div>

    <div class="card">
        <div class="card-header">
            <h2>Change Password</h2>
        </div>
        <form method="POST" class="stack">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="update_password">
            <label class="field">
                <span>Current Password</span>
                <input type="password" name="current_password" required>
            </label>
            <label class="field">
                <span>New Password</span>
                <input type="password" name="new_password" required minlength="6">
            </label>
            <button type="submit" class="btn btn-primary">Update Password</button>
        </form>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
