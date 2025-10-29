<?php
if (session_status() === PHP_SESSION_NONE) {
// session_start();
}
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../app/helpers.php';

echo "<!DOCTYPE html>";
echo "<html>";
echo "<head>";
echo "<title>Debug Session</title>";
echo "<link href='https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css' rel='stylesheet'>";
echo "</head>";
echo "<body>";
echo "<div class='container mt-5'>";

echo "<h2>Debug Session</h2>";
echo "<p>Waktu: " . date('Y-m-d H:i:s') . "</p>";

echo "<h4>Session Data:</h4>";
echo "<pre>";
print_r($_SESSION);
echo "</pre>";

echo "<h4>Test Fungsi Autentikasi:</h4>";
echo "<ul>";
echo "<li>isLoggedIn(): " . (isLoggedIn() ? "✅ True" : "❌ False") . "</li>";
echo "<li>isAdmin(): " . (isAdmin() ? "✅ True" : "❌ False") . "</li>";
echo "<li>hasRole(['admin']): " . (hasRole(['admin']) ? "✅ True" : "❌ False") . "</li>";
echo "<li>hasRole(['admin', 'staff']): " . (hasRole(['admin', 'staff']) ? "✅ True" : "❌ False") . "</li>";
echo "</ul>";

echo "<h4>Test Users List Access:</h4>";
echo "<p>Klik tombol di bawah untuk test akses ke users-list.php:</p>";
echo "<a href='users-list.php' class='btn btn-primary'>Test Users List</a>";

echo "<hr>";

echo "<h4>Direct Test Users List Content:</h4>";
echo "<p>Ini adalah hasil langsung dari users-list.php (tanpa redirect):</p>";

// Test langsung tanpa redirect
ob_start();
include 'users-list.php';
$content = ob_get_clean();

if (empty($content)) {
    echo "<div class='alert alert-warning'>Tidak ada konten yang ditampilkan (kemungkinan terjadi redirect)</div>";
} else {
    echo $content;
}

echo "</div>";
echo "</body>";
echo "</html>";
?>