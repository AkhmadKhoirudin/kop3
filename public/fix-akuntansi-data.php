<?php
/**
 * Script untuk memperbaiki data akuntansi yang sudah ada
 * Menghitung ulang saldo akun dan membuat jurnal untuk transaksi lama
 */

require_once '../config/config.php';
require_once '../app/helpers.php';
require_once '../app/akuntansi-functions.php';

// Fungsi untuk membersihkan jurnal yang sudah ada
function bersihkanJurnalLama() {
    echo "Menghapus jurnal lama yang terkait dengan transaksi...\n";
    
    // Hapus jurnal yang referensinya adalah kode transaksi dari transaksi atau angsuran
    $query = "
        DELETE FROM jurnal_detail 
        WHERE jurnal_id IN (
            SELECT id FROM jurnal 
            WHERE referensi IN (
                SELECT kode_transaksi FROM transaksi 
                WHERE jenis_transaksi IN ('Setor Tunai', 'Tarik Tunai', 'Transfer Masuk', 'Transfer Keluar')
            )
            OR referensi IN (
                SELECT kode_transaksi FROM angsuran 
                WHERE status = 'Lunas'
            )
        )
    ";
    
    executeQuery($query);
    
    $query = "
        DELETE FROM jurnal 
        WHERE referensi IN (
            SELECT kode_transaksi FROM transaksi 
            WHERE jenis_transaksi IN ('Setor Tunai', 'Tarik Tunai', 'Transfer Masuk', 'Transfer Keluar')
        )
        OR referensi IN (
            SELECT kode_transaksi FROM angsuran 
            WHERE status = 'Lunas'
        )
    ";
    
    executeQuery($query);
    
    echo "Jurnal lama berhasil dibersihkan.\n";
}

// Fungsi untuk generate jurnal untuk transaksi lama
function generateJurnalTransaksiLama() {
    echo "Generate jurnal untuk transaksi lama...\n";
    
    // Ambil semua transaksi sukses yang belum memiliki jurnal
    $transaksi_list = fetchAll("
        SELECT t.id, t.kode_transaksi, t.jenis_transaksi
        FROM transaksi t
        LEFT JOIN jurnal j ON j.referensi = t.kode_transaksi
        WHERE t.status = 'Sukses'
        AND t.jenis_transaksi IN ('Setor Tunai', 'Tarik Tunai', 'Transfer Masuk', 'Transfer Keluar')
        AND j.referensi IS NULL
        ORDER BY t.tanggal_transaksi ASC
    ");
    
    $sukses = 0;
    $gagal = 0;
    
    foreach ($transaksi_list as $transaksi) {
        if (generateJurnalTransaksiSimpanan($transaksi['id'])) {
            $sukses++;
            echo "✓ Jurnal untuk transaksi {$transaksi['kode_transaksi']} berhasil dibuat.\n";
        } else {
            $gagal++;
            echo "✗ Gagal membuat jurnal untuk transaksi {$transaksi['kode_transaksi']}.\n";
        }
    }
    
    echo "Selesai: $sukses sukses, $gagal gagal dari " . count($transaksi_list) . " transaksi.\n";
    return [$sukses, $gagal];
}

// Fungsi untuk generate jurnal untuk angsuran lama
function generateJurnalAngsuranLama() {
    echo "Generate jurnal untuk angsuran lama...\n";
    
    // Ambil semua angsuran lunas yang belum memiliki jurnal
    $angsuran_list = fetchAll("
        SELECT a.id, a.kode_transaksi
        FROM angsuran a
        LEFT JOIN jurnal j ON j.referensi = a.kode_transaksi
        WHERE a.status = 'Lunas'
        AND j.referensi IS NULL
        ORDER BY a.tanggal_bayar ASC
    ");
    
    $sukses = 0;
    $gagal = 0;
    
    foreach ($angsuran_list as $angsuran) {
        if (generateJurnalAngsuran($angsuran['id'])) {
            $sukses++;
            echo "✓ Jurnal untuk angsuran {$angsuran['kode_transaksi']} berhasil dibuat.\n";
        } else {
            $gagal++;
            echo "✗ Gagal membuat jurnal untuk angsuran {$angsuran['kode_transaksi']}.\n";
        }
    }
    
    echo "Selesai: $sukses sukses, $gagal gagal dari " . count($angsuran_list) . " angsuran.\n";
    return [$sukses, $gagal];
}

// Fungsi untuk update semua saldo akun
function updateSemuaSaldoAkunManual() {
    echo "Update saldo semua akun...\n";
    
    $hasil = updateSemuaSaldoAkun();
    echo "Selesai: {$hasil['sukses']} akun berhasil diupdate, {$hasil['gagal']} akun gagal diupdate.\n";
    return $hasil;
}

// Fungsi utama untuk memperbaiki data
function perbaikiDataAkuntansi() {
    echo "=== MEMULAI PERBAIKAN DATA AKUNTANSI ===\n\n";
    
    // 1. Bersihkan jurnal lama yang terkait dengan transaksi
    bersihkanJurnalLama();
    echo "\n";
    
    // 2. Generate jurnal untuk transaksi lama
    $transaksi_hasil = generateJurnalTransaksiLama();
    echo "\n";
    
    // 3. Generate jurnal untuk angsuran lama
    $angsuran_hasil = generateJurnalAngsuranLama();
    echo "\n";
    
    // 4. Update semua saldo akun
    $saldo_hasil = updateSemuaSaldoAkunManual();
    echo "\n";
    
    // 5. Tampilkan ringkasan
    echo "=== RINGKASAN PERBAIKAN ===\n";
    echo "Transaksi dijurnalkan: {$transaksi_hasil[0]} sukses, {$transaksi_hasil[1]} gagal\n";
    echo "Angsuran dijurnalkan: {$angsuran_hasil[0]} sukses, {$angsuran_hasil[1]} gagal\n";
    echo "Akun diupdate: {$saldo_hasil['sukses']} sukses, {$saldo_hasil['gagal']} gagal\n";
    echo "\n=== SELESAI ===\n";
    
    return [
        'transaksi_sukses' => $transaksi_hasil[0],
        'transaksi_gagal' => $transaksi_hasil[1],
        'angsuran_sukses' => $angsuran_hasil[0],
        'angsuran_gagal' => $angsuran_hasil[1],
        'akun_sukses' => $saldo_hasil['sukses'],
        'akun_gagal' => $saldo_hasil['gagal']
    ];
}

// Jalankan script jika diakses langsung
if (php_sapi_name() === 'cli') {
    perbaikiDataAkuntansi();
} else {
    // Jika diakses via browser, tampilkan form konfirmasi
    requireLogin();
    
    if (!hasRole(['admin'])) {
        die("Akses ditolak. Hanya admin yang bisa menjalankan script ini.");
    }
    
    if (isset($_GET['run']) && $_GET['run'] == '1') {
        echo "<pre>";
        $hasil = perbaikiDataAkuntansi();
        echo "</pre>";
        
        echo "<div style='margin: 20px;'>";
        echo "<h3>Perbaikan Selesai!</h3>";
        echo "<p>Silakan cek menu <a href='kode-akun-list.php'>Daftar Kode Akun</a> untuk melihat hasilnya.</p>";
        echo "</div>";
    } else {
        ?>
        <!DOCTYPE html>
        <html>
        <head>
            <title>Perbaikan Data Akuntansi</title>
            <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
        </head>
        <body>
            <div class="container mt-5">
                <div class="card">
                    <div class="card-header bg-warning">
                        <h5><i class="fas fa-exclamation-triangle"></i> Perbaikan Data Akuntansi</h5>
                    </div>
                    <div class="card-body">
                        <div class="alert alert-danger">
                            <h5>Peringatan!</h5>
                            <p>Script ini akan:</p>
                            <ul>
                                <li>Menghapus jurnal lama yang terkait dengan transaksi dan angsuran</li>
                                <li>Membuat jurnal baru untuk semua transaksi dan angsuran yang belum memiliki jurnal</li>
                                <li>Menghitung ulang saldo semua akun</li>
                            </ul>
                            <p><strong>Proses ini tidak bisa dibatalkan!</strong></p>
                        </div>
                        
                        <form method="GET">
                            <div class="form-check mb-3">
                                <input class="form-check-input" type="checkbox" id="confirm" required>
                                <label class="form-check-label" for="confirm">
                                    Saya mengerti dan ingin melanjutkan
                                </label>
                            </div>
                            <button type="submit" name="run" value="1" class="btn btn-danger">
                                <i class="fas fa-cogs"></i> Jalankan Perbaikan
                            </button>
                            <a href="dashboard.php" class="btn btn-secondary">Batal</a>
                        </form>
                    </div>
                </div>
            </div>
        </body>
        </html>
        <?php
    }
}
?>