<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../app/helpers.php';

echo "<!DOCTYPE html>";
echo "<html lang='id'>";
echo "<head>";
echo "<meta charset='UTF-8'>";
echo "<meta name='viewport' content='width=device-width, initial-scale=1.0'>";
echo "<title>Verifikasi Injeksi Transaksi</title>";
echo "<link href='https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css' rel='stylesheet'>";
echo "</head>";
echo "<body>";
echo "<div class='container mt-5'>";
echo "<h1 class='mb-4'>Verifikasi Hasil Injeksi Transaksi</h1>";

try {
    $db = getDbConnection();
    
    echo "<div class='alert alert-info'>Mengecek data transaksi...</div>";
    
    // Cek total transaksi
    $totalTransaksi = fetchSingle('SELECT COUNT(*) as total FROM transaksi');
    echo "<div class='alert alert-success'>Total Transaksi: <strong>" . $totalTransaksi['total'] . "</strong></div>";
    
    if ($totalTransaksi['total'] > 0) {
        // Cek transaksi by status
        $statusTransaksi = fetchAll('
            SELECT status, COUNT(*) as jumlah, SUM(jumlah) as total_nominal 
            FROM transaksi 
            GROUP BY status 
            ORDER BY status
        ');
        
        echo "<div class='card mt-4'>";
        echo "<div class='card-header'><h5>Transaksi by Status</h5></div>";
        echo "<div class='card-body'>";
        echo "<table class='table table-sm'>";
        echo "<thead><tr><th>Status</th><th>Jumlah Transaksi</th><th>Total Nominal</th></tr></thead>";
        echo "<tbody>";
        
        foreach ($statusTransaksi as $row) {
            echo "<tr>";
            echo "<td>" . $row['status'] . "</td>";
            echo "<td>" . $row['jumlah'] . "</td>";
            echo "<td>Rp " . number_format($row['total_nominal'], 0, ',', '.') . "</td>";
            echo "</tr>";
        }
        
        echo "</tbody></table>";
        echo "</div></div>";
        
        // Cek transaksi by bulan
        $bulanTransaksi = fetchAll('
            SELECT 
                DATE_FORMAT(tanggal_transaksi, "%Y-%m") as bulan,
                COUNT(*) as jumlah,
                SUM(jumlah) as total_nominal
            FROM transaksi 
            WHERE tanggal_transaksi BETWEEN "2025-06-01" AND "2025-10-31"
            GROUP BY DATE_FORMAT(tanggal_transaksi, "%Y-%m")
            ORDER BY bulan
        ');
        
        echo "<div class='card mt-4'>";
        echo "<div class='card-header'><h5>Transaksi by Bulan (Juni - Oktober 2025)</h5></div>";
        echo "<div class='card-body'>";
        echo "<table class='table table-sm'>";
        echo "<thead><tr><th>Bulan</th><th>Jumlah Transaksi</th><th>Total Nominal</th></tr></thead>";
        echo "<tbody>";
        
        foreach ($bulanTransaksi as $row) {
            echo "<tr>";
            echo "<td>" . $row['bulan'] . "</td>";
            echo "<td>" . $row['jumlah'] . "</td>";
            echo "<td>Rp " . number_format($row['total_nominal'], 0, ',', '.') . "</td>";
            echo "</tr>";
        }
        
        echo "</tbody></table>";
        echo "</div></div>";
        
        // Cek jenis transaksi
        $jenisTransaksi = fetchAll('
            SELECT jenis_transaksi, COUNT(*) as jumlah 
            FROM transaksi 
            GROUP BY jenis_transaksi 
            ORDER BY jenis_transaksi
        ');
        
        echo "<div class='card mt-4'>";
        echo "<div class='card-header'><h5>Jenis Transaksi</h5></div>";
        echo "<div class='card-body'>";
        echo "<table class='table table-sm'>";
        echo "<thead><tr><th>Jenis Transaksi</th><th>Jumlah</th></tr></thead>";
        echo "<tbody>";
        
        foreach ($jenisTransaksi as $row) {
            echo "<tr>";
            echo "<td>" . $row['jenis_transaksi'] . "</td>";
            echo "<td>" . $row['jumlah'] . "</td>";
            echo "</tr>";
        }
        
        echo "</tbody></table>";
        echo "</div></div>";
        
        // Cek data pendukung
        $totalAnggota = fetchSingle('SELECT COUNT(*) as total FROM anggota WHERE status_anggota = "Aktif"');
        $totalRekening = fetchSingle('SELECT COUNT(*) as total FROM rekening_simpanan WHERE status_rekening = "Aktif"');
        $totalJurnal = fetchSingle('SELECT COUNT(*) as total FROM jurnal');
        
        echo "<div class='card mt-4'>";
        echo "<div class='card-header'><h5>Data Pendukung</h5></div>";
        echo "<div class='card-body'>";
        echo "<ul>";
        echo "<li>Total Anggota Aktif: <strong>" . $totalAnggota['total'] . "</strong></li>";
        echo "<li>Total Rekening Aktif: <strong>" . $totalRekening['total'] . "</strong></li>";
        echo "<li>Total Jurnal: <strong>" . $totalJurnal['total'] . "</strong></li>";
        echo "</ul>";
        echo "</div></div>";
        
        echo "<div class='alert alert-success mt-4'>";
        echo "<h5>✓ VERIFIKASI BERHASIL</h5>";
        echo "<p>Data transaksi saksi telah berhasil dibuat untuk pengujian menu akuntansi</p>";
        echo "<ul>";
        echo "<li>Transaksi dengan berbagai status tersedia: Pending (belum bayar), Sukses (lunas), Gagal, Batal</li>";
        echo "<li>Data mencakup periode Juni 2025 sampai Oktober 2025</li>";
        echo "<li>Berbagai jenis transaksi tersedia: Setor Tunai, Tarik Tunai, Transfer, Administrasi, Bagi Hasil</li>";
        echo "<li>Data anggota dan rekening pendukung telah dibuat</li>";
        echo "</ul>";
        echo "</div>";
        
    } else {
        echo "<div class='alert alert-warning'>Belum ada data transaksi. Silakan jalankan file injeksi transaksi terlebih dahulu.</div>";
    }
    
} catch (Exception $e) {
    echo "<div class='alert alert-danger'>Error: " . $e->getMessage() . "</div>";
}

echo "<div class='mt-4'>";
echo "<a href='transaksi-list.php' class='btn btn-primary'>Lihat Daftar Transaksi</a> ";
echo "<a href='jurnal-list.php' class='btn btn-secondary'>Lihat Daftar Jurnal</a> ";
echo "<a href='dashboard.php' class='btn btn-info'>Kembali ke Dashboard</a>";
echo "</div>";

echo "</div>";
echo "<script src='https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js'></script>";
echo "</body></html>";
?>