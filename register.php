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
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $currency = $_POST['currency'] ?? DEFAULT_CURRENCY;

    if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid name and email address.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters.';
    } else {
        $pdo = get_db();
        $check = $pdo->prepare('SELECT id FROM users WHERE email = ?');
        $check->execute([$email]);
        if ($check->fetch()) {
            $error = 'An account with this email already exists.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare('INSERT INTO users (name, email, password_hash, currency) VALUES (?, ?, ?, ?)');
            $stmt->execute([$name, $email, $hash, $currency]);
            $userId = (int)$pdo->lastInsertId();

            seed_default_categories($pdo, $userId);

            session_regenerate_id(true);
            $_SESSION['user_id'] = $userId;
            set_flash('success', 'Account created! Default categories are ready to use.');
            header('Location: index.php');
            exit;
        }
    }
}

$pageTitle = 'Create Account';
require __DIR__ . '/includes/header.php';
?>
<div class="auth-card">
    <div class="brand auth-brand">
        <span class="brand-dot"></span>
        <span class="brand-name"><?= e(APP_NAME) ?></span>
    </div>
    <h1>Create your account</h1>
    <p class="muted">Track income, expenses, and monthly budgets in one place.</p>

    <?php if ($error): ?>
        <div class="alert alert-error"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="POST" class="stack">
        <?= csrf_field() ?>
        <label class="field">
            <span>Full Name</span>
            <input type="text" name="name" required value="<?= e($_POST['name'] ?? '') ?>" placeholder="Alex Rivera">
        </label>
        <label class="field">
            <span>Email</span>
            <input type="email" name="email" required value="<?= e($_POST['email'] ?? '') ?>" placeholder="you@example.com">
        </label>
        <label class="field">
            <span>Password</span>
            <input type="password" name="password" required minlength="6" placeholder="At least 6 characters">
        </label>
        <label class="field">
            <span>Preferred Currency</span>
            <select name="currency">
                <?php foreach (['₹' => 'INR (₹)', '$' => 'USD ($)', '€' => 'EUR (€)', '£' => 'GBP (£)', '¥' => 'JPY (¥)'] as $sym => $label): ?>
                    <option value="<?= e($sym) ?>" <?= ($sym === ($_POST['currency'] ?? DEFAULT_CURRENCY)) ? 'selected' : '' ?>>
                        <?= e($label) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
        <button type="submit" class="btn btn-primary full-width">Create Account</button>
    </form>

    <p class="auth-switch">
        Already have an account? <a href="login.php">Sign in</a>
    </p>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
