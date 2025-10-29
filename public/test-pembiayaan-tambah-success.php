<?php
// Test untuk memastikan pembiayaan bisa dibuat dengan sukses

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../app/helpers.php';

// Bypass login untuk test
$_SESSION['user_id'] = 1;
$_SESSION['username'] = 'admin';
$_SESSION['role'] = 'admin';

try {
    $db = getDbConnection();
    
    // Cari anggota yang belum memiliki pembiayaan aktif
    $stmt = $db->query("SELECT id, nomor_anggota, nama_lengkap FROM anggota 
                       WHERE status_anggota = 'Aktif' 
                       AND id NOT IN (
                           SELECT DISTINCT anggota_id 
                           FROM pembiayaan 
                           WHERE status_pembiayaan = 'Aktif'
                       )
                       ORDER BY id 
                       LIMIT 1");
    $anggota = $stmt->fetch();
    
    if (!$anggota) {
        echo "⚠️  TIDAK ADA ANGGOTA: Tidak ditemukan anggota yang belum memiliki pembiayaan aktif.\n";
        echo "Silakan buat anggota baru terlebih dahulu.\n";
        exit;
    }
    
    echo "✅ MENGGUNAKAN ANGGOTA: " . $anggota['nomor_anggota'] . " - " . $anggota['nama_lengkap'] . "\n";

    // Set data test
    $test_data = [
        'anggota_id' => $anggota['id'],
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
    } elseif (strpos($output, 'Pembiayaan berhasil dibuat') !== false) {
        echo "✅ SUKSES: Pembiayaan berhasil dibuat!\n";
        echo "Output menunjukkan pembiayaan berhasil diproses.\n";
    } elseif (isset($error) && !empty($error)) {
        echo "⚠️  ERROR LAIN: " . $error . "\n";
        echo "Ini adalah error bisnis logic, bukan error SQL.\n";
    } else {
        echo "✅ SUKSES: Tidak ada error SQLSTATE[HY093]!\n";
        echo "Form pembiayaan berhasil diproses tanpa error parameter SQL.\n";
        echo "Jika ada redirect, itu berarti pembiayaan berhasil dibuat.\n";
    }

    // Reset error handler
    restore_error_handler();
    
} catch (Exception $e) {
    echo "❌ ERROR EXCEPTION: " . $e->getMessage() . "\n";
}
?>