<?php
// Debug error SQLSTATE[HY093] dengan detail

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

echo "=== DEBUG ERROR SQLSTATE[HY093] ===\n";
echo "Data yang akan dikirim:\n";
print_r($test_data);
echo "\n";

// Cek data di database
try {
    $db = getDbConnection();
    
    // Cek anggota
    $stmt = $db->query("SELECT id, nomor_anggota, nama_lengkap FROM anggota WHERE status_anggota = 'Aktif' ORDER BY nama_lengkap");
    $anggota = $stmt->fetchAll();
    echo "✓ Anggota ditemukan: " . count($anggota) . "\n";
    
    // Cek produk
    $stmt = $db->query("SELECT id, kode_produk, nama_produk, margin_pertahun, minimal_pembiayaan, maksimal_pembiayaan, jangka_waktu FROM produk_pembiayaan WHERE is_active = 1 ORDER BY nama_produk");
    $produk = $stmt->fetchAll();
    echo "✓ Produk ditemukan: " . count($produk) . "\n";
    
    // Cek data produk dengan ID 1
    $produk_query = "SELECT * FROM produk_pembiayaan WHERE id = :produk_id";
    $produk_stmt = $db->prepare($produk_query);
    $produk_stmt->execute(['produk_id' => 1]);
    $produk_data = $produk_stmt->fetch();
    
    if ($produk_data) {
        echo "✓ Data produk ID 1:\n";
        print_r($produk_data);
    } else {
        echo "❌ Produk ID 1 tidak ditemukan\n";
    }
    
    echo "\n=== TEST QUERY CEK PEMBIAYAAN AKTIF ===\n";
    
    // Test query cek pembiayaan aktif
    $cek_query = "SELECT COUNT(*) as jumlah 
                 FROM pembiayaan 
                 WHERE anggota_id = :anggota_id 
                 AND status_pembiayaan = 'Aktif'";
    
    $cek_stmt = $db->prepare($cek_query);
    $cek_stmt->execute(['anggota_id' => 1]);
    $cek = $cek_stmt->fetch();
    
    echo "✓ Hasil cek pembiayaan aktif untuk anggota ID 1: " . $cek['jumlah'] . "\n";
    
    echo "\n=== TEST QUERY INSERT ===\n";
    
    // Test parameter untuk query INSERT
    $nomor_pembiayaan = "TEST123";
    $jumlah_pembiayaan = 5000000;
    $jangka_waktu = 12;
    $suku_bunga = 12.0;
    $total_bunga = $jumlah_pembiayaan * (($suku_bunga / 100) / 12) * $jangka_waktu;
    $total_pembiayaan = $jumlah_pembiayaan + $total_bunga;
    $angsuran_pokok = $jumlah_pembiayaan / $jangka_waktu;
    $angsuran_bunga = $total_bunga / $jangka_waktu;
    $total_angsuran = $angsuran_pokok + $angsuran_bunga;
    $tanggal_jatuh_tempo = date('Y-m-d', strtotime(date('Y-m-d') . ' + ' . $jangka_waktu . ' months'));
    
    echo "Parameter yang akan digunakan:\n";
    echo "- nomor_pembiayaan: $nomor_pembiayaan\n";
    echo "- anggota_id: 1\n";
    echo "- produk_pembiayaan_id: 1\n";
    echo "- jumlah_pembiayaan: $jumlah_pembiayaan\n";
    echo "- jangka_waktu: $jangka_waktu\n";
    echo "- margin: $suku_bunga\n";
    echo "- total_pembiayaan: $total_pembiayaan\n";
    echo "- angsuran_pokok: $angsuran_pokok\n";
    echo "- angsuran_margin: $angsuran_bunga\n";
    echo "- total_angsuran: $total_angsuran\n";
    echo "- sisa_pokok: $jumlah_pembiayaan\n";
    echo "- sisa_margin: $total_bunga\n";
    echo "- sisa_pembiayaan: $total_pembiayaan\n";
    echo "- tanggal_realisasi: " . date('Y-m-d') . "\n";
    echo "- tanggal_jatuh_tempo: $tanggal_jatuh_tempo\n";
    echo "- jaminan: BPKB Motor\n";
    echo "- status_pembiayaan: Aktif\n";
    
    // Test query INSERT dengan parameter
    $pembiayaan_query = "INSERT INTO pembiayaan (
                        nomor_pembiayaan, anggota_id, produk_pembiayaan_id,
                        jumlah_pembiayaan, jangka_waktu, margin, total_pembiayaan,
                        angsuran_pokok, angsuran_margin, total_angsuran,
                        sisa_pokok, sisa_margin, sisa_pembiayaan, tanggal_pencairan, tanggal_jatuh_tempo,
                        jaminan, status_pembiayaan, created_at
                    ) VALUES (
                        :nomor_pembiayaan, :anggota_id, :produk_pembiayaan_id,
                        :jumlah_pembiayaan, :jangka_waktu, :margin, :total_pembiayaan,
                        :angsuran_pokok, :angsuran_margin, :total_angsuran,
                        :sisa_pokok, :sisa_margin, :sisa_pembiayaan, :tanggal_pencairan, :tanggal_jatuh_tempo,
                        :jaminan, :status_pembiayaan, NOW()
                    )";
    
    echo "\n=== EKSEKUSI QUERY INSERT ===\n";
    
    try {
        $db->beginTransaction();
        
        $pembiayaan_stmt = $db->prepare($pembiayaan_query);
        
        $params = [
            'nomor_pembiayaan' => $nomor_pembiayaan,
            'anggota_id' => 1,
            'produk_pembiayaan_id' => 1,
            'jumlah_pembiayaan' => $jumlah_pembiayaan,
            'jangka_waktu' => $jangka_waktu,
            'margin' => $suku_bunga,
            'total_pembiayaan' => $total_pembiayaan,
            'angsuran_pokok' => $angsuran_pokok,
            'angsuran_margin' => $angsuran_bunga,
            'total_angsuran' => $total_angsuran,
            'sisa_pokok' => $jumlah_pembiayaan,
            'sisa_margin' => $total_bunga,
            'sisa_pembiayaan' => $total_pembiayaan,
            'tanggal_pencairan' => date('Y-m-d'),
            'tanggal_jatuh_tempo' => $tanggal_jatuh_tempo,
            'jaminan' => 'BPKB Motor',
            'status_pembiayaan' => 'Aktif'
        ];
        
        echo "Jumlah parameter: " . count($params) . "\n";
        echo "Parameter keys: " . implode(', ', array_keys($params)) . "\n";
        
        $pembiayaan_stmt->execute($params);
        
        echo "✓ Query INSERT berhasil dieksekusi!\n";
        echo "✓ ID pembiayaan baru: " . $db->lastInsertId() . "\n";
        
        $db->commit();
        
    } catch (PDOException $e) {
        $db->rollBack();
        echo "❌ ERROR PDO: " . $e->getMessage() . "\n";
        echo "Error Code: " . $e->getCode() . "\n";
        echo "SQL State: " . $e->errorInfo[0] . "\n";
        echo "Driver Error Code: " . $e->errorInfo[1] . "\n";
        echo "Driver Error Message: " . $e->errorInfo[2] . "\n";
    }
    
} catch (Exception $e) {
    echo "❌ ERROR: " . $e->getMessage() . "\n";
}

echo "\n=== SELESAI ===\n";
?>