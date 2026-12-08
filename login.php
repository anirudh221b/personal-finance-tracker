<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

if (current_user()) {
    header('Location: index.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = get_db()->prepare('SELECT id, password_hash FROM users WHERE email = ?');
    $stmt->execute([$email]);
    $row = $stmt->fetch();

    if ($row && password_verify($password, $row['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['user_id'] = $row['id'];
        header('Location: index.php');
        exit;
    }
    $error = 'Invalid email or password.';
}

$pageTitle = 'Log In';
require __DIR__ . '/includes/header.php';
?>
<div class="auth-card">
    <div class="brand auth-brand">
        <span class="brand-dot"></span>
        <span class="brand-name"><?= e(APP_NAME) ?></span>
    </div>
    <h1>Welcome back</h1>
    <p class="muted">Sign in to view your personal finances.</p>

    <?php if ($error): ?>
        <div class="alert alert-error"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="POST" class="stack">
        <?= csrf_field() ?>
        <label class="field">
            <span>Email</span>
            <input type="email" name="email" required value="<?= e($_POST['email'] ?? '') ?>" placeholder="you@example.com">
        </label>
        <label class="field">
            <span>Password</span>
            <input type="password" name="password" required placeholder="••••••••">
        </label>
        <button type="submit" class="btn btn-primary full-width">Sign In</button>
    </form>

    <p class="auth-switch">
        New here? <a href="register.php">Create an account</a>
    </p>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
