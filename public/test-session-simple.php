<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../app/helpers.php';

echo "<h1>Test Session</h1>";
echo "<h2>Session Data:</h2>";
echo "<pre>";
print_r($_SESSION);
echo "</pre>";

echo "<h2>Autentikasi Test:</h2>";
echo "<ul>";
echo "<li>isLoggedIn(): " . (isLoggedIn() ? "✅ True" : "❌ False") . "</li>";
echo "<li>isAdmin(): " . (isAdmin() ? "✅ True" : "❌ False") . "</li>";
echo "<li>hasRole(['admin']): " . (hasRole(['admin']) ? "✅ True" : "❌ False") . "</li>";
echo "</ul>";

if (!isLoggedIn()) {
    echo "<p><a href='test-login-fix.php'>Login sebagai admin</a></p>";
} else {
    echo "<p><a href='users-list.php'>Test Manajemen User</a></p>";
}
?>