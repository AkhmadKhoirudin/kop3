<?php
// Load environment variables
if (file_exists(__DIR__ . '/../.env')) {
    $lines = file(__DIR__ . '/../.env', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (strpos($line, '#') === 0) continue;
        if (strpos($line, '=') !== false) {
            list($key, $value) = explode('=', $line, 2);
            $_ENV[trim($key)] = trim($value);
        }
    }
}

// Database configuration
define('DB_HOST', $_ENV['DB_HOST'] ?? 'localhost');
define('DB_NAME', $_ENV['DB_NAME'] ?? 'kspps_pma');
define('DB_USER', $_ENV['DB_USER'] ?? 'root');
define('DB_PASSWORD', $_ENV['DB_PASSWORD'] ?? '');
define('DB_PORT', $_ENV['DB_PORT'] ?? '3306');

// Application configuration
define('APP_NAME', $_ENV['APP_NAME'] ?? 'KSPPS Perambabulan Makmur Abadi');
define('APP_URL', $_ENV['APP_URL'] ?? 'http://localhost/kop3');
define('APP_ENV', $_ENV['APP_ENV'] ?? 'development');
define('APP_DEBUG', $_ENV['APP_DEBUG'] ?? 'true');

// Email configuration
define('MAIL_HOST', $_ENV['MAIL_HOST'] ?? 'smtp.gmail.com');
define('MAIL_PORT', $_ENV['MAIL_PORT'] ?? '587');
define('MAIL_USERNAME', $_ENV['MAIL_USERNAME'] ?? '');
define('MAIL_PASSWORD', $_ENV['MAIL_PASSWORD'] ?? '');
define('MAIL_ENCRYPTION', $_ENV['MAIL_ENCRYPTION'] ?? 'tls');
define('MAIL_FROM_ADDRESS', $_ENV['MAIL_FROM_ADDRESS'] ?? 'noreply@ksppspma.com');
define('MAIL_FROM_NAME', $_ENV['MAIL_FROM_NAME'] ?? 'KSPPS PMA');

// Security configuration
define('CSRF_TOKEN_NAME', $_ENV['CSRF_TOKEN_NAME'] ?? 'csrf_token');
define('SESSION_NAME', $_ENV['SESSION_NAME'] ?? 'kspps_pma_session');

// Financial settings
define('ADMIN_FEE_MONTHLY', $_ENV['ADMIN_FEE_MONTHLY'] ?? 1000);
define('INFAK_PERCENTAGE', $_ENV['INFAK_PERCENTAGE'] ?? 2);
define('TAX_PERCENTAGE', $_ENV['TAX_PERCENTAGE'] ?? 10);
define('TAX_THRESHOLD', $_ENV['TAX_THRESHOLD'] ?? 240000);
define('PENALTY_PERCENTAGE', $_ENV['PENALTY_PERCENTAGE'] ?? 0.5);
define('ACCOUNT_CLOSURE_BALANCE', $_ENV['ACCOUNT_CLOSURE_BALANCE'] ?? 20000);
define('ACCOUNT_CLOSURE_MONTHS', $_ENV['ACCOUNT_CLOSURE_MONTHS'] ?? 6);
define('STATEMENT_FEE', $_ENV['STATEMENT_FEE'] ?? 1000);

// Error reporting
if (APP_DEBUG === 'true') {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
}

// Timezone configuration
date_default_timezone_set('Asia/Jakarta');

// Include session handler
require_once __DIR__ . '/../app/session-handler.php';

// Database connection function
function getDbConnection() {
    try {
        $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";port=" . DB_PORT . ";charset=utf8mb4";
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ];
        return new PDO($dsn, DB_USER, DB_PASSWORD, $options);
    } catch (PDOException $e) {
        die("Connection failed: " . $e->getMessage());
    }
}
?>