<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../app/helpers.php';

// session_start();
requireLogin();

// Ambil ID angsuran dari parameter
$angsuran_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($angsuran_id <= 0) {
    setAlert('danger', 'ID angsuran tidak valid');
    header('Location: angsuran-list.php');
    exit;
}

try {
    $db = getDbConnection();
    
    // Query untuk mengambil detail angsuran
    $query = "SELECT
                an.*,
                p.nomor_pembiayaan,
                p.jumlah_pembiayaan,
                p.jangka_waktu,
                p.margin,
                p.angsuran_pokok,
                p.angsuran_margin as angsuran_bunga,
                p.total_angsuran,
                a.nomor_anggota,
                a.nama_lengkap,
                a.alamat,
                a.telepon,
                pp.kode_produk,
                pp.nama_produk,
                u.username as nama_user
              FROM angsuran an
              JOIN pembiayaan p ON an.pembiayaan_id = p.id
              JOIN anggota a ON p.anggota_id = a.id
              JOIN produk_pembiayaan pp ON p.produk_pembiayaan_id = pp.id
              JOIN users u ON an.user_id = u.id
              WHERE an.id = :angsuran_id";
    
    $stmt = $db->prepare($query);
    $stmt->execute(['angsuran_id' => $angsuran_id]);
    $angsuran = $stmt->fetch();
    
    if (!$angsuran) {
        setAlert('danger', 'Angsuran tidak ditemukan');
        header('Location: angsuran-list.php');
        exit;
    }
    
} catch (PDOException $e) {
    setAlert('danger', 'Gagal mengambil data angsuran: ' . $e->getMessage());
    header('Location: angsuran-list.php');
    exit;
}

$title = 'Detail Angsuran';
require_once __DIR__ . '/../templates/header.php';
?>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card shadow-sm">
                <div class="card-header bg-info text-white">
                    <h5 class="mb-0">
                        <i class="fas fa-receipt me-2"></i>Detail Angsuran
                    </h5>
                </div>
                <div class="card-body">
                    <?php showAlert(); ?>
                    
                    <div class="row mb-4">
                        <div class="col-md-6">
                            <table class="table table-borderless">
                                <tr>
                                    <td width="40%"><strong>Kode Transaksi</strong></td>
                                    <td><?= htmlspecialchars($angsuran['kode_transaksi']) ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Tanggal Bayar</strong></td>
                                    <td><?= date('d/m/Y H:i', strtotime($angsuran['tanggal_bayar'])) ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Angsuran Ke</strong></td>
                                    <td><?= $angsuran['angsuran_ke'] ?> dari <?= $angsuran['jangka_waktu'] ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Status</strong></td>
                                    <td>
                                        <?php if ($angsuran['status'] == 'Lunas'): ?>
                                            <span class="badge bg-success">Lunas</span>
                                        <?php elseif ($angsuran['status'] == 'Pending'): ?>
                                            <span class="badge bg-warning">Pending</span>
                                        <?php else: ?>
                                            <span class="badge bg-danger">Gagal</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            </table>
                        </div>
                        <div class="col-md-6">
                            <table class="table table-borderless">
                                <tr>
                                    <td width="40%"><strong>Nomor Pembiayaan</strong></td>
                                    <td><?= htmlspecialchars($angsuran['nomor_pembiayaan']) ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Anggota</strong></td>
                                    <td><?= htmlspecialchars($angsuran['nomor_anggota'] . ' - ' . $angsuran['nama_lengkap']) ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Produk</strong></td>
                                    <td><?= htmlspecialchars($angsuran['kode_produk'] . ' - ' . $angsuran['nama_produk']) ?></td>
                                </tr>
                                <tr>
                                    <td><strong>User Input</strong></td>
                                    <td><?= htmlspecialchars($angsuran['nama_user']) ?></td>
                                </tr>
                            </table>
                        </div>
                    </div>
                    
                    <div class="row mb-4">
                        <div class="col-md-12">
                            <h6 class="text-muted mb-3">Rincian Angsuran</h6>
                            <table class="table table-bordered">
                                <thead class="table-light">
                                    <tr>
                                        <th>Deskripsi</th>
                                        <th class="text-end">Jumlah</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <td>Angsuran Pokok</td>
                                        <td class="text-end">Rp <?= number_format($angsuran['jumlah_pokok'], 0, ',', '.') ?></td>
                                    </tr>
                                    <tr>
                                        <td>Angsuran Bunga</td>
                                        <td class="text-end">Rp <?= number_format($angsuran['jumlah_bunga'], 0, ',', '.') ?></td>
                                    </tr>
                                    <tr class="table-info">
                                        <td><strong>Total Angsuran</strong></td>
                                        <td class="text-end"><strong>Rp <?= number_format($angsuran['total_angsuran'], 0, ',', '.') ?></strong></td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    
                    <div class="row mb-4">
                        <div class="col-md-12">
                            <h6 class="text-muted mb-3">Informasi Pembiayaan</h6>
                            <div class="row">
                                <div class="col-md-6">
                                    <table class="table table-sm">
                                        <tr>
                                            <td width="50%"><strong>Jumlah Pembiayaan</strong></td>
                                            <td>Rp <?= number_format($angsuran['jumlah_pembiayaan'], 0, ',', '.') ?></td>
                                        </tr>
                                        <tr>
                                            <td><strong>Jangka Waktu</strong></td>
                                            <td><?= $angsuran['jangka_waktu'] ?> bulan</td>
                                        </tr>
                                        <tr>
                                            <td><strong>Suku Bunga</strong></td>
                                            <td><?= $angsuran['margin'] ?>% per tahun</td>
                                        </tr>
                                    </table>
                                </div>
                                <div class="col-md-6">
                                    <table class="table table-sm">
                                        <tr>
                                            <td width="50%"><strong>Angsuran Pokok</strong></td>
                                            <td>Rp <?= number_format($angsuran['angsuran_pokok'], 0, ',', '.') ?></td>
                                        </tr>
                                        <tr>
                                            <td><strong>Angsuran Bunga</strong></td>
                                            <td>Rp <?= number_format($angsuran['angsuran_bunga'], 0, ',', '.') ?></td>
                                        </tr>
                                        <tr>
                                            <td><strong>Total Angsuran</strong></td>
                                            <td>Rp <?= number_format($angsuran['total_angsuran'], 0, ',', '.') ?></td>
                                        </tr>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    
                    <div class="d-flex justify-content-between">
                        <a href="angsuran-list.php" class="btn btn-secondary">
                            <i class="fas fa-arrow-left"></i> Kembali ke Daftar
                        </a>
                        <div>
                            <a href="pembiayaan-detail.php?id=<?= $angsuran['pembiayaan_id'] ?>" class="btn btn-info me-2">
                                <i class="fas fa-eye"></i> Lihat Pembiayaan
                            </a>
                            <button type="button" class="btn btn-primary" onclick="window.print()">
                                <i class="fas fa-print"></i> Cetak
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../templates/footer.php'; ?>