<?php
// Debug laporan dengan error reporting penuh
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../app/helpers.php';

// session_start();

echo "<!DOCTYPE html>";
echo "<html lang='id'>";
echo "<head>";
echo "<meta charset='utf-8'>";
echo "<meta name='viewport' content='width=device-width, initial-scale=1'>";
echo "<title>Debug Laporan - Error Detail</title>";
echo "<link href='https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css' rel='stylesheet'>";
echo "</head>";
echo "<body class='p-4 bg-light'>";

echo "<div class='container'>";
echo "<h1 class='mb-4 text-danger'>Debug Laporan - Error Detail</h1>";

// Test 1: Coba load laporan dashboard dengan error handling
echo "<div class='card mb-4'>";
echo "<div class='card-header bg-danger text-white'>";
echo "<h5>Test Laporan Dashboard</h5>";
echo "</div>";
echo "<div class='card-body'>";

try {
    // Simulasi kondisi seperti di laporan-dashboard.php
    $_SESSION['user_id'] = 1;
    $_SESSION['username'] = 'admin';
    $_SESSION['role'] = 'admin';
    
    echo "<p><strong>Session di-set:</strong> Admin user</p>";
    
    // Cek kondisi seperti di laporan
    if (!isLoggedIn()) {
        throw new Exception("User tidak login");
    }
    
    if (!hasRole(['admin', 'staff', 'member'])) {
        throw new Exception("User tidak memiliki role yang sesuai");
    }
    
    echo "<div class='alert alert-success'>✅ Kondisi akses laporan TERPENUHI</div>";
    
    // Coba query sederhana
    echo "<p><strong>Test Query Database:</strong></p>";
    
    $db = getDbConnection();
    $test = $db->query("SELECT 1 as test")->fetch();
    
    echo "<div class='alert alert-success'>✅ Koneksi database OK</div>";
    echo "<p>Hasil test query: " . $test['test'] . "</p>";
    
} catch (Exception $e) {
    echo "<div class='alert alert-danger'>";
    echo "❌ Error: " . $e->getMessage();
    echo "</div>";
} catch (PDOException $e) {
    echo "<div class='alert alert-danger'>";
    echo "❌ Database Error: " . $e->getMessage();
    echo "</div>";
}

echo "</div>";
echo "</div>";

// Test 2: Cek semua file laporan
echo "<div class='card mb-4'>";
echo "<div class='card-header bg-warning text-dark'>";
echo "<h5>Test File Laporan</h5>";
echo "</div>";
echo "<div class='card-body'>";

$laporan_files = [
    'laporan-dashboard.php',
    'laporan-transaksi.php', 
    'laporan-simpanan.php',
    'laporan-pembiayaan.php',
    'laporan-anggota.php',
    'laporan-jurnal.php',
    'laporan-shu.php'
];

foreach ($laporan_files as $file) {
    $filepath = __DIR__ . '/' . $file;
    if (file_exists($filepath)) {
        echo "<div class='alert alert-success mb-2'>";
        echo "✅ $file - File ada dan bisa diakses";
        
        // Cek readable
        if (is_readable($filepath)) {
            echo "<br>📖 File readable";
        } else {
            echo "<br>❌ File NOT readable";
        }
        
        echo "</div>";
    } else {
        echo "<div class='alert alert-danger mb-2'>";
        echo "❌ $file - File tidak ditemukan";
        echo "</div>";
    }
}

echo "</div>";
echo "</div>";

// Test 3: Cek session dan konstanta
echo "<div class='card mb-4'>";
echo "<div class='card-header bg-info text-white'>";
echo "<h5>Test Session & Konstanta</h5>";
echo "</div>";
echo "<div class='card-body'>";

echo "<h6>Session:</h6>";
echo "<pre class='bg-light p-2'>";
print_r($_SESSION);
echo "</pre>";

echo "<h6>Konstanta Penting:</h6>";
$constants = ['APP_NAME', 'APP_URL', 'CSRF_TOKEN_NAME', 'SESSION_NAME'];
foreach ($constants as $const) {
    if (defined($const)) {
        echo "<p>✅ $const: " . constant($const) . "</p>";
    } else {
        echo "<p>❌ $const: Tidak terdefinisi</p>";
    }
}

echo "</div>";
echo "</div>";

// Test 4: Cek fungsi helper
echo "<div class='card mb-4'>";
echo "<div class='card-header bg-secondary text-white'>";
echo "<h5>Test Fungsi Helper</h5>";
echo "</div>";
echo "<div class='card-body'>";

$functions = ['isLoggedIn', 'isAdmin', 'hasRole', 'requireLogin', 'formatRupiah', 'formatDate'];

foreach ($functions as $func) {
    if (function_exists($func)) {
        echo "<p>✅ $func() - Function tersedia</p>";
    } else {
        echo "<p>❌ $func() - Function tidak tersedia</p>";
    }
}

// Test fungsi tertentu
echo "<hr>";
echo "<p><strong>Test isLoggedIn():</strong> " . (isLoggedIn() ? "✅ True" : "❌ False") . "</p>";
echo "<p><strong>Test isAdmin():</strong> " . (isAdmin() ? "✅ True" : "❌ False") . "</p>";
echo "<p><strong>Test hasRole(['admin']):</strong> " . (hasRole(['admin']) ? "✅ True" : "❌ False") . "</p>";

echo "</div>";
echo "</div>";

// Test 5: Cek error log
echo "<div class='card mb-4'>";
echo "<div class='card-header bg-dark text-white'>";
echo "<h5>Error Log Terakhir</h5>";
echo "</div>";
echo "<div class='card-body'>";

$error_log = ini_get('error_log');
if ($error_log && file_exists($error_log)) {
    echo "<p>Error log file: $error_log</p>";
    echo "<p>File size: " . filesize($error_log) . " bytes</p>";
} else {
    echo "<p>Error log tidak tersedia atau tidak ditemukan</p>";
}

echo "</div>";
echo "</div>";

echo "</div>"; // container

echo "<script src='https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js'></script>";
echo "</body>";
echo "</html>";
?>