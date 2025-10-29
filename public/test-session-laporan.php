<?php
// Test session dan konstanta untuk laporan
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<!DOCTYPE html>";
echo "<html lang='id'>";
echo "<head>";
echo "<meta charset='utf-8'>";
echo "<title>Test Session Laporan</title>";
echo "</head>";
echo "<body style='font-family: Arial, sans-serif; padding: 20px;'>";

echo "<h1>Test Session untuk Laporan</h1>";

// Test 1: Cek urutan loading
echo "<h2>1. Urutan Loading File</h2>";

try {
    echo "<p>Loading config.php...</p>";
    require_once __DIR__ . '/../config/config.php';
    echo "<p style='color: green;'>✅ Config loaded</p>";
    
    echo "<p>Loading helpers.php...</p>";
    require_once __DIR__ . '/../app/helpers.php';
    echo "<p style='color: green;'>✅ Helpers loaded</p>";
    
    echo "<p>Starting session...</p>";
// session_start();
    echo "<p style='color: green;'>✅ Session started</p>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Error: " . $e->getMessage() . "</p>";
}

// Test 2: Cek konstanta
echo "<h2>2. Konstanta yang Tersedia</h2>";

$defined_constants = get_defined_constants(true);
if (isset($defined_constants['user'])) {
    echo "<pre style='background: #f4f4f4; padding: 10px;'>";
    print_r($defined_constants['user']);
    echo "</pre>";
} else {
    echo "<p style='color: orange;'>⚠️ Tidak ada konstanta user yang terdefinisi</p>";
}

// Test 3: Cek session
echo "<h2>3. Session Status</h2>";

echo "<p>Session status: " . session_status() . "</p>";
echo "<p>Session name: " . session_name() . "</p>";
echo "<p>Session ID: " . session_id() . "</p>";

// Test 4: Set session test
echo "<h2>4. Set Session Test</h2>";

$_SESSION['test_user'] = 'admin';
$_SESSION['test_role'] = 'admin';

echo "<p>Session test_user: " . ($_SESSION['test_user'] ?? 'Kosong') . "</p>";
echo "<p>Session test_role: " . ($_SESSION['test_role'] ?? 'Kosong') . "</p>";

// Test 5: Cek fungsi
echo "<h2>5. Test Fungsi Helper</h2>";

if (function_exists('isLoggedIn')) {
    echo "<p>isLoggedIn(): " . (isLoggedIn() ? "✅ True" : "❌ False") . "</p>";
} else {
    echo "<p style='color: red;'>❌ Function isLoggedIn tidak tersedia</p>";
}

if (function_exists('hasRole')) {
    echo "<p>hasRole(['admin']): " . (hasRole(['admin']) ? "✅ True" : "❌ False") . "</p>";
    echo "<p>hasRole(['member']): " . (hasRole(['member']) ? "✅ True" : "❌ False") . "</p>";
} else {
    echo "<p style='color: red;'>❌ Function hasRole tidak tersedia</p>";
}

// Test 6: Simulasi kondisi laporan
echo "<h2>6. Simulasi Kondisi Laporan</h2>";

$kondisi_akses = !isLoggedIn() || !hasRole(['admin', 'staff', 'member']);
echo "<p>Kondisi akses laporan: " . ($kondisi_akses ? "❌ Akses DITOLAK" : "✅ Akses DITERIMA") . "</p>";

if ($kondisi_akses) {
    echo "<div style='background: #ffe6e6; border: 1px solid #f00; padding: 10px; margin: 10px 0;'>";
    echo "<p style='color: red;'><strong>User akan di-redirect ke dashboard.php</strong></p>";
    echo "</div>";
}

// Test 7: Cek error terakhir
echo "<h2>7. Error Terakhir</h2>";

$error = error_get_last();
if ($error) {
    echo "<div style='background: #ffe6e6; border: 1px solid #f00; padding: 10px;'>";
    echo "<p><strong>Type:</strong> " . $error['type'] . "</p>";
    echo "<p><strong>Message:</strong> " . $error['message'] . "</p>";
    echo "<p><strong>File:</strong> " . $error['file'] . "</p>";
    echo "<p><strong>Line:</strong> " . $error['line'] . "</p>";
    echo "</div>";
} else {
    echo "<p style='color: green;'>✅ Tidak ada error terakhir</p>";
}

echo "</body>";
echo "</html>";
?>