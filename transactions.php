<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

$user = require_auth();
$pdo = get_db();
$currency = $user['currency'] ?: DEFAULT_CURRENCY;

// Handle Create / Update / Delete
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'save') {
        $id = !empty($_POST['id']) ? (int)$_POST['id'] : null;
        $type = ($_POST['type'] ?? 'expense') === 'income' ? 'income' : 'expense';
        $amount = (float)($_POST['amount'] ?? 0);
        $categoryId = !empty($_POST['category_id']) ? (int)$_POST['category_id'] : null;
        $description = trim($_POST['description'] ?? '');
        $paymentMethod = trim($_POST['payment_method'] ?? 'UPI');
        $txDate = $_POST['transaction_date'] ?? date('Y-m-d');

        if ($amount <= 0 || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $txDate)) {
            set_flash('error', 'Enter a valid amount and date.');
        } elseif ($id) {
            $stmt = $pdo->prepare(
                'UPDATE transactions
                 SET category_id = ?, type = ?, amount = ?, description = ?, payment_method = ?, transaction_date = ?
                 WHERE id = ? AND user_id = ?'
            );
            $stmt->execute([$categoryId, $type, $amount, $description, $paymentMethod, $txDate, $id, $user['id']]);
            set_flash('success', 'Transaction updated.');
        } else {
            $stmt = $pdo->prepare(
                'INSERT INTO transactions (user_id, category_id, type, amount, description, payment_method, transaction_date)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([$user['id'], $categoryId, $type, $amount, $description, $paymentMethod, $txDate]);
            set_flash('success', 'Transaction added.');
        }
        header('Location: transactions.php?' . http_build_query($_GET));
        exit;
    }

    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        $stmt = $pdo->prepare('DELETE FROM transactions WHERE id = ? AND user_id = ?');
        $stmt->execute([$id, $user['id']]);
        set_flash('success', 'Transaction deleted.');
        header('Location: transactions.php?' . http_build_query($_GET));
        exit;
    }
}

// Filters
$month = $_GET['month'] ?? date('Y-m');
$filterType = $_GET['type'] ?? '';
$filterCat = $_GET['category_id'] ?? '';
$search = trim($_GET['q'] ?? '');

$where = ['t.user_id = ?'];
$params = [$user['id']];

if ($month !== '' && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month)) {
    $where[] = "DATE_FORMAT(t.transaction_date, '%Y-%m') = ?";
    $params[] = $month;
}
if (in_array($filterType, ['income', 'expense'], true)) {
    $where[] = 't.type = ?';
    $params[] = $filterType;
}
if ($filterCat !== '' && ctype_digit($filterCat)) {
    $where[] = 't.category_id = ?';
    $params[] = (int)$filterCat;
}
if ($search !== '') {
    $where[] = '(t.description LIKE ? OR t.payment_method LIKE ?)';
    $params[] = '%' . $search . '%';
    $params[] = '%' . $search . '%';
}

$sql = 'SELECT t.*, c.name AS category_name, c.color AS category_color
        FROM transactions t
        LEFT JOIN categories c ON t.category_id = c.id
        WHERE ' . implode(' AND ', $where) . '
        ORDER BY t.transaction_date DESC, t.id DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$transactions = $stmt->fetchAll();

// CSV Export
if (($_GET['export'] ?? '') === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="transactions-' . ($month ?: 'all') . '.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Date', 'Type', 'Category', 'Description', 'Payment Method', 'Amount']);
    foreach ($transactions as $row) {
        fputcsv($out, [
            $row['transaction_date'],
            $row['type'],
            $row['category_name'] ?? 'Uncategorized',
            $row['description'],
            $row['payment_method'],
            $row['amount'],
        ]);
    }
    fclose($out);
    exit;
}

$categories = get_user_categories($pdo, $user['id']);
$pageTitle = 'Transactions';
$activeNav = 'transactions';
require __DIR__ . '/includes/header.php';
?>
<div class="page-header">
    <div>
        <h1>Transactions</h1>
        <p class="muted"><?= count($transactions) ?> record(s) matching current filters</p>
    </div>
    <div class="header-actions">
        <a class="btn btn-ghost" href="transactions.php?<?= e(http_build_query(array_merge($_GET, ['export' => 'csv']))) ?>">Export CSV</a>
        <button type="button" class="btn btn-primary" id="openNewTxBtn">+ Add Transaction</button>
    </div>
</div>

<div class="card filter-card">
    <form method="GET" class="filter-bar">
        <input type="month" name="month" value="<?= e($month) ?>">
        <select name="type">
            <option value="">All Types</option>
            <option value="expense" <?= $filterType === 'expense' ? 'selected' : '' ?>>Expense</option>
            <option value="income" <?= $filterType === 'income' ? 'selected' : '' ?>>Income</option>
        </select>
        <select name="category_id">
            <option value="">All Categories</option>
            <?php foreach ($categories as $cat): ?>
                <option value="<?= (int)$cat['id'] ?>" <?= (string)$cat['id'] === (string)$filterCat ? 'selected' : '' ?>>
                    <?= e($cat['name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <input type="text" name="q" value="<?= e($search) ?>" placeholder="Search description or method...">
        <button type="submit" class="btn btn-primary">Filter</button>
        <a href="transactions.php" class="btn btn-ghost">Reset</a>
    </form>
</div>

<div class="card">
    <?php if (empty($transactions)): ?>
        <p class="muted">No transactions found.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Category</th>
                        <th>Description</th>
                        <th>Method</th>
                        <th class="text-right">Amount</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($transactions as $tx): ?>
                    <tr>
                        <td class="muted"><?= e($tx['transaction_date']) ?></td>
                        <td>
                            <span class="pill" style="--pill-color: <?= e($tx['category_color'] ?? '#64748b') ?>">
                                <?= e($tx['category_name'] ?? 'Uncategorized') ?>
                            </span>
                        </td>
                        <td><?= e($tx['description'] ?: '—') ?></td>
                        <td class="muted"><?= e($tx['payment_method']) ?></td>
                        <td class="text-right <?= $tx['type'] === 'income' ? 'text-green' : 'text-red' ?>">
                            <?= $tx['type'] === 'income' ? '+' : '-' ?><?= e(format_money((float)$tx['amount'], $currency)) ?>
                        </td>
                        <td class="text-right actions-cell">
                            <button
                                type="button"
                                class="btn btn-ghost btn-sm edit-tx-btn"
                                data-tx='<?= e(json_encode($tx)) ?>'
                            >Edit</button>
                            <form method="POST" class="inline-form" onsubmit="return confirm('Delete this transaction?')">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= (int)$tx['id'] ?>">
                                <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<!-- Add / Edit Transaction Modal -->
<div class="modal-backdrop hidden" id="txModal">
    <div class="modal">
        <div class="modal-header">
            <h2 id="txModalTitle">Add Transaction</h2>
            <button type="button" class="icon-btn" data-close-modal>&times;</button>
        </div>
        <form method="POST" class="stack" id="txForm">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="id" id="txId" value="">
            <div class="grid-2">
                <label class="field">
                    <span>Type</span>
                    <select name="type" id="txType">
                        <option value="expense">Expense</option>
                        <option value="income">Income</option>
                    </select>
                </label>
                <label class="field">
                    <span>Amount (<?= e($currency) ?>)</span>
                    <input type="number" name="amount" id="txAmount" step="0.01" min="0.01" required>
                </label>
            </div>
            <div class="grid-2">
                <label class="field">
                    <span>Category</span>
                    <select name="category_id" id="txCategory">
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
                    <input type="date" name="transaction_date" id="txDate" required value="<?= e(date('Y-m-d')) ?>">
                </label>
            </div>
            <div class="grid-2">
                <label class="field">
                    <span>Payment Method</span>
                    <select name="payment_method" id="txMethod">
                        <?php foreach (payment_methods() as $pm): ?>
                            <option value="<?= e($pm) ?>"><?= e($pm) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label class="field">
                    <span>Description</span>
                    <input type="text" name="description" id="txDesc" maxlength="255">
                </label>
            </div>
            <div class="modal-actions">
                <button type="button" class="btn btn-ghost" data-close-modal>Cancel</button>
                <button type="submit" class="btn btn-primary">Save</button>
            </div>
        </form>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
