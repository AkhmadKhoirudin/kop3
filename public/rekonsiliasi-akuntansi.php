<?php
require_once '../config/config.php';
require_once '../app/helpers.php';
require_once '../app/akuntansi-functions.php';

// session_start();
requireLogin();

// Cek role - hanya admin yang bisa akses
if (!hasRole(['admin'])) {
    $_SESSION['error'] = "Anda tidak memiliki izin untuk melakukan rekonsiliasi akuntansi!";
    header('Location: dashboard.php');
    exit;
}

$page_title = "Rekonsiliasi Akuntansi";
include '../templates/header.php';

// Handle form submission
$hasil_rekonsiliasi = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validasi CSRF token
    if (!validateCsrfToken($_POST['csrf_token'])) {
        $error = 'Token keamanan tidak valid';
    } else {
        // Jalankan rekonsiliasi
        $hasil_rekonsiliasi = rekonsiliasiAkuntansi();
        
        if ($hasil_rekonsiliasi['status'] === 'sukses') {
            setAlert('success', $hasil_rekonsiliasi['pesan']);
        } else {
            setAlert('error', $hasil_rekonsiliasi['pesan']);
        }
    }
}

// Ambil data summary untuk ditampilkan
$summary_akun = fetchSingle("
    SELECT
        COUNT(*) as total_akun,
        SUM(CASE WHEN saldo_akhir != 0 THEN 1 ELSE 0 END) as akun_ber_saldo,
        SUM(CASE WHEN saldo_akhir = 0 THEN 1 ELSE 0 END) as akun_nol_saldo
    FROM kode_akun
    WHERE is_active = 1
");

$summary_jurnal = fetchSingle("
    SELECT 
        COUNT(*) as total_jurnal,
        SUM(CASE WHEN status = 'Posting' THEN 1 ELSE 0 END) as jurnal_posting,
        SUM(CASE WHEN status = 'Draft' THEN 1 ELSE 0 END) as jurnal_draft
    FROM jurnal
");

$summary_transaksi = fetchSingle("
    SELECT 
        COUNT(*) as total_transaksi,
        SUM(CASE WHEN status = 'Sukses' THEN 1 ELSE 0 END) as transaksi_sukses,
        SUM(CASE WHEN status != 'Sukses' THEN 1 ELSE 0 END) as transaksi_pending
    FROM transaksi
");

$summary_angsuran = fetchSingle("
    SELECT 
        COUNT(*) as total_angsuran,
        SUM(CASE WHEN status = 'Lunas' THEN 1 ELSE 0 END) as angsuran_lunas,
        SUM(CASE WHEN status != 'Lunas' THEN 1 ELSE 0 END) as angsuran_pending
    FROM angsuran
");

// Cek transaksi yang belum memiliki jurnal
$transaksi_belum_jurnal = fetchSingle("
    SELECT COUNT(*) as jumlah
    FROM transaksi t
    LEFT JOIN jurnal j ON j.referensi = t.kode_transaksi
    WHERE j.referensi IS NULL 
    AND t.status = 'Sukses'
    AND t.jenis_transaksi IN ('Setor Tunai', 'Tarik Tunai', 'Transfer Masuk', 'Transfer Keluar')
");

$angsuran_belum_jurnal = fetchSingle("
    SELECT COUNT(*) as jumlah
    FROM angsuran a
    LEFT JOIN jurnal j ON j.referensi = a.kode_transaksi
    WHERE j.referensi IS NULL 
    AND a.status = 'Lunas'
");
?>

<div class="container-fluid">
    <div class="row mb-4">
        <div class="col-12">
            <div class="card shadow">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Rekonsiliasi Akuntansi</h6>
                </div>
                <div class="card-body">
                    <?php showAlert(); ?>
                    
                    <div class="alert alert-info">
                        <h5><i class="fas fa-info-circle"></i> Informasi</h5>
                        <p>Fitur ini akan:</p>
                        <ul>
                            <li>Menghitung ulang saldo semua akun berdasarkan jurnal yang sudah diposting</li>
                            <li>Membuat jurnal otomatis untuk transaksi simpanan yang belum memiliki jurnal</li>
                            <li>Membuat jurnal otomatis untuk angsuran yang belum memiliki jurnal</li>
                            <li>Menyamakan antara data transaksi dengan data akuntansi</li>
                        </ul>
                        <strong>Perhatian:</strong> Proses ini mungkin membutuhkan waktu beberapa menit tergantung jumlah data.
                    </div>
                    
                    <form method="POST" id="formRekonsiliasi">
                        <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">
                        
                        <div class="row">
                            <div class="col-md-3">
                                <div class="card bg-primary text-white">
                                    <div class="card-body text-center">
                                        <h5>Total Akun</h5>
                                        <h3><?= number_format($summary_akun['total_akun']) ?></h3>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="card bg-success text-white">
                                    <div class="card-body text-center">
                                        <h5>Akun Ber Saldo</h5>
                                        <h3><?= number_format($summary_akun['akun_ber_saldo']) ?></h3>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="card bg-warning text-white">
                                    <div class="card-body text-center">
                                        <h5>Akun Nol Saldo</h5>
                                        <h3><?= number_format($summary_akun['akun_nol_saldo']) ?></h3>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="card bg-info text-white">
                                    <div class="card-body text-center">
                                        <h5>Transaksi Belum Jurnal</h5>
                                        <h3><?= number_format($transaksi_belum_jurnal['jumlah']) ?></h3>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row mt-3">
                            <div class="col-md-3">
                                <div class="card bg-secondary text-white">
                                    <div class="card-body text-center">
                                        <h5>Total Jurnal</h5>
                                        <h3><?= number_format($summary_jurnal['total_jurnal']) ?></h3>
                                        <small>Posting: <?= $summary_jurnal['jurnal_posting'] ?>, Draft: <?= $summary_jurnal['jurnal_draft'] ?></small>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="card bg-secondary text-white">
                                    <div class="card-body text-center">
                                        <h5>Total Transaksi</h5>
                                        <h3><?= number_format($summary_transaksi['total_transaksi']) ?></h3>
                                        <small>Sukses: <?= $summary_transaksi['transaksi_sukses'] ?>, Pending: <?= $summary_transaksi['transaksi_pending'] ?></small>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="card bg-secondary text-white">
                                    <div class="card-body text-center">
                                        <h5>Total Angsuran</h5>
                                        <h3><?= number_format($summary_angsuran['total_angsuran']) ?></h3>
                                        <small>Lunas: <?= $summary_angsuran['angsuran_lunas'] ?>, Pending: <?= $summary_angsuran['angsuran_pending'] ?></small>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="card bg-danger text-white">
                                    <div class="card-body text-center">
                                        <h5>Angsuran Belum Jurnal</h5>
                                        <h3><?= number_format($angsuran_belum_jurnal['jumlah']) ?></h3>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <?php if ($transaksi_belum_jurnal['jumlah'] > 0 || $angsuran_belum_jurnal['jumlah'] > 0): ?>
                        <div class="alert alert-warning mt-3">
                            <h5><i class="fas fa-exclamation-triangle"></i> Perhatian</h5>
                            <p>Ada <?= $transaksi_belum_jurnal['jumlah'] ?> transaksi dan <?= $angsuran_belum_jurnal['jumlah'] ?> angsuran yang belum memiliki jurnal.</p>
                            <p>Silakan klik tombol "Proses Rekonsiliasi" di bawah untuk memperbaiki masalah ini.</p>
                        </div>
                        <?php endif; ?>
                        
                        <div class="d-flex justify-content-center mt-4">
                            <button type="submit" class="btn btn-primary btn-lg" onclick="return confirm('Apakah Anda yakin ingin memproses rekonsiliasi akuntansi? Proses ini mungkin membutuhkan waktu beberapa menit.')">
                                <i class="fas fa-sync-alt"></i> Proses Rekonsiliasi
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
    
    <?php if ($hasil_rekonsiliasi): ?>
    <div class="row">
        <div class="col-12">
            <div class="card shadow">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Hasil Rekonsiliasi</h6>
                </div>
                <div class="card-body">
                    <?php if ($hasil_rekonsiliasi['status'] === 'sukses'): ?>
                        <div class="alert alert-success">
                            <h5><i class="fas fa-check-circle"></i> Sukses</h5>
                            <p><?= $hasil_rekonsiliasi['pesan'] ?></p>
                        </div>
                        
                        <table class="table table-bordered">
                            <tr>
                                <td>Total Akun Diupdate</td>
                                <td class="text-end"><strong><?= $hasil_rekonsiliasi['detail']['akun_diupdate'] ?></strong></td>
                            </tr>
                            <tr>
                                <td>Jurnal Transaksi Dibuat</td>
                                <td class="text-end"><strong><?= $hasil_rekonsiliasi['detail']['jurnal_transaksi_dibuat'] ?></strong></td>
                            </tr>
                            <tr>
                                <td>Jurnal Angsuran Dibuat</td>
                                <td class="text-end"><strong><?= $hasil_rekonsiliasi['detail']['jurnal_angsuran_dibuat'] ?></strong></td>
                            </tr>
                            <tr>
                                <td>Total Transaksi Belum Jurnal</td>
                                <td class="text-end"><strong><?= $hasil_rekonsiliasi['detail']['total_transaksi_belum_jurnal'] ?></strong></td>
                            </tr>
                            <tr>
                                <td>Total Angsuran Belum Jurnal</td>
                                <td class="text-end"><strong><?= $hasil_rekonsiliasi['detail']['total_angsuran_belum_jurnal'] ?></strong></td>
                            </tr>
                        </table>
                        
                        <div class="alert alert-info mt-3">
                            <h5><i class="fas fa-info-circle"></i> Selanjutnya</h5>
                            <p>Silakan cek kembali menu:</p>
                            <ul>
                                <li><a href="kode-akun-list.php" class="btn btn-sm btn-outline-primary">Daftar Kode Akun</a> - untuk melihat saldo akun yang sudah diperbarui</li>
                                <li><a href="neraca.php" class="btn btn-sm btn-outline-primary">Neraca</a> - untuk melihat laporan neraca yang sudah balance</li>
                                <li><a href="buku-besar.php" class="btn btn-sm btn-outline-primary">Buku Besar</a> - untuk melihat detail transaksi per akun</li>
                            </ul>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-danger">
                            <h5><i class="fas fa-times-circle"></i> Error</h5>
                            <p><?= $hasil_rekonsiliasi['pesan'] ?></p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<script>
// Animasi loading saat submit form
document.getElementById('formRekonsiliasi').addEventListener('submit', function() {
    var submitButton = this.querySelector('button[type="submit"]');
    submitButton.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Memproses...';
    submitButton.disabled = true;
});
</script>

<?php include '../templates/footer.php'; ?>