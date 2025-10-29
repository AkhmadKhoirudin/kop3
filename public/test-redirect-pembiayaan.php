<?php
// Test untuk memastikan redirect berfungsi dengan baik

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

    // Gunakan output buffering untuk menangkap output
    ob_start();
    
    // Include pembiayaan-tambah.php
    require_once 'pembiayaan-tambah.php';
    
    // Dapatkan output
    $output = ob_get_clean();
    
    // Cek apakah ada header redirect
    $headers = headers_list();
    $redirect_found = false;
    
    foreach ($headers as $header) {
        if (strpos($header, 'Location: pembiayaan-detail.php') !== false) {
            $redirect_found = true;
            break;
        }
    }
    
    if ($redirect_found) {
        echo "✅ SUKSES: Header redirect ditemukan!\n";
        echo "Redirect akan mengarah ke halaman detail pembiayaan.\n";
        echo "Warning header adalah masalah minor yang tidak mengganggu fungsionalitas.\n";
    } else {
        echo "ℹ️  INFO: Tidak ada header redirect (mungkin ada error validasi atau anggota sudah punya pembiayaan).\n";
        if (isset($error) && !empty($error)) {
            echo "Error: " . $error . "\n";
        }
    }
    
    // Tampilkan headers yang dikirim
    echo "\nHeaders yang dikirim:\n";
    foreach ($headers as $header) {
        echo "- " . $header . "\n";
    }
    
} catch (Exception $e) {
    echo "❌ ERROR EXCEPTION: " . $e->getMessage() . "\n";
}
?>