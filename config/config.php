<?php
// ============================================================
// config/config.php
// App-wide settings: session, app name, URLs, and database info.
// ============================================================

// Start the PHP session so login and shopping cart data work across pages
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Store name, tagline, and currency used across all pages
define('APP_NAME', 'Kopibara');
define('APP_TAGLINE', 'Sip. Relax. Repeat.');
define('KB_KB_CURRENCY_SYMBOL', '₱');

// ------------------------------------------------------------
// Auto-detect BASE_URL (the root folder of this project)
// Example: if the site runs at http://localhost/Project-Kopibara/,
// BASE_URL becomes "/Project-Kopibara".
// ------------------------------------------------------------
$currentDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
$subfolders = ['/pages/customer', '/pages/admin', '/pages/kiosk', '/api', '/includes', '/components'];

foreach ($subfolders as $folder) {
    $folderLen = strlen($folder);
    if (substr($currentDir, -$folderLen) === $folder) {
        $currentDir = substr($currentDir, 0, -$folderLen);
        break;
    }
}

if ($currentDir === '/') {
    $currentDir = '';
}

define('BASE_URL', rtrim($currentDir, '/'));
define('CUSTOMER_URL', BASE_URL . '/pages/customer');
define('ADMIN_URL', BASE_URL . '/pages/admin');

// ------------------------------------------------------------
// MySQL Database Settings (XAMPP defaults)
// Edit these if your MySQL username, password, or DB name changes.
// ------------------------------------------------------------
define('DB_HOST', 'localhost');
define('DB_NAME', 'kopibara_db');
define('DB_USER', 'root');
define('DB_PASS', '');

// Café contact details shown on the Home page and Footer
define('CAFE_ADDRESS', '123 Brew Street, Café City');
define('CAFE_EMAIL', 'hello@kopibara.ph');
define('CAFE_PHONE', '+63 917 123 4567');