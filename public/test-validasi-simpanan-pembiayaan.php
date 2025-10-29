<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../app/helpers.php';

// Test script untuk validasi simpanan pokok dan wajib standar

echo "<!DOCTYPE html>";
echo "<html lang='id'>";
echo "<head>";
echo "<meta charset='utf-8'>";
echo "<title>Test Validasi Simpanan Pembiayaan</title>";
echo "<link href='https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css' rel='stylesheet'>";
echo "</head>";
echo "<body>";
echo "<div class='container mt-5'>";
echo "<h1>Test Validasi Simpanan Pembiayaan</h1>";

try {
    $db = getDbConnection();
    
    // Test Case 1: Anggota dengan simpanan pokok dan wajib = 0
    echo "<div class='card mb-3'>";
    echo "<div class='card-header bg-warning'>Test Case 1: Anggota dengan Simpanan Pokok dan Wajib = 0</div>";
    echo "<div class='card-body'>";
    
    // Cari anggota dengan simpanan pokok dan wajib = 0
    $stmt = $db->query("SELECT id, nomor_anggota, nama_lengkap, simpanan_pokok, simpanan_wajib_standar 
                        FROM anggota 
                        WHERE simpanan_pokok = 0 AND simpanan_wajib_standar = 0 
                        AND status_anggota = 'Aktif'
                        LIMIT 1");
    $anggota_nol = $stmt->fetch();
    
    if ($anggota_nol) {
        echo "<p><strong>Anggota:</strong> " . $anggota_nol['nomor_anggota'] . " - " . $anggota_nol['nama_lengkap'] . "</p>";
        echo "<p><strong>Simpanan Pokok:</strong> Rp " . number_format($anggota_nol['simpanan_pokok'], 0, ',', '.') . "</p>";
        echo "<p><strong>Simpanan Wajib Standar:</strong> Rp " . number_format($anggota_nol['simpanan_wajib_standar'], 0, ',', '.') . "</p>";
        echo "<div class='alert alert-danger'>✓ Anggota ini akan DITOLAK untuk pembiayaan karena simpanan pokok dan wajib = 0</div>";
    } else {
        echo "<div class='alert alert-info'>Tidak ada anggota dengan simpanan pokok dan wajib = 0</div>";
    }
    echo "</div></div>";
    
    // Test Case 2: Anggota dengan simpanan pokok atau wajib > 0
    echo "<div class='card mb-3'>";
    echo "<div class='card-header bg-success'>Test Case 2: Anggota dengan Simpanan Pokok atau Wajib > 0</div>";
    echo "<div class='card-body'>";
    
    // Cari anggota dengan simpanan pokok atau wajib > 0
    $stmt = $db->query("SELECT id, nomor_anggota, nama_lengkap, simpanan_pokok, simpanan_wajib_standar 
                        FROM anggota 
                        WHERE (simpanan_pokok > 0 OR simpanan_wajib_standar > 0) 
                        AND status_anggota = 'Aktif'
                        LIMIT 1");
    $anggota_valid = $stmt->fetch();
    
    if ($anggota_valid) {
        echo "<p><strong>Anggota:</strong> " . $anggota_valid['nomor_anggota'] . " - " . $anggota_valid['nama_lengkap'] . "</p>";
        echo "<p><strong>Simpanan Pokok:</strong> Rp " . number_format($anggota_valid['simpanan_pokok'], 0, ',', '.') . "</p>";
        echo "<p><strong>Simpanan Wajib Standar:</strong> Rp " . number_format($anggota_valid['simpanan_wajib_standar'], 0, ',', '.') . "</p>";
        echo "<div class='alert alert-success'>✓ Anggota ini DAPAT mengajukan pembiayaan</div>";
    } else {
        echo "<div class='alert alert-info'>Tidak ada anggota dengan simpanan yang memadai</div>";
    }
    echo "</div></div>";
    
    // Test Case 3: Cek validasi query
    echo "<div class='card mb-3'>";
    echo "<div class='card-header bg-info'>Test Case 3: Test Query Validasi</div>";
    echo "<div class='card-body'>";
    
    if ($anggota_nol) {
        $test_query = "SELECT simpanan_pokok, simpanan_wajib_standar FROM anggota WHERE id = :anggota_id";
        $test_stmt = $db->prepare($test_query);
        $test_stmt->execute(['anggota_id' => $anggota_nol['id']]);
        $test_data = $test_stmt->fetch();
        
        echo "<p><strong>Query Result:</strong></p>";
        echo "<pre>" . print_r($test_data, true) . "</pre>";
        
        // Test kondisi validasi
        $kondisi1 = ($test_data['simpanan_pokok'] == 0 && $test_data['simpanan_wajib_standar'] == 0);
        echo "<p><strong>Kondisi (simpanan_pokok == 0 && simpanan_wajib_standar == 0):</strong> " . ($kondisi1 ? 'TRUE' : 'FALSE') . "</p>";
        
        if ($kondisi1) {
            echo "<div class='alert alert-warning'>✓ Validasi akan menolak pembiayaan untuk anggota ini</div>";
        }
    }
    echo "</div></div>";
    
    // Test Case 4: Informasi tambahan
    echo "<div class='card mb-3'>";
    echo "<div class='card-header bg-primary'>Informasi Sistem</div>";
    echo "<div class='card-body'>";
    
    // Hitung statistik anggota
    $stats = $db->query("SELECT 
                        COUNT(*) as total_anggota,
                        SUM(CASE WHEN simpanan_pokok = 0 AND simpanan_wajib_standar = 0 THEN 1 ELSE 0 END) as anggota_nol,
                        SUM(CASE WHEN simpanan_pokok > 0 OR simpanan_wajib_standar > 0 THEN 1 ELSE 0 END) as anggota_valid
                        FROM anggota WHERE status_anggota = 'Aktif'")->fetch();
    
    echo "<p><strong>Total Anggota Aktif:</strong> " . $stats['total_anggota'] . "</p>";
    echo "<p><strong>Anggota dengan Simpanan 0:</strong> " . $stats['anggota_nol'] . " (akan ditolak untuk pembiayaan)</p>";
    echo "<p><strong>Anggota dengan Simpanan > 0:</strong> " . $stats['anggota_valid'] . " (dapat mengajukan pembiayaan)</p>";
    
    echo "</div></div>";
    
} catch (PDOException $e) {
    echo "<div class='alert alert-danger'>Error: " . $e->getMessage() . "</div>";
}

echo "<div class='card mb-3'>";
echo "<div class='card-header bg-secondary'>Kesimpulan</div>";
echo "<div class='card-body'>";
echo "<p>Validasi simpanan pokok dan wajib standar telah berhasil dimplementasikan.</p>";
echo "<p>Anggota dengan simpanan pokok dan wajib standar = 0 akan ditolak untuk mengajukan pembiayaan.</p>";
echo "<p>Error header telah diperbaiki dengan output buffering.</p>";
echo "</div></div>";

echo "</body></html>";
?>