<?php
require_once '../config/config.php';
require_once '../app/helpers.php';
require_once '../app/akuntansi-functions.php';

// Test fungsi akuntansi
echo "<h1>Test Fungsi Akuntansi</h1>";

// Test hitung saldo akun
echo "<h2>Test hitungSaldoAkunDariJurnal()</h2>";
$akun_kas = fetchSingle("SELECT * FROM kode_akun WHERE kode_akun = '111'");
if ($akun_kas) {
    $saldo_kas = hitungSaldoAkunDariJurnal($akun_kas['id']);
    echo "Saldo Kas (111): " . formatRupiah($saldo_kas) . "<br>";
}

// Test update saldo akun
echo "<h2>Test updateSaldoAkun()</h2>";
if ($akun_kas) {
    $result = updateSaldoAkun($akun_kas['id']);
    echo "Update saldo kas: " . ($result ? "BERHASIL" : "GAGAL") . "<br>";
}

// Test transaksi yang belum punya jurnal
echo "<h2>Test Transaksi Belum Jurnal</h2>";
$transaksi_belum_jurnal = fetchAll("
    SELECT t.id, t.kode_transaksi, t.jenis_transaksi, t.jumlah
    FROM transaksi t
    LEFT JOIN jurnal j ON j.referensi = t.kode_transaksi
    WHERE j.referensi IS NULL 
    AND t.status = 'Sukses'
    AND t.jenis_transaksi IN ('Setor Tunai', 'Tarik Tunai')
    LIMIT 5
");

echo "Jumlah transaksi belum jurnal: " . count($transaksi_belum_jurnal) . "<br>";
foreach ($transaksi_belum_jurnal as $t) {
    echo "- {$t['kode_transaksi']} ({$t['jenis_transaksi']}) : " . formatRupiah($t['jumlah']) . "<br>";
}

// Test generate jurnal untuk 1 transaksi
if (count($transaksi_belum_jurnal) > 0) {
    echo "<h2>Test generateJurnalTransaksiSimpanan()</h2>";
    $transaksi_id = $transaksi_belum_jurnal[0]['id'];
    $result = generateJurnalTransaksiSimpanan($transaksi_id);
    echo "Generate jurnal untuk transaksi {$transaksi_belum_jurnal[0]['kode_transaksi']}: " . ($result ? "BERHASIL" : "GAGAL") . "<br>";
}

// Test angsuran yang belum punya jurnal
echo "<h2>Test Angsuran Belum Jurnal</h2>";
$angsuran_belum_jurnal = fetchAll("
    SELECT a.id, a.kode_transaksi, a.jumlah_pokok, a.jumlah_bunga, a.total_angsuran
    FROM angsuran a
    LEFT JOIN jurnal j ON j.referensi = a.kode_transaksi
    WHERE j.referensi IS NULL 
    AND a.status = 'Lunas'
    LIMIT 5
");

echo "Jumlah angsuran belum jurnal: " . count($angsuran_belum_jurnal) . "<br>";
foreach ($angsuran_belum_jurnal as $a) {
    echo "- {$a['kode_transaksi']} : Pokok " . formatRupiah($a['jumlah_pokok']) . ", Bunga " . formatRupiah($a['jumlah_bunga']) . ", Total " . formatRupiah($a['total_angsuran']) . "<br>";
}

// Test rekonsiliasi lengkap
echo "<h2>Test rekonsiliasiAkuntansi()</h2>";
$hasil = rekonsiliasiAkuntansi();
echo "Status: {$hasil['status']}<br>";
echo "Pesan: {$hasil['pesan']}<br>";
if (isset($hasil['detail'])) {
    echo "Detail:<br>";
    foreach ($hasil['detail'] as $key => $value) {
        echo "- $key: $value<br>";
    }
}

echo "<hr>";
echo "<p><a href='dashboard.php'>Kembali ke Dashboard</a></p>";
?>