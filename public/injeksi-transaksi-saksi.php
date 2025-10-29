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
echo "<title>Injeksi Transaksi Saksi - Pengujian Akuntansi</title>";
echo "<link href='https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css' rel='stylesheet'>";
echo "</head>";
echo "<body>";
echo "<div class='container mt-5'>";
echo "<h1 class='mb-4'>Injeksi Transaksi Saksi untuk Pengujian Akuntansi</h1>";

try {
    $db = getDbConnection();
    
    // Ambil data anggota yang sudah ada
    $anggotaList = fetchAll("SELECT id, nomor_anggota, nama_lengkap FROM anggota WHERE status_anggota = 'Aktif' LIMIT 10");
    
    if (empty($anggotaList)) {
        echo "<div class='alert alert-warning'>Tidak ada data anggota aktif. Silakan tambahkan data anggota terlebih dahulu.</div>";
        echo "</div></body></html>";
        exit;
    }
    
    // Ambil data produk simpanan
    $produkSimpananList = fetchAll("SELECT id, kode_produk, nama_produk FROM produk_simpanan WHERE is_active = TRUE");
    
    if (empty($produkSimpananList)) {
        echo "<div class='alert alert-warning'>Tidak ada data produk simpanan aktif.</div>";
        echo "</div></body></html>";
        exit;
    }
    
    // Ambil data kode akun untuk jurnal
    $kodeAkunList = fetchAll("SELECT id, kode_akun, nama_akun FROM kode_akun WHERE is_active = TRUE");
    
    echo "<div class='alert alert-info'>Memulai injeksi transaksi saksi...</div>";
    
    // Generate transaksi dari Juni 2025 sampai Oktober 2025
    $startDate = '2025-06-01';
    $endDate = '2025-10-28';
    $currentDate = $startDate;
    
    $transaksiCount = 0;
    $jurnalCount = 0;
    $angsuranCount = 0;
    
    while ($currentDate <= $endDate) {
        // Generate 3-5 transaksi per hari
        $transaksiPerHari = rand(3, 5);
        
        for ($i = 0; $i < $transaksiPerHari; $i++) {
            // Pilih anggota random
            $anggota = $anggotaList[array_rand($anggotaList)];
            
            // Pilih produk simpanan random
            $produkSimpanan = $produkSimpananList[array_rand($produkSimpananList)];
            
            // Generate nomor rekening jika belum ada
            $rekening = fetchSingle("SELECT id, nomor_rekening, saldo FROM rekening_simpanan 
                                    WHERE anggota_id = ? AND produk_simpanan_id = ? 
                                    AND status_rekening = 'Aktif' 
                                    ORDER BY id DESC LIMIT 1", 
                                    [$anggota['id'], $produkSimpanan['id']]);
            
            if (!$rekening) {
                // Buat rekening baru
                $nomorRekening = generateNomorRekening($anggota['nomor_anggota'], $produkSimpanan['kode_produk']);
                $saldoAwal = rand(100000, 5000000);
                
                insertData('rekening_simpanan', [
                    'nomor_rekening' => $nomorRekening,
                    'anggota_id' => $anggota['id'],
                    'produk_simpanan_id' => $produkSimpanan['id'],
                    'saldo' => $saldoAwal,
                    'tanggal_buka' => $currentDate,
                    'status_rekening' => 'Aktif'
                ]);
                
                $rekeningId = $db->lastInsertId();
                $saldoSebelum = $saldoAwal;
            } else {
                $rekeningId = $rekening['id'];
                $saldoSebelum = $rekening['saldo'];
            }
            
            // Generate jenis transaksi
            $jenisTransaksiList = ['Setor Tunai', 'Tarik Tunai', 'Transfer Masuk', 'Transfer Keluar', 'Administrasi', 'Bagi Hasil'];
            $jenisTransaksi = $jenisTransaksiList[array_rand($jenisTransaksiList)];
            
            // Generate jumlah transaksi
            $jumlah = 0;
            switch ($jenisTransaksi) {
                case 'Setor Tunai':
                case 'Transfer Masuk':
                case 'Bagi Hasil':
                    $jumlah = rand(50000, 2000000);
                    $saldoSesudah = $saldoSebelum + $jumlah;
                    break;
                case 'Tarik Tunai':
                case 'Transfer Keluar':
                    $maxTarik = (int)min($saldoSebelum * 0.8, 5000000);
                    if ($maxTarik < 100000) {
                        $maxTarik = 100000;
                    }
                    $jumlah = rand(100000, $maxTarik);
                    $saldoSesudah = $saldoSebelum - $jumlah;
                    break;
                case 'Administrasi':
                    $jumlah = rand(1000, 5000);
                    $saldoSesudah = $saldoSebelum - $jumlah;
                    break;
            }
            
            // Generate status transaksi
            $statusList = ['Pending', 'Sukses', 'Gagal', 'Batal'];
            $status = $statusList[array_rand($statusList)];
            
            // Insert transaksi
            $kodeTransaksi = generateKodeTransaksi($currentDate, $transaksiCount);
            
            insertData('transaksi', [
                'kode_transaksi' => $kodeTransaksi,
                'tanggal_transaksi' => $currentDate,
                'jenis_transaksi' => $jenisTransaksi,
                'rekening_simpanan_id' => $rekeningId,
                'anggota_id' => $anggota['id'],
                'jumlah' => $jumlah,
                'saldo_sebelum' => $saldoSebelum,
                'saldo_sesudah' => $saldoSesudah,
                'keterangan' => "Transaksi $jenisTransaksi untuk pengujian akuntansi",
                'status' => $status,
                'user_id' => 1,
                'created_at' => $currentDate . ' ' . sprintf('%02d:%02d:%02d', rand(8, 17), rand(0, 59), rand(0, 59))
            ]);
            
            $transaksiId = $db->lastInsertId();
            $transaksiCount++;
            
            // Update saldo rekening jika transaksi sukses
            if ($status == 'Sukses') {
                updateData('rekening_simpanan', 
                    ['saldo' => $saldoSesudah], 
                    'id = ?', 
                    [$rekeningId]
                );
            }
            
            // Generate jurnal untuk transaksi tertentu (50% chance)
            if (rand(1, 100) <= 50 && $status == 'Sukses') {
                $kodeJurnal = generateKodeJurnal($currentDate, $jurnalCount);
                
                insertData('jurnal', [
                    'kode_jurnal' => $kodeJurnal,
                    'tanggal_jurnal' => $currentDate,
                    'keterangan' => "Jurnal otomatis untuk transaksi $kodeTransaksi",
                    'referensi' => $kodeTransaksi,
                    'total_debit' => $jumlah,
                    'total_kredit' => $jumlah,
                    'status' => 'Posting',
                    'user_id' => 1
                ]);
                
                $jurnalId = $db->lastInsertId();
                $jurnalCount++;
                
                // Insert detail jurnal
                $akunKas = $kodeAkunList[array_rand($kodeAkunList)];
                $akunLawan = $kodeAkunList[array_rand($kodeAkunList)];
                
                // Debit
                insertData('jurnal_detail', [
                    'jurnal_id' => $jurnalId,
                    'kode_akun_id' => $akunKas['id'],
                    'debit' => $jumlah,
                    'kredit' => 0,
                    'keterangan' => "Debit untuk $jenisTransaksi"
                ]);
                
                // Kredit
                insertData('jurnal_detail', [
                    'jurnal_id' => $jurnalId,
                    'kode_akun_id' => $akunLawan['id'],
                    'debit' => 0,
                    'kredit' => $jumlah,
                    'keterangan' => "Kredit untuk $jenisTransaksi"
                ]);
            }
        }
        
        // Generate angsuran untuk beberapa tanggal tertentu
        if (rand(1, 100) <= 20) { // 20% chance untuk generate angsuran
            generateAngsuranTest($db, $anggotaList, $currentDate, $angsuranCount);
        }
        
        // Tambahkan 1 hari
        $currentDate = date('Y-m-d', strtotime($currentDate . ' +1 day'));
    }
    
    echo "<div class='alert alert-success mt-4'>";
    echo "<h5>Injeksi Transaksi Selesai!</h5>";
    echo "<p>Total Transaksi: <strong>$transaksiCount</strong></p>";
    echo "<p>Total Jurnal: <strong>$jurnalCount</strong></p>";
    echo "<p>Total Angsuran: <strong>$angsuranCount</strong></p>";
    echo "</div>";
    
    // Tampilkan statistik
    echo "<div class='card mt-4'>";
    echo "<div class='card-header'><h5>Statistik Transaksi</h5></div>";
    echo "<div class='card-body'>";
    
    $stats = fetchAll("
        SELECT 
            jenis_transaksi,
            COUNT(*) as jumlah,
            SUM(jumlah) as total_nominal,
            status
        FROM transaksi 
        WHERE tanggal_transaksi BETWEEN '2025-06-01' AND '2025-10-28'
        GROUP BY jenis_transaksi, status
        ORDER BY jenis_transaksi, status
    ");
    
    echo "<table class='table table-sm'>";
    echo "<thead><tr><th>Jenis Transaksi</th><th>Status</th><th>Jumlah</th><th>Total Nominal</th></tr></thead>";
    echo "<tbody>";
    
    foreach ($stats as $stat) {
        echo "<tr>";
        echo "<td>" . $stat['jenis_transaksi'] . "</td>";
        echo "<td>" . $stat['status'] . "</td>";
        echo "<td>" . $stat['jumlah'] . "</td>";
        echo "<td>Rp " . number_format($stat['total_nominal'], 0, ',', '.') . "</td>";
        echo "</tr>";
    }
    
    echo "</tbody></table>";
    echo "</div></div>";
    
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

// Fungsi helper
function generateNomorRekening($nomorAnggota, $kodeProduk) {
    $timestamp = time();
    return $kodeProduk . '-' . $nomorAnggota . '-' . substr($timestamp, -6);
}

function generateKodeTransaksi($tanggal, $counter) {
    return 'TRX-' . date('Ymd', strtotime($tanggal)) . '-' . str_pad($counter, 4, '0', STR_PAD_LEFT);
}

function generateKodeJurnal($tanggal, $counter) {
    return 'JUR-' . date('Ymd', strtotime($tanggal)) . '-' . str_pad($counter, 4, '0', STR_PAD_LEFT);
}

function generateAngsuranTest($db, $anggotaList, $tanggal, &$angsuranCount) {
    // Pilih anggota random
    $anggota = $anggotaList[array_rand($anggotaList)];
    
    // Cari pembiayaan aktif
    $pembiayaan = fetchSingle("
        SELECT p.*, pp.kode_produk 
        FROM pembiayaan p 
        JOIN produk_pembiayaan pp ON p.produk_pembiayaan_id = pp.id 
        WHERE p.anggota_id = ? AND p.status_pembiayaan = 'Aktif' 
        ORDER BY p.id DESC LIMIT 1
    ", [$anggota['id']]);
    
    if (!$pembiayaan) {
        // Buat pembiayaan baru
        $produkPembiayaan = fetchAll("SELECT id, kode_produk FROM produk_pembiayaan WHERE is_active = TRUE");
        if (!empty($produkPembiayaan)) {
            $produk = $produkPembiayaan[array_rand($produkPembiayaan)];
            
            $jumlahPembiayaan = rand(1000000, 10000000);
            $margin = $jumlahPembiayaan * 0.12; // 12% margin
            $totalPembiayaan = $jumlahPembiayaan + $margin;
            $jangkaWaktu = rand(6, 24);
            $angsuranPokok = $jumlahPembiayaan / $jangkaWaktu;
            $angsuranMargin = $margin / $jangkaWaktu;
            $totalAngsuran = $angsuranPokok + $angsuranMargin;
            
            $nomorPembiayaan = 'PBY-' . date('Ymd') . '-' . rand(1000, 9999);
            
            insertData('pembiayaan', [
                'nomor_pembiayaan' => $nomorPembiayaan,
                'anggota_id' => $anggota['id'],
                'produk_pembiayaan_id' => $produk['id'],
                'jumlah_pembiayaan' => $jumlahPembiayaan,
                'margin' => $margin,
                'total_pembiayaan' => $totalPembiayaan,
                'jangka_waktu_bulan' => $jangkaWaktu,
                'angsuran_pokok' => $angsuranPokok,
                'angsuran_margin' => $angsuranMargin,
                'total_angsuran' => $totalAngsuran,
                'tanggal_pencairan' => date('Y-m-d', strtotime($tanggal . ' -30 days')),
                'tanggal_jatuh_tempo' => date('Y-m-d', strtotime($tanggal . ' +' . $jangkaWaktu . ' months')),
                'sisa_pokok' => $jumlahPembiayaan,
                'sisa_margin' => $margin,
                'sisa_pembiayaan' => $totalPembiayaan,
                'status_pembiayaan' => 'Aktif'
            ]);
            
            $pembiayaanId = $db->lastInsertId();
            
            // Generate angsuran
            for ($bulan = 1; $bulan <= 3; $bulan++) {
                $statusAngsuran = rand(1, 100) <= 70 ? 'Terbayar' : 'Belum Bayar';
                $tanggalAngsuran = date('Y-m-d', strtotime($tanggal . ' -' . (30 * $bulan) . ' days'));
                $tanggalBayar = $statusAngsuran == 'Terbayar' ? $tanggalAngsuran : null;
                
                $nomorAngsuran = 'ANG-' . date('Ymd', strtotime($tanggalAngsuran)) . '-' . str_pad($bulan, 3, '0', STR_PAD_LEFT);
                
                insertData('angsuran', [
                    'nomor_angsuran' => $nomorAngsuran,
                    'pembiayaan_id' => $pembiayaanId,
                    'anggota_id' => $anggota['id'],
                    'tanggal_angsuran' => $tanggalAngsuran,
                    'angsuran_ke' => $bulan,
                    'pokok' => $angsuranPokok,
                    'margin' => $angsuranMargin,
                    'denda' => 0,
                    'total_angsuran' => $totalAngsuran,
                    'sisa_pokok' => $jumlahPembiayaan - ($angsuranPokok * $bulan),
                    'sisa_margin' => $margin - ($angsuranMargin * $bulan),
                    'sisa_pembiayaan' => $totalPembiayaan - ($totalAngsuran * $bulan),
                    'status_angsuran' => $statusAngsuran,
                    'tanggal_bayar' => $tanggalBayar,
                    'user_id' => 1
                ]);
                
                $angsuranCount++;
            }
        }
    }
}
?>