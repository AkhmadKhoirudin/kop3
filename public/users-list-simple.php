<?php
// Debug session untuk users-list
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1>Debug Users List</h1>";
echo "<h2>Session Status:</h2>";
echo "<pre>";
echo "Session Status: " . session_status() . "\n";
echo "Session ID: " . session_id() . "\n";
echo "Session Name: " . session_name() . "\n";
echo "</pre>";

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

echo "<h2>Session Data:</h2>";
echo "<pre>";
print_r($_SESSION);
echo "</pre>";

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../app/helpers.php';

echo "<h2>Autentikasi Test:</h2>";
echo "<ul>";
echo "<li>isLoggedIn(): " . (isLoggedIn() ? "✅ True" : "❌ False") . "</li>";
echo "<li>isAdmin(): " . (isAdmin() ? "✅ True" : "❌ False") . "</li>";
echo "<li>hasRole(['admin']): " . (hasRole(['admin']) ? "✅ True" : "❌ False") . "</li>";
echo "</ul>";

// Cek kondisi
if (!isLoggedIn() || !hasRole(['admin'])) {
    echo "<div class='alert alert-danger'>AKSES DITOLAK - akan redirect ke dashboard</div>";
    echo "<p><a href='test-login-fix.php'>Login sebagai admin</a></p>";
    echo "<p><a href='dashboard.php'>Ke Dashboard</a></p>";
} else {
    echo "<div class='alert alert-success'>AKSES DITERIMA - User adalah admin!</div>";
    echo "<p><a href='users-list.php'>Ke Users List (yang sebenarnya)</a></p>";
}

echo "<hr>";
echo "<p><small>Debug selesai</small></p>";
?>