<?php
// File test untuk API get-rekening.php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../app/helpers.php';

// session_start();

// Simulasikan login
$_SESSION['user_id'] = 1;
$_SESSION['username'] = 'admin';
$_SESSION['role'] = 'admin';

// Test API dengan anggota_id = 1
$anggota_id = 1;

try {
    $db = getDbConnection();
    
    // Cek apakah anggota ada
    $stmt = $db->prepare("SELECT id, nomor_anggota, nama_lengkap FROM anggota WHERE id = ?");
    $stmt->execute([$anggota_id]);
    $anggota = $stmt->fetch();
    
    if (!$anggota) {
        echo "Anggota dengan ID $anggota_id tidak ditemukan<br>";
        exit;
    }
    
    echo "Anggota ditemukan: " . $anggota['nomor_anggota'] . " - " . $anggota['nama_lengkap'] . "<br>";
    
    // Cek apakah ada rekening untuk anggota ini
    $stmt = $db->prepare("
        SELECT rs.id, rs.nomor_rekening, ps.nama_produk, rs.saldo, rs.status_rekening
        FROM rekening_simpanan rs
        JOIN produk_simpanan ps ON rs.produk_simpanan_id = ps.id
        WHERE rs.anggota_id = ? AND rs.status_rekening = 'Aktif'
        ORDER BY ps.nama_produk
    ");
    $stmt->execute([$anggota_id]);
    $rekening = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "Jumlah rekening aktif: " . count($rekening) . "<br>";
    
    if (count($rekening) > 0) {
        echo "<h3>Data Rekening:</h3>";
        foreach ($rekening as $rek) {
            echo "ID: " . $rek['id'] . "<br>";
            echo "Nomor Rekening: " . $rek['nomor_rekening'] . "<br>";
            echo "Produk: " . $rek['nama_produk'] . "<br>";
            echo "Saldo: Rp " . number_format($rek['saldo'], 0, ',', '.') . "<br>";
            echo "Status: " . $rek['status_rekening'] . "<br><br>";
        }
    } else {
        echo "Tidak ada rekening aktif untuk anggota ini<br>";
        
        // Cek apakah ada rekening dengan status lain
        $stmt = $db->prepare("
            SELECT rs.id, rs.nomor_rekening, ps.nama_produk, rs.saldo, rs.status_rekening
            FROM rekening_simpanan rs
            JOIN produk_simpanan ps ON rs.produk_simpanan_id = ps.id
            WHERE rs.anggota_id = ?
            ORDER BY rs.status_rekening, ps.nama_produk
        ");
        $stmt->execute([$anggota_id]);
        $all_rekening = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        if (count($all_rekening) > 0) {
            echo "<h3>Semua Rekening (termasuk non-aktif):</h3>";
            foreach ($all_rekening as $rek) {
                echo "Nomor Rekening: " . $rek['nomor_rekening'] . " - " . $rek['nama_produk'] . " (Status: " . $rek['status_rekening'] . ")<br>";
            }
        } else {
            echo "Anggota ini belum memiliki rekening sama sekali<br>";
        }
    }
    
    // Test API endpoint
    echo "<h3>Test API Endpoint:</h3>";
    $api_url = "http://localhost:8000/api/get-rekening.php?anggota_id=$anggota_id";
    echo "URL: $api_url<br>";
    
    $response = file_get_contents($api_url);
    if ($response) {
        $data = json_decode($response, true);
        echo "Response: <pre>" . print_r($data, true) . "</pre>";
    } else {
        echo "Gagal mendapatkan response dari API<br>";
    }
    
} catch (PDOException $e) {
    echo "Database Error: " . $e->getMessage() . "<br>";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "<br>";
}
?>