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
echo "<title>Injeksi Transaksi Sederhana - Pengujian Akuntansi</title>";
echo "<link href='https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css' rel='stylesheet'>";
echo "</head>";
echo "<body>";
echo "<div class='container mt-5'>";
echo "<h1 class='mb-4'>Injeksi Transaksi Sederhana untuk Pengujian Akuntansi</h1>";

try {
    $db = getDbConnection();
    
    // Cek apakah ada data anggota
    $anggotaCount = fetchSingle("SELECT COUNT(*) as total FROM anggota WHERE status_anggota = 'Aktif'");
    
    if ($anggotaCount['total'] == 0) {
        echo "<div class='alert alert-warning'>Tidak ada data anggota aktif. Injeksi data anggota terlebih dahulu.</div>";
        
        // Insert data anggota sample
        echo "<div class='alert alert-info'>Menambahkan data anggota sample...</div>";
        
        for ($i = 1; $i <= 5; $i++) {
            $nomorAnggota = 'AGT-' . str_pad($i, 4, '0', STR_PAD_LEFT);
            $nik = '3201' . str_pad(rand(100000000000, 999999999999), 12, '0', STR_PAD_LEFT);
            
            insertData('anggota', [
                'nomor_anggota' => $nomorAnggota,
                'nama_lengkap' => 'Anggota ' . $i,
                'nik' => $nik,
                'tempat_lahir' => 'Jakarta',
                'tanggal_lahir' => '1990-01-01',
                'jenis_kelamin' => ($i % 2 == 0) ? 'P' : 'L',
                'alamat' => 'Jl. Test No. ' . $i,
                'telepon' => '0812' . str_pad(rand(10000000, 99999999), 8, '0', STR_PAD_LEFT),
                'email' => 'anggota' . $i . '@test.com',
                'pekerjaan' => 'Pegawai Swasta',
                'status_perkawinan' => 'Menikah',
                'tanggal_masuk' => '2025-01-01',
                'status_anggota' => 'Aktif',
                'user_id' => 1
            ]);
        }
        
        echo "<div class='alert alert-success'>Data anggota sample berhasil ditambahkan!</div>";
    }
    
    // Ambil data anggota
    $anggotaList = fetchAll("SELECT id, nomor_anggota, nama_lengkap FROM anggota WHERE status_anggota = 'Aktif' LIMIT 5");
    
    // Jika belum ada anggota, buat anggota sample
    if (empty($anggotaList)) {
        echo "<div class='alert alert-info'>Membuat data anggota sample...</div>";
        
        for ($i = 1; $i <= 5; $i++) {
            $nomorAnggota = 'AGT-' . str_pad($i, 4, '0', STR_PAD_LEFT);
            $nik = '3201' . str_pad(rand(100000000000, 999999999999), 12, '0', STR_PAD_LEFT);
            
            insertData('anggota', [
                'nomor_anggota' => $nomorAnggota,
                'nama_lengkap' => 'Anggota ' . $i,
                'nik' => $nik,
                'tempat_lahir' => 'Jakarta',
                'tanggal_lahir' => '1990-01-01',
                'jenis_kelamin' => ($i % 2 == 0) ? 'P' : 'L',
                'alamat' => 'Jl. Test No. ' . $i,
                'telepon' => '0812' . str_pad(rand(10000000, 99999999), 8, '0', STR_PAD_LEFT),
                'email' => 'anggota' . $i . '@test.com',
                'pekerjaan' => 'Pegawai Swasta',
                'status_perkawinan' => 'Menikah',
                'tanggal_masuk' => '2025-01-01',
                'status_anggota' => 'Aktif',
                'user_id' => 1
            ]);
        }
        
        // Ambil ulang data anggota
        $anggotaList = fetchAll("SELECT id, nomor_anggota, nama_lengkap FROM anggota WHERE status_anggota = 'Aktif' LIMIT 5");
        echo "<div class='alert alert-success'>Data anggota sample berhasil dibuat!</div>";
    }
    
    // Ambil data produk simpanan
    $produkSimpananList = fetchAll("SELECT id, kode_produk, nama_produk FROM produk_simpanan WHERE is_active = TRUE");
    
    if (empty($produkSimpananList)) {
        echo "<div class='alert alert-warning'>Tidak ada data produk simpanan aktif.</div>";
        echo "</div></body></html>";
        exit;
    }
    
    echo "<div class='alert alert-info'>Memulai injeksi transaksi sederhana...</div>";
    
    // Generate transaksi untuk bulan Juni - Oktober 2025
    $transaksiCount = 0;
    $jurnalCount = 0;
    
    // Data transaksi sample dengan berbagai status
    $sampleTransaksi = [
        // Juni 2025 - Transaksi Pending (belum dibayar)
        ['tanggal' => '2025-06-15', 'jenis' => 'Setor Tunai', 'jumlah' => 500000, 'status' => 'Pending'],
        ['tanggal' => '2025-06-20', 'jenis' => 'Tarik Tunai', 'jumlah' => 200000, 'status' => 'Pending'],
        
        // Juli 2025 - Transaksi Sukses (lunas)
        ['tanggal' => '2025-07-05', 'jenis' => 'Setor Tunai', 'jumlah' => 1000000, 'status' => 'Sukses'],
        ['tanggal' => '2025-07-10', 'jenis' => 'Transfer Masuk', 'jumlah' => 750000, 'status' => 'Sukses'],
        ['tanggal' => '2025-07-15', 'jenis' => 'Administrasi', 'jumlah' => 2000, 'status' => 'Sukses'],
        
        // Agustus 2025 - Transaksi Gagal
        ['tanggal' => '2025-08-01', 'jenis' => 'Tarik Tunai', 'jumlah' => 1500000, 'status' => 'Gagal'],
        ['tanggal' => '2025-08-12', 'jenis' => 'Transfer Keluar', 'jumlah' => 500000, 'status' => 'Gagal'],
        
        // September 2025 - Transaksi Batal
        ['tanggal' => '2025-09-05', 'jenis' => 'Setor Tunai', 'jumlah' => 2000000, 'status' => 'Batal'],
        
        // Oktober 2025 - Transaksi Berjalan (campur-campur)
        ['tanggal' => '2025-10-01', 'jenis' => 'Bagi Hasil', 'jumlah' => 150000, 'status' => 'Sukses'],
        ['tanggal' => '2025-10-05', 'jenis' => 'Setor Tunai', 'jumlah' => 1200000, 'status' => 'Pending'],
        ['tanggal' => '2025-10-10', 'jenis' => 'Tarik Tunai', 'jumlah' => 800000, 'status' => 'Sukses'],
        ['tanggal' => '2025-10-15', 'jenis' => 'Administrasi', 'jumlah' => 3000, 'status' => 'Sukses'],
        ['tanggal' => '2025-10-20', 'jenis' => 'Transfer Masuk', 'jumlah' => 2500000, 'status' => 'Gagal'],
        ['tanggal' => '2025-10-25', 'jenis' => 'Setor Tunai', 'jumlah' => 1800000, 'status' => 'Pending'],
    ];
    
    // Buat rekening untuk semua anggota dan produk terlebih dahulu
    echo "<div class='alert alert-info'>Membuat rekening untuk semua anggota...</div>";
    
    foreach ($anggotaList as $anggota) {
        foreach ($produkSimpananList as $produkSimpanan) {
            // Cek apakah rekening sudah ada
            $rekening = fetchSingle("SELECT id FROM rekening_simpanan
                                    WHERE anggota_id = :anggota_id AND produk_simpanan_id = :produk_id
                                    AND status_rekening = 'Aktif'
                                    LIMIT 1",
                                    ['anggota_id' => $anggota['id'], 'produk_id' => $produkSimpanan['id']]);
            
            if (!$rekening) {
                // Buat rekening baru
                $nomorRekening = 'REK-' . $anggota['nomor_anggota'] . '-' . $produkSimpanan['kode_produk'] . '-' . rand(100, 999);
                $saldoAwal = rand(100000, 1000000);
                
                insertData('rekening_simpanan', [
                    'nomor_rekening' => $nomorRekening,
                    'anggota_id' => $anggota['id'],
                    'produk_simpanan_id' => $produkSimpanan['id'],
                    'saldo' => $saldoAwal,
                    'tanggal_buka' => '2025-06-01',
                    'status_rekening' => 'Aktif'
                ]);
            }
        }
    }
    
    echo "<div class='alert alert-success'>Rekening berhasil dibuat untuk semua anggota!</div>";
    
    foreach ($sampleTransaksi as $data) {
        // Pilih anggota random
        $anggota = $anggotaList[array_rand($anggotaList)];
        
        // Pilih produk simpanan random
        $produkSimpanan = $produkSimpananList[array_rand($produkSimpananList)];
        
        // Ambil rekening yang sudah ada
        $rekening = fetchSingle("SELECT id, nomor_rekening, saldo FROM rekening_simpanan
                                WHERE anggota_id = :anggota_id AND produk_simpanan_id = :produk_id
                                AND status_rekening = 'Aktif'
                                ORDER BY id DESC LIMIT 1",
                                ['anggota_id' => $anggota['id'], 'produk_id' => $produkSimpanan['id']]);
        
        if (!$rekening) {
            // Jika masih tidak ada rekening, buat sekarang
            $nomorRekening = 'REK-' . $anggota['nomor_anggota'] . '-' . $produkSimpanan['kode_produk'] . '-' . rand(100, 999);
            $saldoAwal = rand(100000, 1000000);
            
            insertData('rekening_simpanan', [
                'nomor_rekening' => $nomorRekening,
                'anggota_id' => $anggota['id'],
                'produk_simpanan_id' => $produkSimpanan['id'],
                'saldo' => $saldoAwal,
                'tanggal_buka' => '2025-06-01',
                'status_rekening' => 'Aktif'
            ]);
            
            $rekeningId = $db->lastInsertId();
            $saldoSebelum = $saldoAwal;
        } else {
            $rekeningId = $rekening['id'];
            $saldoSebelum = $rekening['saldo'];
        }
        
        // Hitung saldo sesudah
        $saldoSesudah = $saldoSebelum;
        if ($data['status'] == 'Sukses') {
            if (in_array($data['jenis'], ['Setor Tunai', 'Transfer Masuk', 'Bagi Hasil'])) {
                $saldoSesudah = $saldoSebelum + $data['jumlah'];
            } else {
                $saldoSesudah = $saldoSebelum - $data['jumlah'];
            }
        }
        
        // Insert transaksi dengan kode yang unik
        $timestamp = time() + $transaksiCount;
        $kodeTransaksi = 'TRX-' . date('Ymd', strtotime($data['tanggal'])) . '-' . substr($timestamp, -4);
        
        insertData('transaksi', [
            'kode_transaksi' => $kodeTransaksi,
            'tanggal_transaksi' => $data['tanggal'],
            'jenis_transaksi' => $data['jenis'],
            'rekening_simpanan_id' => $rekeningId,
            'anggota_id' => $anggota['id'],
            'jumlah' => $data['jumlah'],
            'saldo_sebelum' => $saldoSebelum,
            'saldo_sesudah' => $saldoSesudah,
            'keterangan' => "Transaksi " . $data['jenis'] . " untuk pengujian akuntansi - Status: " . $data['status'],
            'status' => $data['status'],
            'user_id' => 1,
            'created_at' => $data['tanggal'] . ' ' . sprintf('%02d:%02d:%02d', rand(8, 17), rand(0, 59), rand(0, 59))
        ]);
        
        $transaksiId = $db->lastInsertId();
        $transaksiCount++;
        
        // Update saldo rekening jika transaksi sukses
        if ($data['status'] == 'Sukses') {
            updateData('rekening_simpanan',
                ['saldo' => $saldoSesudah],
                'id = :id',
                ['id' => $rekeningId]
            );
        }
        
        // Generate jurnal untuk transaksi Sukses (dinonaktifkan sementara)
        // if ($data['status'] == 'Sukses' && rand(1, 100) <= 70) {
        //     $timestampJurnal = time() + $jurnalCount;
        //     $kodeJurnal = 'JUR-' . date('Ymd', strtotime($data['tanggal'])) . '-' . substr($timestampJurnal, -4);
            
        //     insertData('jurnal', [
        //         'kode_jurnal' => $kodeJurnal,
        //         'tanggal_jurnal' => $data['tanggal'],
        //         'keterangan' => "Jurnal otomatis untuk transaksi $kodeTransaksi",
        //         'referensi' => $kodeTransaksi,
        //         'total_debit' => $data['jumlah'],
        //         'total_kredit' => $data['jumlah'],
        //         'status' => 'Posting',
        //         'user_id' => 1
        //     ]);
            
        //     $jurnalId = $db->lastInsertId();
        //     $jurnalCount++;
            
        //     // Insert detail jurnal (sederhana)
        //     insertData('jurnal_detail', [
        //         'jurnal_id' => $jurnalId,
        //         'kode_akun_id' => 111, // Kas
        //         'debit' => $data['jumlah'],
        //         'kredit' => 0,
        //         'keterangan' => "Debit untuk " . $data['jenis']
        //     ]);
            
        //     insertData('jurnal_detail', [
        //         'jurnal_id' => $jurnalId,
        //         'kode_akun_id' => 411, // Pendapatan
        //         'debit' => 0,
        //         'kredit' => $data['jumlah'],
        //         'keterangan' => "Kredit untuk " . $data['jenis']
        //     ]);
        // }
    }
    
    echo "<div class='alert alert-success mt-4'>";
    echo "<h5>Injeksi Transaksi Sederhana Selesai!</h5>";
    echo "<p>Total Transaksi: <strong>$transaksiCount</strong></p>";
    echo "<p>Total Jurnal: <strong>$jurnalCount</strong></p>";
    echo "</div>";
    
    // Tampilkan ringkasan transaksi by status
    echo "<div class='card mt-4'>";
    echo "<div class='card-header'><h5>Ringkasan Transaksi by Status</h5></div>";
    echo "<div class='card-body'>";
    
    $ringkasan = fetchAll("
        SELECT 
            status,
            COUNT(*) as jumlah,
            SUM(jumlah) as total_nominal
        FROM transaksi 
        WHERE tanggal_transaksi BETWEEN '2025-06-01' AND '2025-10-31'
        GROUP BY status
        ORDER BY status
    ");
    
    echo "<table class='table table-sm'>";
    echo "<thead><tr><th>Status</th><th>Jumlah Transaksi</th><th>Total Nominal</th></tr></thead>";
    echo "<tbody>";
    
    foreach ($ringkasan as $row) {
        echo "<tr>";
        echo "<td>" . $row['status'] . "</td>";
        echo "<td>" . $row['jumlah'] . "</td>";
        echo "<td>Rp " . number_format($row['total_nominal'], 0, ',', '.') . "</td>";
        echo "</tr>";
    }
    
    echo "</tbody></table>";
    echo "</div></div>";
    
    // Tampilkan ringkasan transaksi by jenis
    echo "<div class='card mt-4'>";
    echo "<div class='card-header'><h5>Ringkasan Transaksi by Jenis</h5></div>";
    echo "<div class='card-body'>";
    
    $ringkasanJenis = fetchAll("
        SELECT 
            jenis_transaksi,
            status,
            COUNT(*) as jumlah,
            SUM(jumlah) as total_nominal
        FROM transaksi 
        WHERE tanggal_transaksi BETWEEN '2025-06-01' AND '2025-10-31'
        GROUP BY jenis_transaksi, status
        ORDER BY jenis_transaksi, status
    ");
    
    echo "<table class='table table-sm'>";
    echo "<thead><tr><th>Jenis Transaksi</th><th>Status</th><th>Jumlah</th><th>Total Nominal</th></tr></thead>";
    echo "<tbody>";
    
    foreach ($ringkasanJenis as $row) {
        echo "<tr>";
        echo "<td>" . $row['jenis_transaksi'] . "</td>";
        echo "<td>" . $row['status'] . "</td>";
        echo "<td>" . $row['jumlah'] . "</td>";
        echo "<td>Rp " . number_format($row['total_nominal'], 0, ',', '.') . "</td>";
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
?>