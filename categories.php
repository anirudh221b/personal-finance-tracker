<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

$user = require_auth();
$pdo = get_db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'add_category') {
        $name = trim($_POST['name'] ?? '');
        $type = ($_POST['type'] ?? 'expense') === 'income' ? 'income' : 'expense';
        $color = preg_match('/^#[0-9a-fA-F]{6}$/', $_POST['color'] ?? '') ? $_POST['color'] : '#6366f1';

        if ($name === '') {
            set_flash('error', 'Category name cannot be empty.');
        } else {
            try {
                $stmt = $pdo->prepare('INSERT INTO categories (user_id, name, type, color) VALUES (?, ?, ?, ?)');
                $stmt->execute([$user['id'], $name, $type, $color]);
                set_flash('success', 'Category added.');
            } catch (PDOException $e) {
                set_flash('error', 'That category already exists.');
            }
        }
        header('Location: categories.php');
        exit;
    }

    if ($action === 'delete_category') {
        $id = (int)($_POST['id'] ?? 0);
        $stmt = $pdo->prepare('DELETE FROM categories WHERE id = ? AND user_id = ?');
        $stmt->execute([$id, $user['id']]);
        set_flash('success', 'Category deleted. Existing transactions were kept as Uncategorized.');
        header('Location: categories.php');
        exit;
    }
}

$stmt = $pdo->prepare(
    'SELECT c.*, COUNT(t.id) AS tx_count
     FROM categories c
     LEFT JOIN transactions t ON t.category_id = c.id
     WHERE c.user_id = ?
     GROUP BY c.id
     ORDER BY c.type ASC, c.name ASC'
);
$stmt->execute([$user['id']]);
$categories = $stmt->fetchAll();

$pageTitle = 'Categories';
$activeNav = 'categories';
require __DIR__ . '/includes/header.php';
?>
<div class="page-header">
    <div>
        <h1>Categories</h1>
        <p class="muted">Organize your income and expense streams</p>
    </div>
</div>

<section class="split-grid">
    <div class="card">
        <div class="card-header">
            <h2>Your Categories</h2>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Type</th>
                        <th class="text-right">Transactions</th>
                        <th class="text-right">Action</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($categories as $cat): ?>
                    <tr>
                        <td>
                            <span class="pill" style="--pill-color: <?= e($cat['color']) ?>">
                                <?= e($cat['name']) ?>
                            </span>
                        </td>
                        <td class="muted"><?= e(ucfirst($cat['type'])) ?></td>
                        <td class="text-right muted"><?= (int)$cat['tx_count'] ?></td>
                        <td class="text-right">
                            <form method="POST" class="inline-form" onsubmit="return confirm('Delete this category?')">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="delete_category">
                                <input type="hidden" name="id" value="<?= (int)$cat['id'] ?>">
                                <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h2>New Category</h2>
        </div>
        <form method="POST" class="stack">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="add_category">
            <label class="field">
                <span>Name</span>
                <input type="text" name="name" maxlength="80" required placeholder="e.g., Gym, Side Project">
            </label>
            <label class="field">
                <span>Type</span>
                <select name="type">
                    <option value="expense">Expense</option>
                    <option value="income">Income</option>
                </select>
            </label>
            <label class="field">
                <span>Badge Color</span>
                <input type="color" name="color" value="#6366f1" class="color-input">
            </label>
            <button type="submit" class="btn btn-primary">Add Category</button>
        </form>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
