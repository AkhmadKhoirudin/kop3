<?php
// Test script untuk mengecek users-list.php sebagai admin
// session_start();
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../app/helpers.php';

// Simulasikan login sebagai admin
$_SESSION['user_id'] = 1;
$_SESSION['username'] = 'admin';
$_SESSION['role'] = 'admin';

echo "<!DOCTYPE html>";
echo "<html>";
echo "<head>";
echo "<title>Test Users List</title>";
echo "<link href='https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css' rel='stylesheet'>";
echo "</head>";
echo "<body>";
echo "<div class='container mt-5'>";

echo "<h2>Test Manajemen User</h2>";
echo "<p>Session saat ini:</p>";
echo "<ul>";
echo "<li>User ID: " . $_SESSION['user_id'] . "</li>";
echo "<li>Username: " . $_SESSION['username'] . "</li>";
echo "<li>Role: " . $_SESSION['role'] . "</li>";
echo "</ul>";

// Test fungsi isLoggedIn dan hasRole
echo "<h4>Test Fungsi Autentikasi:</h4>";
echo "<ul>";
echo "<li>isLoggedIn(): " . (isLoggedIn() ? "✅ True" : "❌ False") . "</li>";
echo "<li>isAdmin(): " . (isAdmin() ? "✅ True" : "❌ False") . "</li>";
echo "<li>hasRole(['admin']): " . (hasRole(['admin']) ? "✅ True" : "❌ False") . "</li>";
echo "<li>hasRole(['admin', 'staff']): " . (hasRole(['admin', 'staff']) ? "✅ True" : "❌ False") . "</li>";
echo "</ul>";

// Test link menuju users-list.php
echo "<h4>Test Link Menu Manajemen User:</h4>";
echo "<p>Klik link di bawah ini untuk menguji apakah menu Manajemen User berfungsi:</p>";
echo "<a href='users-list.php' class='btn btn-primary'>Buka Manajemen User</a>";

echo "<hr>";

// Test langsung include users-list.php
echo "<h4>Test Langsung Users List:</h4>";
echo "<p>Ini adalah hasil langsung dari users-list.php:</p>";

// Include users-list.php untuk test
ob_start();
include 'users-list.php';
$content = ob_get_clean();

// Tampilkan hasilnya
echo $content;

echo "</div>";
echo "</body>";
echo "</html>";
?>