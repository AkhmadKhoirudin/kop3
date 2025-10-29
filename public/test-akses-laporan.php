<?php
// Test akses laporan untuk admin
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../app/helpers.php';

// session_start();

// Set session sebagai admin untuk testing
$_SESSION['user_id'] = 1;
$_SESSION['username'] = 'admin';
$_SESSION['role'] = 'admin';

echo "<!DOCTYPE html>";
echo "<html lang='id'>";
echo "<head>";
echo "<meta charset='utf-8'>";
echo "<meta name='viewport' content='width=device-width, initial-scale=1'>";
echo "<title>Test Akses Laporan - Admin</title>";
echo "<link href='https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css' rel='stylesheet'>";
echo "</head>";
echo "<body class='p-4'>";

echo "<div class='container'>";
echo "<h1 class='mb-4'>Test Akses Laporan untuk Admin</h1>";

// Test 1: Cek session
echo "<div class='card mb-3'>";
echo "<div class='card-header bg-primary text-white'>";
echo "<h5>1. Status Session</h5>";
echo "</div>";
echo "<div class='card-body'>";

echo "<p><strong>isLoggedIn():</strong> " . (isLoggedIn() ? "✅ Ya" : "❌ Tidak") . "</p>";
echo "<p><strong>Session user_id:</strong> " . ($_SESSION['user_id'] ?? 'Kosong') . "</p>";
echo "<p><strong>Session username:</strong> " . ($_SESSION['username'] ?? 'Kosong') . "</p>";
echo "<p><strong>Session role:</strong> " . ($_SESSION['role'] ?? 'Kosong') . "</p>";

echo "</div>";
echo "</div>";

// Test 2: Cek role admin
echo "<div class='card mb-3'>";
echo "<div class='card-header bg-info text-white'>";
echo "<h5>2. Cek Role Admin</h5>";
echo "</div>";
echo "<div class='card-body'>";

echo "<p><strong>isAdmin():</strong> " . (isAdmin() ? "✅ Ya" : "❌ Tidak") . "</p>";
echo "<p><strong>hasRole('admin'):</strong> " . (hasRole('admin') ? "✅ Ya" : "❌ Tidak") . "</p>";
echo "<p><strong>hasRole(['admin', 'staff', 'member']):</strong> " . (hasRole(['admin', 'staff', 'member']) ? "✅ Ya" : "❌ Tidak") . "</p>";

echo "</div>";
echo "</div>";

// Test 3: Cek konstanta
echo "<div class='card mb-3'>";
echo "<div class='card-header bg-warning text-dark'>";
echo "<h5>3. Cek Konstanta</h5>";
echo "</div>";
echo "<div class='card-body'>";

echo "<p><strong>CSRF_TOKEN_NAME:</strong> " . (defined('CSRF_TOKEN_NAME') ? CSRF_TOKEN_NAME : "❌ Tidak terdefinisi") . "</p>";
echo "<p><strong>APP_NAME:</strong> " . (defined('APP_NAME') ? APP_NAME : "❌ Tidak terdefinisi") . "</p>";

echo "</div>";
echo "</div>";

// Test 4: Cek kondisi yang digunakan di laporan
echo "<div class='card mb-3'>";
echo "<div class='card-header bg-success text-white'>";
echo "<h5>4. Kondisi Akses Laporan</h5>";
echo "</div>";
echo "<div class='card-body'>";

$kondisi1 = !isLoggedIn();
$kondisi2 = !hasRole(['admin', 'staff', 'member']);

echo "<p><strong>!isLoggedIn():</strong> " . ($kondisi1 ? "❌ True (akan redirect)" : "✅ False (boleh akses)") . "</p>";
echo "<p><strong>!hasRole(['admin', 'staff', 'member']):</strong> " . ($kondisi2 ? "❌ True (akan redirect)" : "✅ False (boleh akses)") . "</p>";

if ($kondisi1 || $kondisi2) {
    echo "<div class='alert alert-danger'>";
    echo "⚠️ User TIDAK akan bisa akses laporan!";
    echo "</div>";
} else {
    echo "<div class='alert alert-success'>";
    echo "✅ User BOLEH akses laporan!";
    echo "</div>";
}

echo "</div>";
echo "</div>";

// Test 5: Link ke laporan
echo "<div class='card mb-3'>";
echo "<div class='card-header bg-secondary text-white'>";
echo "<h5>5. Link Test Akses Laporan</h5>";
echo "</div>";
echo "<div class='card-body'>";

echo "<div class='d-grid gap-2'>";
echo "<a href='laporan-dashboard.php' class='btn btn-primary'>Test Laporan Dashboard</a>";
echo "<a href='laporan-transaksi.php' class='btn btn-info'>Test Laporan Transaksi</a>";
echo "<a href='laporan-simpanan.php' class='btn btn-success'>Test Laporan Simpanan</a>";
echo "<a href='laporan-pembiayaan.php' class='btn btn-warning'>Test Laporan Pembiayaan</a>";
echo "</div>";

echo "</div>";
echo "</div>";

// Test 6: Debug info
echo "<div class='card mb-3'>";
echo "<div class='card-header bg-dark text-white'>";
echo "<h5>6. Debug Info</h5>";
echo "</div>";
echo "<div class='card-body'>";

echo "<p><strong>Session ID:</strong> " . session_id() . "</p>";
echo "<p><strong>Session Name:</strong> " . session_name() . "</p>";
echo "<p><strong>Session Status:</strong> " . session_status() . "</p>";

echo "</div>";
echo "</div>";

echo "</div>"; // container

echo "<script src='https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js'></script>";
echo "</body>";
echo "</html>";
?>