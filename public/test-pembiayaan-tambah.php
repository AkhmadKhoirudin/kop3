<?php
// Skrip test untuk menguji pembiayaan-tambah.php tanpa login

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

// Include pembiayaan-tambah.php
ob_start();
require_once 'pembiayaan-tambah.php';
$output = ob_get_clean();

// Cek hasil
if (strpos($output, 'SQLSTATE[HY093]') !== false) {
    echo "❌ ERROR: SQLSTATE[HY093] masih terjadi!\n";
    echo "Output: " . $output . "\n";
} elseif (strpos($output, 'Pembiayaan berhasil dibuat') !== false) {
    echo "✅ SUKSES: Pembiayaan berhasil dibuat!\n";
} elseif (isset($error)) {
    echo "⚠️  ERROR LAIN: " . $error . "\n";
} else {
    echo "ℹ️  INFO: Form berhasil dimuat tanpa error SQLSTATE[HY093]\n";
    echo "Output: " . substr($output, 0, 500) . "...\n";
}
?>