<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../app/helpers.php';

// Set error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<!DOCTYPE html>";
echo "<html lang='id'>";
echo "<head>";
echo "<meta charset='UTF-8'>";
echo "<meta name='viewport' content='width=device-width, initial-scale=1.0'>";
echo "<title>Clear Transaksi Saksi - Pengujian Akuntansi</title>";
echo "<link href='https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css' rel='stylesheet'>";
echo "</head>";
echo "<body>";
echo "<div class='container mt-5'>";
echo "<h1 class='mb-4'>Clear Transaksi Saksi</h1>";
echo "<p class='text-muted'>Menu ini untuk membersihkan data transaksi saksi yang dibuat untuk pengujian menu akuntansi.</p>";

try {
    $db = getDbConnection();
    
    // Cek apakah ada parameter action
    $action = isset($_GET['action']) ? $_GET['action'] : '';
    
    if ($action == 'clear') {
        echo "<div class='alert alert-warning'>Memulai proses pembersihan data transaksi saksi...</div>";
        
        // Hitung data sebelum dihapus
        $countTransaksi = fetchSingle("SELECT COUNT(*) as total FROM transaksi");
        $countJurnal = fetchSingle("SELECT COUNT(*) as total FROM jurnal");
        $countJurnalDetail = fetchSingle("SELECT COUNT(*) as total FROM jurnal_detail");
        $countAngsuran = fetchSingle("SELECT COUNT(*) as total FROM angsuran");
        $countPembiayaan = fetchSingle("SELECT COUNT(*) as total FROM pembiayaan");
        $countRekening = fetchSingle("SELECT COUNT(*) as total FROM rekening_simpanan");
        $countAutodebet = fetchSingle("SELECT COUNT(*) as total FROM autodebet_log");
        $countBagiHasil = fetchSingle("SELECT COUNT(*) as total FROM bagi_hasil_log");
        
        echo "<div class='alert alert-info'>Data yang akan dihapus:</div>";
        echo "<ul>";
        echo "<li>Transaksi: " . $countTransaksi['total'] . " data</li>";
        echo "<li>Jurnal: " . $countJurnal['total'] . " data</li>";
        echo "<li>Detail Jurnal: " . $countJurnalDetail['total'] . " data</li>";
        echo "<li>Angsuran: " . $countAngsuran['total'] . " data</li>";
        echo "<li>Pembiayaan: " . $countPembiayaan['total'] . " data</li>";
        echo "<li>Rekening Simpanan: " . $countRekening['total'] . " data</li>";
        echo "<li>Autodebet Log: " . $countAutodebet['total'] . " data</li>";
        echo "<li>Bagi Hasil Log: " . $countBagiHasil['total'] . " data</li>";
        echo "</ul>";
        
        // Mulai transaction untuk keamanan
        $db->beginTransaction();
        
        try {
            // 1. Hapus data dalam urutan yang benar (child tables first)
            
            // Hapus detail jurnal terlebih dahulu
            $db->exec("DELETE FROM jurnal_detail");
            echo "<div class='alert alert-success'>✓ Tabel jurnal_detail berhasil dibersihkan</div>";
            
            // Hapus jurnal
            $db->exec("DELETE FROM jurnal");
            echo "<div class='alert alert-success'>✓ Tabel jurnal berhasil dibersihkan</div>";
            
            // Hapus angsuran
            $db->exec("DELETE FROM angsuran");
            echo "<div class='alert alert-success'>✓ Tabel angsuran berhasil dibersihkan</div>";
            
            // Hapus pembiayaan
            $db->exec("DELETE FROM pembiayaan");
            echo "<div class='alert alert-success'>✓ Tabel pembiayaan berhasil dibersihkan</div>";
            
            // Hapus transaksi
            $db->exec("DELETE FROM transaksi");
            echo "<div class='alert alert-success'>✓ Tabel transaksi berhasil dibersihkan</div>";
            
            // Hapus rekening simpanan (kecuali rekening default/admin)
            $db->exec("DELETE FROM rekening_simpanan WHERE id > 0");
            echo "<div class='alert alert-success'>✓ Tabel rekening_simpanan berhasil dibersihkan</div>";
            
            // Hapus autodebet log
            $db->exec("DELETE FROM autodebet_log");
            echo "<div class='alert alert-success'>✓ Tabel autodebet_log berhasil dibersihkan</div>";
            
            // Hapus bagi hasil log
            $db->exec("DELETE FROM bagi_hasil_log");
            echo "<div class='alert alert-success'>✓ Tabel bagi_hasil_log berhasil dibersihkan</div>";
            
            // Commit transaction
            $db->commit();
            
            echo "<div class='alert alert-success mt-4'>";
            echo "<h5>✓ PEMBERSIHAN SELESAI</h5>";
            echo "<p>Semua data transaksi saksi telah berhasil dibersihkan!</p>";
            echo "<p>Data yang tersisa (tidak dihapus):</p>";
            echo "<ul>";
            echo "<li>Users (data login admin)</li>";
            echo "<li>Anggota (data master anggota)</li>";
            echo "<li>Produk Simpanan (data master produk)</li>";
            echo "<li>Produk Pembiayaan (data master produk)</li>";
            echo "<li>Kode Akun (data master akuntansi)</li>";
            echo "</ul>";
            echo "</div>";
            
        } catch (Exception $e) {
            // Rollback jika ada error
            $db->rollBack();
            echo "<div class='alert alert-danger'>Error saat pembersihan: " . $e->getMessage() . "</div>";
        }
        
    } else {
        // Tampilkan konfirmasi
        echo "<div class='alert alert-warning'>";
        echo "<h5>Konfirmasi Pembersihan</h5>";
        echo "<p>Menu ini akan menghapus semua data transaksi saksi yang telah dibuat untuk pengujian, termasuk:</p>";
        echo "<ul>";
        echo "<li>Data Transaksi (semua jenis transaksi)</li>";
        echo "<li>Data Jurnal dan Detail Jurnal</li>";
        echo "<li>Data Angsuran</li>";
        echo "<li>Data Pembiayaan</li>";
        echo "<li>Data Rekening Simpanan</li>";
        echo "<li>Data Autodebet Log</li>";
        echo "<li>Data Bagi Hasil Log</li>";
        echo "</ul>";
        echo "<p><strong>Data yang TIDAK dihapus:</strong></p>";
        echo "<ul>";
        echo "<li>Users (data login admin)</li>";
        echo "<li>Anggota (data master anggota)</li>";
        echo "<li>Produk Simpanan (data master produk)</li>";
        echo "<li>Produk Pembiayaan (data master produk)</li>";
        echo "<li>Kode Akun (data master akuntansi)</li>";
        echo "</ul>";
        echo "</div>";
        
        // Hitung data yang ada
        $countTransaksi = fetchSingle("SELECT COUNT(*) as total FROM transaksi");
        $countJurnal = fetchSingle("SELECT COUNT(*) as total FROM jurnal");
        $countRekening = fetchSingle("SELECT COUNT(*) as total FROM rekening_simpanan");
        
        if ($countTransaksi['total'] > 0 || $countJurnal['total'] > 0 || $countRekening['total'] > 0) {
            echo "<div class='alert alert-info'>";
            echo "<h5>Data yang akan dihapus:</h5>";
            echo "<ul>";
            if ($countTransaksi['total'] > 0) echo "<li>Transaksi: " . $countTransaksi['total'] . " data</li>";
            if ($countJurnal['total'] > 0) echo "<li>Jurnal: " . $countJurnal['total'] . " data</li>";
            if ($countRekening['total'] > 0) echo "<li>Rekening: " . $countRekening['total'] . " data</li>";
            echo "</ul>";
            echo "</div>";
            
            echo "<div class='mt-4'>";
            echo "<a href='clear-transaksi-saksi.php?action=clear' class='btn btn-danger' onclick='return confirm(\"Yakin ingin membersihkan semua data transaksi saksi? Data yang dihapus tidak dapat dikembalikan.\")'>Clear Data Transaksi Saksi</a> ";
            echo "<a href='dashboard.php' class='btn btn-secondary'>Batal</a>";
            echo "</div>";
        } else {
            echo "<div class='alert alert-success'>Tidak ada data transaksi yang perlu dibersihkan.</div>";
            echo "<div class='mt-4'>";
            echo "<a href='dashboard.php' class='btn btn-primary'>Kembali ke Dashboard</a>";
            echo "</div>";
        }
    }
    
} catch (Exception $e) {
    echo "<div class='alert alert-danger'>Error: " . $e->getMessage() . "</div>";
}

echo "<div class='mt-4'>";
echo "<a href='dashboard.php' class='btn btn-info'>Kembali ke Dashboard</a> ";
echo "<a href='injeksi-transaksi-sederhana.php' class='btn btn-success'>Buat Data Transaksi Baru</a>";
echo "</div>";

echo "</div>";
echo "<script src='https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js'></script>";
echo "</body></html>";
?>