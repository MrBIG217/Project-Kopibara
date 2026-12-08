
<?php
// ============================================================
// config/config.php
// Main application configuration
// ============================================================

// Start PHP session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// App information
define('APP_NAME', 'Kopibara');
define('APP_TAGLINE', 'Sip. Relax. Repeat.');
define('KB_KB_CURRENCY_SYMBOL', '₱');

// Automatically detect project root URL
$currentDir = str_replace(
    '\\',
    '/',
    dirname($_SERVER['SCRIPT_NAME'] ?? '')
);

$subfolders = [
    '/pages/customer',
    '/pages/admin',
    '/pages/kiosk',
    '/api',
    '/includes',
    '/components'
];

foreach ($subfolders as $folder) {
    $folderLen = strlen($folder);

    if (substr($currentDir, -$folderLen) === $folder) {
        $currentDir = substr(
            $currentDir,
            0,
            -$folderLen
        );
        break;
    }
}

if ($currentDir === '/') {
    $currentDir = '';
}

define('BASE_URL', rtrim($currentDir, '/'));
define('CUSTOMER_URL', BASE_URL . '/pages/customer');
define('ADMIN_URL', BASE_URL . '/pages/admin');

// Café information
define('CAFE_ADDRESS', '123 Brew Street, Café City');
define('CAFE_EMAIL', 'hello@kopibara.ph');
define('CAFE_PHONE', '+63 917 123 4567');

// ============================================================
// ENVIRONMENT DATABASE CONFIGURATION
// ============================================================

// Define configuration file paths
$localConfig = __DIR__ . '/config.local.php';
$productionConfig = __DIR__ . '/config.production.php';

// Automatically detect environment
define(
    'APP_ENV',
    file_exists($localConfig) ? 'local' : 'production'
);

// Load appropriate database credentials
if (APP_ENV === 'local') {

    // Local XAMPP environment
    require_once $localConfig;

} elseif (file_exists($productionConfig)) {

    // InfinityFree production environment
    require_once $productionConfig;

} else {

    throw new RuntimeException(
        'No database configuration found. ' .
        'Create config.local.php or config.production.php.'
    );
}
