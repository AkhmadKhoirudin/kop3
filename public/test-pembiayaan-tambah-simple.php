<?php
// Test sederhana untuk mengecek apakah SQLSTATE[HY093] sudah terpecahkan

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../app/helpers.php';

// Bypass login untuk test
$_SESSION['user_id'] = 1;
$_SESSION['username'] = 'admin';
$_SESSION['role'] = 'admin';

// Set data test
$test_data = [
    'anggota_id' => 1,
    'produk_pembiayaan_id' => 1,
    'jumlah_pembiayaan' => 5000000,
    'jangka_waktu' => 12,
    'suku_bunga' => 12.0,
    'tanggal_realisasi' => date('Y-m-d'),
    'tujuan_pembiayaan' => 'Test pembiayaan untuk usaha',
    'jaminan' => 'BPKB Motor',
    'csrf_token' => generateCsrfToken()
];

// Simulasi POST request
$_SERVER['REQUEST_METHOD'] = 'POST';
$_POST = $test_data;

// Capture error
$error_found = false;
$error_message = '';

// Set error handler untuk menangkap error
set_error_handler(function($errno, $errstr, $errfile, $errline) {
    global $error_found, $error_message;
    if (strpos($errstr, 'SQLSTATE[HY093]') !== false) {
        $error_found = true;
        $error_message = $errstr;
    }
    return true;
});

// Include pembiayaan-tambah.php
ob_start();
require_once 'pembiayaan-tambah.php';
$output = ob_get_clean();

// Cek hasil
if ($error_found) {
    echo "❌ ERROR: SQLSTATE[HY093] masih terjadi!\n";
    echo "Error: " . $error_message . "\n";
} elseif (strpos($output, 'SQLSTATE[HY093]') !== false) {
    echo "❌ ERROR: SQLSTATE[HY093] ditemukan di output!\n";
} elseif (isset($error) && !empty($error)) {
    echo "⚠️  ERROR LAIN: " . $error . "\n";
} else {
    echo "✅ SUKSES: Tidak ada error SQLSTATE[HY093]!\n";
    echo "Form pembiayaan berhasil dimuat tanpa error parameter.\n";
}

// Reset error handler
restore_error_handler();
?>