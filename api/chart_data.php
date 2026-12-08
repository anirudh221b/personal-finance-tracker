<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json');

$user = current_user();
if (!$user) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$pdo = get_db();
$month = valid_month($_GET['month'] ?? null);

// Build last 6 months list ending at $month
$months = [];
$baseTime = strtotime($month . '-01');
for ($i = 5; $i >= 0; $i--) {
    $months[] = date('Y-m', strtotime("-{$i} months", $baseTime));
}

$placeholders = implode(',', array_fill(0, count($months), '?'));
$cashStmt = $pdo->prepare(
    "SELECT DATE_FORMAT(transaction_date, '%Y-%m') AS ym,
            SUM(CASE WHEN type = 'income' THEN amount ELSE 0 END) AS income,
            SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END) AS expense
     FROM transactions
     WHERE user_id = ? AND DATE_FORMAT(transaction_date, '%Y-%m') IN ($placeholders)
     GROUP BY ym"
);
$cashStmt->execute(array_merge([$user['id']], $months));
$cashMap = [];
foreach ($cashStmt->fetchAll() as $row) {
    $cashMap[$row['ym']] = [
        'income' => (float)$row['income'],
        'expense' => (float)$row['expense'],
    ];
}

$cashflow = [
    'labels' => array_map(fn($m) => date('M Y', strtotime($m . '-01')), $months),
    'income' => array_map(fn($m) => $cashMap[$m]['income'] ?? 0, $months),
    'expense' => array_map(fn($m) => $cashMap[$m]['expense'] ?? 0, $months),
];

// Expense Breakdown by Category for selected month
$catStmt = $pdo->prepare(
    "SELECT COALESCE(c.name, 'Uncategorized') AS name,
            COALESCE(c.color, '#64748b') AS color,
            SUM(t.amount) AS total
     FROM transactions t
     LEFT JOIN categories c ON t.category_id = c.id
     WHERE t.user_id = ? AND t.type = 'expense' AND DATE_FORMAT(t.transaction_date, '%Y-%m') = ?
     GROUP BY c.id, c.name, c.color
     ORDER BY total DESC"
);
$catStmt->execute([$user['id'], $month]);
$catRows = $catStmt->fetchAll();

$categories = [
    'labels' => array_column($catRows, 'name'),
    'colors' => array_column($catRows, 'color'),
    'values' => array_map('floatval', array_column($catRows, 'total')),
];

echo json_encode([
    'cashflow' => $cashflow,
    'categories' => $categories,
]);
