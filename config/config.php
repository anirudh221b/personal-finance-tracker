<?php
// Application Configuration
define('APP_NAME', 'FinPulse');
define('DEFAULT_CURRENCY', '₹');
define('APP_TIMEZONE', 'Asia/Kolkata');

// Database Credentials — update these to match your existing MySQL database
define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3306');
define('DB_NAME', 'finance'); // Change to your existing DB name
define('DB_USER', 'ani');            // Change to your MySQL username
define('DB_PASS', 'ani');                // Change to your MySQL password

date_default_timezone_set(APP_TIMEZONE);
