<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

$user = require_auth();
$pdo = get_db();
$month = valid_month($_GET['month'] ?? null);
$currency = $user['currency'] ?: DEFAULT_CURRENCY;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'save_budget') {
        $categoryId = (int)($_POST['category_id'] ?? 0);
        $limitAmount = (float)($_POST['limit_amount'] ?? 0);
        $targetMonth = valid_month($_POST['month'] ?? $month);

        if ($categoryId > 0 && $limitAmount > 0) {
            $stmt = $pdo->prepare(
                'INSERT INTO budgets (user_id, category_id, month, limit_amount)
                 VALUES (?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE limit_amount = VALUES(limit_amount)'
            );
            $stmt->execute([$user['id'], $categoryId, $targetMonth, $limitAmount]);
            set_flash('success', 'Monthly budget saved.');
        } else {
            set_flash('error', 'Select a category and enter a positive budget limit.');
        }
        header('Location: budgets.php?month=' . urlencode($targetMonth));
        exit;
    }

    if ($action === 'delete_budget') {
        $id = (int)($_POST['id'] ?? 0);
        $stmt = $pdo->prepare('DELETE FROM budgets WHERE id = ? AND user_id = ?');
        $stmt->execute([$id, $user['id']]);
        set_flash('success', 'Budget removed.');
        header('Location: budgets.php?month=' . urlencode($month));
        exit;
    }
}

$expenseCategories = get_user_categories($pdo, $user['id'], 'expense');

$stmt = $pdo->prepare(
    "SELECT b.id, b.category_id, b.limit_amount, c.name AS category_name, c.color AS category_color,
            COALESCE(SUM(t.amount), 0) AS spent
     FROM budgets b
     JOIN categories c ON b.category_id = c.id
     LEFT JOIN transactions t
       ON t.category_id = b.category_id
       AND t.user_id = b.user_id
       AND t.type = 'expense'
       AND DATE_FORMAT(t.transaction_date, '%Y-%m') = b.month
     WHERE b.user_id = ? AND b.month = ?
     GROUP BY b.id, b.category_id, b.limit_amount, c.name, c.color
     ORDER BY c.name ASC"
);
$stmt->execute([$user['id'], $month]);
$budgets = $stmt->fetchAll();

$totalBudget = array_sum(array_column($budgets, 'limit_amount'));
$totalSpent = array_sum(array_column($budgets, 'spent'));

$pageTitle = 'Budgets';
$activeNav = 'budgets';
require __DIR__ . '/includes/header.php';
?>
<div class="page-header">
    <div>
        <h1>Monthly Budgets</h1>
        <p class="muted">Spending limits for <?= e(date('F Y', strtotime($month . '-01'))) ?></p>
    </div>
    <form method="GET" class="inline-form">
        <input type="month" name="month" value="<?= e($month) ?>" onchange="this.form.submit()">
    </form>
</div>

<section class="split-grid">
    <div class="card">
        <div class="card-header">
            <h2>Active Budgets</h2>
            <span class="muted"><?= e(format_money((float)$totalSpent, $currency)) ?> / <?= e(format_money((float)$totalBudget, $currency)) ?></span>
        </div>
        <?php if (empty($budgets)): ?>
            <p class="muted">No budgets configured for this month yet.</p>
        <?php else: ?>
            <div class="budget-list">
                <?php foreach ($budgets as $b):
                    $spent = (float)$b['spent'];
                    $limit = (float)$b['limit_amount'];
                    $remaining = $limit - $spent;
                    $pct = $limit > 0 ? min(100, round(($spent / $limit) * 100)) : 0;
                    $barClass = $spent > $limit ? 'bar-danger' : ($pct >= 80 ? 'bar-warn' : 'bar-ok');
                ?>
                    <div class="budget-item">
                        <div class="budget-row">
                            <span class="pill" style="--pill-color: <?= e($b['category_color']) ?>">
                                <?= e($b['category_name']) ?>
                            </span>
                            <div class="budget-right">
                                <span><?= e(format_money($spent, $currency)) ?> / <?= e(format_money($limit, $currency)) ?></span>
                                <form method="POST" class="inline-form" onsubmit="return confirm('Remove this budget?')">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete_budget">
                                    <input type="hidden" name="id" value="<?= (int)$b['id'] ?>">
                                    <button type="submit" class="btn btn-danger btn-sm">×</button>
                                </form>
                            </div>
                        </div>
                        <div class="progress-track">
                            <div class="progress-fill <?= $barClass ?>" style="width: <?= $pct ?>%"></div>
                        </div>
                        <div class="budget-sub">
                            <span class="<?= $remaining < 0 ? 'text-red' : 'muted' ?>">
                                <?= $remaining >= 0
                                    ? e(format_money($remaining, $currency)) . ' remaining'
                                    : e(format_money(abs($remaining), $currency)) . ' over budget' ?>
                            </span>
                            <span class="muted"><?= $pct ?>%</span>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <div class="card">
        <div class="card-header">
            <h2>Set / Update Budget</h2>
        </div>
        <form method="POST" class="stack">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save_budget">
            <input type="hidden" name="month" value="<?= e($month) ?>">
            <label class="field">
                <span>Expense Category</span>
                <select name="category_id" required>
                    <?php foreach ($expenseCategories as $cat): ?>
                        <option value="<?= (int)$cat['id'] ?>"><?= e($cat['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label class="field">
                <span>Monthly Limit (<?= e($currency) ?>)</span>
                <input type="number" name="limit_amount" step="0.01" min="1" required placeholder="5000.00">
            </label>
            <button type="submit" class="btn btn-primary">Save Budget</button>
        </form>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
