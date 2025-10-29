<?php
// Skrip test untuk debug error SQLSTATE[HY093]

error_reporting(E_ALL);
ini_set('display_errors', 1);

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

echo "=== DEBUG PEMBIAYAN TAMBAH ===\n";
echo "Data yang akan dikirim:\n";
print_r($test_data);
echo "\n";

// Cek data anggota dan produk
try {
    $db = getDbConnection();
    
    // Cek anggota
    $stmt = $db->query("SELECT id, nomor_anggota, nama_lengkap FROM anggota WHERE status_anggota = 'Aktif' ORDER BY nama_lengkap");
    $anggota = $stmt->fetchAll();
    echo "Jumlah anggota: " . count($anggota) . "\n";
    
    // Cek produk
    $stmt = $db->query("SELECT id, kode_produk, nama_produk, margin_pertahun, minimal_pembiayaan, maksimal_pembiayaan, jangka_waktu FROM produk_pembiayaan WHERE is_active = 1 ORDER BY nama_produk");
    $produk = $stmt->fetchAll();
    echo "Jumlah produk: " . count($produk) . "\n";
    
} catch (Exception $e) {
    echo "Error saat cek data: " . $e->getMessage() . "\n";
}

echo "\n=== MENJALANKAN PEMBIAYAN-TAMBAH.PHP ===\n";

// Include pembiayaan-tambah.php dengan output buffering
ob_start();
try {
    require_once 'pembiayaan-tambah.php';
    $output = ob_get_clean();
    
    if (strpos($output, 'SQLSTATE[HY093]') !== false) {
        echo "❌ ERROR: SQLSTATE[HY093] terdeteksi!\n";
        
        // Coba extract error message
        if (preg_match('/SQLSTATE\[HY093\]:[^<]+/', $output, $matches)) {
            echo "Detail error: " . $matches[0] . "\n";
        }
    } else {
        echo "✅ Tidak ada error SQLSTATE[HY093] dalam output\n";
    }
    
} catch (Exception $e) {
    ob_end_clean();
    echo "❌ EXCEPTION: " . $e->getMessage() . "\n";
    echo "Stack trace:\n" . $e->getTraceAsString() . "\n";
}

echo "\n=== SELESAI ===\n";
?>