<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

$user = require_auth();
$pdo = get_db();
$month = valid_month($_GET['month'] ?? null);
$currency = $user['currency'] ?: DEFAULT_CURRENCY;

// Handle Quick Add from Dashboard
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'quick_add') {
    verify_csrf();
    $type = ($_POST['type'] ?? 'expense') === 'income' ? 'income' : 'expense';
    $amount = (float)($_POST['amount'] ?? 0);
    $categoryId = !empty($_POST['category_id']) ? (int)$_POST['category_id'] : null;
    $description = trim($_POST['description'] ?? '');
    $paymentMethod = trim($_POST['payment_method'] ?? 'UPI');
    $txDate = $_POST['transaction_date'] ?? date('Y-m-d');

    if ($amount > 0 && preg_match('/^\d{4}-\d{2}-\d{2}$/', $txDate)) {
        $stmt = $pdo->prepare(
            'INSERT INTO transactions (user_id, category_id, type, amount, description, payment_method, transaction_date)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([$user['id'], $categoryId, $type, $amount, $description, $paymentMethod, $txDate]);
        set_flash('success', 'Transaction added.');
    } else {
        set_flash('error', 'Please enter a valid positive amount and date.');
    }
    header('Location: index.php?month=' . urlencode(substr($txDate, 0, 7)));
    exit;
}

// Monthly Summary Totals
$sumStmt = $pdo->prepare(
    "SELECT
        COALESCE(SUM(CASE WHEN type = 'income' THEN amount ELSE 0 END), 0) AS total_income,
        COALESCE(SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END), 0) AS total_expense
     FROM transactions
     WHERE user_id = ? AND DATE_FORMAT(transaction_date, '%Y-%m') = ?"
);
$sumStmt->execute([$user['id'], $month]);
$summary = $sumStmt->fetch();

$totalIncome = (float)$summary['total_income'];
$totalExpense = (float)$summary['total_expense'];
$netBalance = $totalIncome - $totalExpense;
$savingsRate = $totalIncome > 0 ? round(($netBalance / $totalIncome) * 100, 1) : 0;

// Recent Transactions for selected month
$recentStmt = $pdo->prepare(
    "SELECT t.*, c.name AS category_name, c.color AS category_color
     FROM transactions t
     LEFT JOIN categories c ON t.category_id = c.id
     WHERE t.user_id = ? AND DATE_FORMAT(t.transaction_date, '%Y-%m') = ?
     ORDER BY t.transaction_date DESC, t.id DESC
     LIMIT 8"
);
$recentStmt->execute([$user['id'], $month]);
$recentTx = $recentStmt->fetchAll();

// Budgets for selected month
$budgetStmt = $pdo->prepare(
    "SELECT b.id, b.limit_amount, c.name AS category_name, c.color AS category_color,
            COALESCE(SUM(t.amount), 0) AS spent
     FROM budgets b
     JOIN categories c ON b.category_id = c.id
     LEFT JOIN transactions t
       ON t.category_id = b.category_id
       AND t.user_id = b.user_id
       AND t.type = 'expense'
       AND DATE_FORMAT(t.transaction_date, '%Y-%m') = b.month
     WHERE b.user_id = ? AND b.month = ?
     GROUP BY b.id, b.limit_amount, c.name, c.color
     ORDER BY (COALESCE(SUM(t.amount), 0) / b.limit_amount) DESC
     LIMIT 5"
);
$budgetStmt->execute([$user['id'], $month]);
$budgets = $budgetStmt->fetchAll();

$categories = get_user_categories($pdo, $user['id']);

$pageTitle = 'Dashboard';
$activeNav = 'dashboard';
require __DIR__ . '/includes/header.php';
?>
<div class="page-header">
    <div>
        <h1>Dashboard</h1>
        <p class="muted">Overview for <?= e(date('F Y', strtotime($month . '-01'))) ?></p>
    </div>
    <div class="header-actions">
        <form method="GET" class="inline-form">
            <input type="month" name="month" value="<?= e($month) ?>" onchange="this.form.submit()">
        </form>
        <button type="button" class="btn btn-primary" data-open-modal="quickAddModal">+ Add Transaction</button>
    </div>
</div>

<section class="kpi-grid">
    <div class="card kpi-card">
        <span class="kpi-label">Total Income</span>
        <strong class="kpi-value text-green"><?= e(format_money($totalIncome, $currency)) ?></strong>
    </div>
    <div class="card kpi-card">
        <span class="kpi-label">Total Expenses</span>
        <strong class="kpi-value text-red"><?= e(format_money($totalExpense, $currency)) ?></strong>
    </div>
    <div class="card kpi-card">
        <span class="kpi-label">Net Balance</span>
        <strong class="kpi-value <?= $netBalance >= 0 ? 'text-green' : 'text-red' ?>">
            <?= e(format_money($netBalance, $currency)) ?>
        </strong>
    </div>
    <div class="card kpi-card">
        <span class="kpi-label">Savings Rate</span>
        <strong class="kpi-value"><?= e((string)$savingsRate) ?>%</strong>
    </div>
</section>

<section class="chart-grid" data-chart-month="<?= e($month) ?>" data-currency="<?= e($currency) ?>">
    <div class="card">
        <div class="card-header">
            <h2>6-Month Cashflow</h2>
        </div>
        <div class="chart-box">
            <canvas id="cashflowChart"></canvas>
        </div>
    </div>
    <div class="card">
        <div class="card-header">
            <h2>Expense Breakdown</h2>
        </div>
        <div class="chart-box">
            <canvas id="categoryChart"></canvas>
            <p id="categoryChartEmpty" class="muted empty-chart hidden">No expenses recorded for this month.</p>
        </div>
    </div>
</section>

<section class="split-grid">
    <div class="card">
        <div class="card-header">
            <h2>Recent Transactions</h2>
            <a href="transactions.php?month=<?= e($month) ?>" class="link-subtle">View all →</a>
        </div>
        <?php if (empty($recentTx)): ?>
            <p class="muted">No transactions for this month yet.</p>
        <?php else: ?>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Category</th>
                            <th>Description</th>
                            <th class="text-right">Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($recentTx as $tx): ?>
                        <tr>
                            <td class="muted"><?= e($tx['transaction_date']) ?></td>
                            <td>
                                <span class="pill" style="--pill-color: <?= e($tx['category_color'] ?? '#64748b') ?>">
                                    <?= e($tx['category_name'] ?? 'Uncategorized') ?>
                                </span>
                            </td>
                            <td><?= e($tx['description'] ?: '—') ?></td>
                            <td class="text-right <?= $tx['type'] === 'income' ? 'text-green' : 'text-red' ?>">
                                <?= $tx['type'] === 'income' ? '+' : '-' ?><?= e(format_money((float)$tx['amount'], $currency)) ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <div class="card">
        <div class="card-header">
            <h2>Budget Watchlist</h2>
            <a href="budgets.php?month=<?= e($month) ?>" class="link-subtle">Manage →</a>
        </div>
        <?php if (empty($budgets)): ?>
            <p class="muted">No budgets set for this month. <a href="budgets.php?month=<?= e($month) ?>">Set one now</a>.</p>
        <?php else: ?>
            <div class="budget-list">
                <?php foreach ($budgets as $b):
                    $pct = $b['limit_amount'] > 0 ? min(100, round(($b['spent'] / $b['limit_amount']) * 100)) : 0;
                    $over = $b['spent'] > $b['limit_amount'];
                    $barClass = $over ? 'bar-danger' : ($pct >= 80 ? 'bar-warn' : 'bar-ok');
                ?>
                    <div class="budget-item">
                        <div class="budget-row">
                            <span><?= e($b['category_name']) ?></span>
                            <span class="muted">
                                <?= e(format_money((float)$b['spent'], $currency)) ?> / <?= e(format_money((float)$b['limit_amount'], $currency)) ?>
                            </span>
                        </div>
                        <div class="progress-track">
                            <div class="progress-fill <?= $barClass ?>" style="width: <?= $pct ?>%"></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<!-- Quick Add Modal -->
<div class="modal-backdrop hidden" id="quickAddModal">
    <div class="modal">
        <div class="modal-header">
            <h2>Add Transaction</h2>
            <button type="button" class="icon-btn" data-close-modal>&times;</button>
        </div>
        <form method="POST" class="stack">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="quick_add">
            <div class="grid-2">
                <label class="field">
                    <span>Type</span>
                    <select name="type" id="quickTypeSelect">
                        <option value="expense">Expense</option>
                        <option value="income">Income</option>
                    </select>
                </label>
                <label class="field">
                    <span>Amount (<?= e($currency) ?>)</span>
                    <input type="number" name="amount" step="0.01" min="0.01" required placeholder="0.00">
                </label>
            </div>
            <div class="grid-2">
                <label class="field">
                    <span>Category</span>
                    <select name="category_id" id="quickCategorySelect">
                        <option value="">Uncategorized</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= (int)$cat['id'] ?>" data-type="<?= e($cat['type']) ?>">
                                <?= e($cat['name']) ?> (<?= e($cat['type']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label class="field">
                    <span>Date</span>
                    <input type="date" name="transaction_date" required value="<?= e(date('Y-m-d')) ?>">
                </label>
            </div>
            <div class="grid-2">
                <label class="field">
                    <span>Payment Method</span>
                    <select name="payment_method">
                        <?php foreach (payment_methods() as $pm): ?>
                            <option value="<?= e($pm) ?>"><?= e($pm) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label class="field">
                    <span>Description</span>
                    <input type="text" name="description" maxlength="255" placeholder="e.g., Groceries, Coffee">
                </label>
            </div>
            <div class="modal-actions">
                <button type="button" class="btn btn-ghost" data-close-modal>Cancel</button>
                <button type="submit" class="btn btn-primary">Save Transaction</button>
            </div>
        </form>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
