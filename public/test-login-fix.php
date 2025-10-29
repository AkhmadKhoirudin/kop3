<?php
// Force session configuration
ini_set('session.use_cookies', 1);
ini_set('session.use_only_cookies', 1);
ini_set('session.use_trans_sid', 0);
ini_set('session.cookie_lifetime', 86400);
ini_set('session.gc_maxlifetime', 86400);
ini_set('session.cookie_path', '/');
ini_set('session.cookie_domain', '');
ini_set('session.cookie_secure', 0);
ini_set('session.cookie_httponly', 1);

// Hapus session lama
if (session_status() === PHP_SESSION_ACTIVE) {
    session_destroy();
}

// Start new session
session_name('kspps_pma_session');
// session_start();

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../app/helpers.php';

// Force login as admin
$_SESSION['user_id'] = 1;
$_SESSION['username'] = 'admin';
$_SESSION['role'] = 'admin';

echo "<h2>Force Login Admin</h2>";
echo "<p>Session telah dipaksa untuk login sebagai admin:</p>";
echo "<ul>";
echo "<li>User ID: " . $_SESSION['user_id'] . "</li>";
echo "<li>Username: " . $_SESSION['username'] . "</li>";
echo "<li>Role: " . $_SESSION['role'] . "</li>";
echo "</ul>";

echo "<h3>Test Functions:</h3>";
echo "<ul>";
echo "<li>isLoggedIn(): " . (isLoggedIn() ? "✅ YES" : "❌ NO") . "</li>";
echo "<li>isAdmin(): " . (isAdmin() ? "✅ YES" : "❌ NO") . "</li>";
echo "<li>hasRole(['admin']): " . (hasRole(['admin']) ? "✅ YES" : "❌ NO") . "</li>";
echo "</ul>";

echo "<p><a href='users-list.php' class='btn btn-primary'>Test Users List</a></p>";
echo "<p><a href='users-tambah.php' class='btn btn-success'>Test Tambah User</a></p>";
echo "<p><a href='dashboard.php' class='btn btn-secondary'>Go to Dashboard</a></p>";
?>