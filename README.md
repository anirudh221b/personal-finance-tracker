# FinPulse — Personal Finance Tracker (PHP & MySQL)

A lightweight, self-hosted personal finance tracking web app built with vanilla PHP (PDO), MySQL, and Chart.js.

## Features
- **Authentication**: Register, login, logout, hashed passwords (`password_hash`), and CSRF protection on all forms.
- **Dashboard**: Monthly income, expenses, net balance, savings rate, 6-month cashflow bar chart, category doughnut chart, budget watchlist, and quick-add modal.
- **Transactions**: Full CRUD (add, edit, delete), search, filter by month/type/category, and CSV export.
- **Budgets**: Set monthly spending limits per expense category with real-time progress bars and over-budget alerts.
- **Categories**: Pre-seeded income & expense categories on signup, plus custom categories with color badges.
- **Settings**: Change display name, preferred currency (`₹`, `$`, `€`, `£`, `¥`), and password.

## Quick Setup (Using Your Existing MySQL Database)

1. **Extract the zip** into your web root (e.g. `htdocs/finance-tracker` for XAMPP, `www/finance-tracker` for WAMP/Laragon, or run PHP's built-in server).
2. **Import the schema** into your existing MySQL database:
   - Via phpMyAdmin: select your database → **Import** → choose `database/schema.sql`.
   - Or via CLI:
     ```bash
     mysql -u your_user -p your_database_name < database/schema.sql
     ```
3. **Configure credentials** in `config/config.php`:
   ```php
   define('DB_HOST', '127.0.0.1');
   define('DB_PORT', '3306');
   define('DB_NAME', 'your_existing_db_name');
   define('DB_USER', 'your_mysql_user');
   define('DB_PASS', 'your_mysql_password');
   ```
4. **Run the app**:
   - Open `http://localhost/finance-tracker/` in your browser, or run:
     ```bash
     php -S localhost:8000
     ```
     and visit `http://localhost:8000`.
5. **Create an account** via `register.php` — default categories will be seeded automatically.
