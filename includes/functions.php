<?php

function e(?string $str): string {
    return htmlspecialchars((string)$str, ENT_QUOTES, 'UTF-8');
}

function format_money(float $amount, string $currency = DEFAULT_CURRENCY): string {
    $prefix = $amount < 0 ? '-' : '';
    return $prefix . $currency . number_format(abs($amount), 2);
}

function valid_month(?string $month): string {
    if ($month && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month)) {
        return $month;
    }
    return date('Y-m');
}

function seed_default_categories(PDO $pdo, int $userId): void {
    $defaults = [
        ['Salary',        'income',  '#10b981'],
        ['Freelance',     'income',  '#06b6d4'],
        ['Allowance',     'income',  '#3b82f6'],
        ['Investments',   'income',  '#8b5cf6'],
        ['Other Income',  'income',  '#14b8a6'],
        ['Food & Dining', 'expense', '#f97316'],
        ['Transport',     'expense', '#eab308'],
        ['Rent & Bills',  'expense', '#ef4444'],
        ['Shopping',      'expense', '#ec4899'],
        ['Subscriptions', 'expense', '#a855f7'],
        ['Entertainment', 'expense', '#6366f1'],
        ['Health',        'expense', '#22c55e'],
        ['Education',     'expense', '#0ea5e9'],
        ['Other Expense', 'expense', '#64748b'],
    ];

    $stmt = $pdo->prepare(
        'INSERT IGNORE INTO categories (user_id, name, type, color) VALUES (?, ?, ?, ?)'
    );
    foreach ($defaults as [$name, $type, $color]) {
        $stmt->execute([$userId, $name, $type, $color]);
    }
}

function get_user_categories(PDO $pdo, int $userId, ?string $type = null): array {
    if ($type) {
        $stmt = $pdo->prepare(
            'SELECT * FROM categories WHERE user_id = ? AND type = ? ORDER BY name ASC'
        );
        $stmt->execute([$userId, $type]);
    } else {
        $stmt = $pdo->prepare(
            'SELECT * FROM categories WHERE user_id = ? ORDER BY type ASC, name ASC'
        );
        $stmt->execute([$userId]);
    }
    return $stmt->fetchAll();
}

function payment_methods(): array {
    return ['UPI', 'Debit Card', 'Credit Card', 'Cash', 'Bank Transfer', 'Wallet'];
}
