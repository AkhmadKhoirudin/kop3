<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../app/helpers.php';

try {
    $db = getDbConnection();
    
    // Cek data anggota aktif
    $stmt = $db->query("SELECT COUNT(*) as total FROM anggota WHERE status_anggota = 'Aktif'");
    $total_anggota = $stmt->fetch()['total'];
    
    // Cek data produk pembiayaan aktif
    $stmt = $db->query("SELECT COUNT(*) as total FROM produk_pembiayaan WHERE is_active = 1");
    $total_produk = $stmt->fetch()['total'];
    
    // Cek data pembiayaan
    $stmt = $db->query("SELECT COUNT(*) as total FROM pembiayaan");
    $total_pembiayaan = $stmt->fetch()['total'];
    
    echo "<h2>Status Data untuk Pembiayaan</h2>";
    echo "<p>Total Anggota Aktif: " . $total_anggota . "</p>";
    echo "<p>Total Produk Pembiayaan Aktif: " . $total_produk . "</p>";
    echo "<p>Total Pembiayaan: " . $total_pembiayaan . "</p>";
    
    if ($total_anggota == 0) {
        echo "<p style='color: red;'>⚠️ Belum ada anggota aktif. Silakan tambah anggota terlebih dahulu.</p>";
    }
    
    if ($total_produk == 0) {
        echo "<p style='color: red;'>⚠️ Belum ada produk pembiayaan aktif. Silakan tambah produk pembiayaan terlebih dahulu.</p>";
    }
    
    if ($total_pembiayaan == 0) {
        echo "<p style='color: blue;'>ℹ️ Belum ada data pembiayaan. Setelah ada anggota dan produk, Anda bisa membuat pembiayaan baru.</p>";
    }
    
    // Tampilkan sample data jika ada
    if ($total_anggota > 0) {
        echo "<h3>Sample Anggota:</h3>";
        $stmt = $db->query("SELECT nomor_anggota, nama_lengkap FROM anggota WHERE status_anggota = 'Aktif' LIMIT 3");
        while ($row = $stmt->fetch()) {
            echo "<p>" . $row['nomor_anggota'] . " - " . $row['nama_lengkap'] . "</p>";
        }
    }
    
    if ($total_produk > 0) {
        echo "<h3>Sample Produk Pembiayaan:</h3>";
        $stmt = $db->query("SELECT kode_produk, nama_produk, jangka_waktu, margin_pertahun FROM produk_pembiayaan WHERE is_active = 1 LIMIT 3");
        while ($row = $stmt->fetch()) {
            echo "<p>" . $row['kode_produk'] . " - " . $row['nama_produk'] . " (" . $row['jangka_waktu'] . " bulan, " . $row['margin_pertahun'] . "%)</p>";
        }
    }
    
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>