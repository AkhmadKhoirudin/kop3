<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../app/helpers.php';

// session_start();
requireLogin();

// Ambil ID pembiayaan dari parameter
$pembiayaan_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($pembiayaan_id <= 0) {
    setAlert('danger', 'ID pembiayaan tidak valid');
    header('Location: pembiayaan-list.php');
    exit;
}

try {
    $db = getDbConnection();
    
    // Query untuk mengambil detail pembiayaan
    $query = "SELECT
                p.*,
                a.nomor_anggota,
                a.nama_lengkap,
                a.alamat,
                a.telepon,
                a.email,
                pp.kode_produk,
                pp.nama_produk
              FROM pembiayaan p
              JOIN anggota a ON p.anggota_id = a.id
              JOIN produk_pembiayaan pp ON p.produk_pembiayaan_id = pp.id
              WHERE p.id = :pembiayaan_id";
    
    $stmt = $db->prepare($query);
    $stmt->execute(['pembiayaan_id' => $pembiayaan_id]);
    $pembiayaan = $stmt->fetch();
    
    if (!$pembiayaan) {
        setAlert('danger', 'Pembiayaan tidak ditemukan');
        header('Location: pembiayaan-list.php');
        exit;
    }
    
    // Ambil riwayat angsuran
    $angsuran_query = "SELECT * FROM angsuran 
                       WHERE pembiayaan_id = :pembiayaan_id 
                       ORDER BY angsuran_ke ASC";
    
    $angsuran_stmt = $db->prepare($angsuran_query);
    $angsuran_stmt->execute(['pembiayaan_id' => $pembiayaan_id]);
    $angsuran = $angsuran_stmt->fetchAll();
    
} catch (PDOException $e) {
    setAlert('danger', 'Gagal mengambil data pembiayaan: ' . $e->getMessage());
    header('Location: pembiayaan-list.php');
    exit;
}

$title = 'Detail Pembiayaan';
require_once __DIR__ . '/../templates/header.php';
?>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card shadow-sm">
                <div class="card-header bg-info text-white">
                    <h5 class="mb-0">
                        <i class="fas fa-hand-holding-usd me-2"></i>Detail Pembiayaan
                    </h5>
                </div>
                <div class="card-body">
                    <?php showAlert(); ?>
                    
                    <div class="row mb-4">
                        <div class="col-md-6">
                            <table class="table table-borderless">
                                <tr>
                                    <td width="40%"><strong>Nomor Pembiayaan</strong></td>
                                    <td><?= htmlspecialchars($pembiayaan['nomor_pembiayaan']) ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Anggota</strong></td>
                                    <td><?= htmlspecialchars($pembiayaan['nomor_anggota'] . ' - ' . $pembiayaan['nama_lengkap']) ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Alamat</strong></td>
                                    <td><?= htmlspecialchars($pembiayaan['alamat']) ?></td>
                                </tr>
                                <tr>
                                    <td><strong>No. Telp</strong></td>
                                    <td><?= htmlspecialchars($pembiayaan['telepon']) ?></td>
                                </tr>
                            </table>
                        </div>
                        <div class="col-md-6">
                            <table class="table table-borderless">
                                <tr>
                                    <td width="40%"><strong>Produk</strong></td>
                                    <td><?= htmlspecialchars($pembiayaan['kode_produk'] . ' - ' . $pembiayaan['nama_produk']) ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Jumlah Pembiayaan</strong></td>
                                    <td><strong>Rp <?= number_format($pembiayaan['jumlah_pembiayaan'], 0, ',', '.') ?></strong></td>
                                </tr>
                                <tr>
                                    <td><strong>Suku Bunga</strong></td>
                                    <td><?= $pembiayaan['margin'] ?>% per tahun</td>
                                </tr>
                                <tr>
                                    <td><strong>Status</strong></td>
                                    <td>
                                        <?php if ($pembiayaan['status_pembiayaan'] == 'Aktif'): ?>
                                            <span class="badge bg-success">Aktif</span>
                                        <?php elseif ($pembiayaan['status_pembiayaan'] == 'Lunas'): ?>
                                            <span class="badge bg-primary">Lunas</span>
                                        <?php else: ?>
                                            <span class="badge bg-danger">Macet</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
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
                                            <td width="50%"><strong>Jangka Waktu</strong></td>
                                            <td><?= $pembiayaan['jangka_waktu'] ?> bulan</td>
                                        </tr>
                                        <tr>
                                            <td><strong>Tanggal Pencairan</strong></td>
                                            <td><?= date('d/m/Y', strtotime($pembiayaan['tanggal_pencairan'])) ?></td>
                                        </tr>
                                        <tr>
                                            <td><strong>Tanggal Jatuh Tempo</strong></td>
                                            <td><?= date('d/m/Y', strtotime($pembiayaan['tanggal_jatuh_tempo'])) ?></td>
                                        </tr>
                                        <tr>
                                            <td><strong>Angsuran Ke</strong></td>
                                            <td><?= $pembiayaan['angsuran_ke'] ?> dari <?= $pembiayaan['jangka_waktu'] ?></td>
                                        </tr>
                                    </table>
                                </div>
                                <div class="col-md-6">
                                    <table class="table table-sm">
                                        <tr>
                                            <td width="50%"><strong>Angsuran Pokok</strong></td>
                                            <td>Rp <?= number_format($pembiayaan['angsuran_pokok'], 0, ',', '.') ?></td>
                                        </tr>
                                        <tr>
                                            <td><strong>Angsuran Bunga</strong></td>
                                            <td>Rp <?= number_format($pembiayaan['angsuran_margin'], 0, ',', '.') ?></td>
                                        </tr>
                                        <tr>
                                            <td><strong>Total Angsuran</strong></td>
                                            <td>Rp <?= number_format($pembiayaan['total_angsuran'], 0, ',', '.') ?></td>
                                        </tr>
                                        <tr>
                                            <td><strong>Sisa Pokok</strong></td>
                                            <td><strong>Rp <?= number_format($pembiayaan['sisa_pokok'], 0, ',', '.') ?></strong></td>
                                        </tr>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row mb-4">
                        <div class="col-md-12">
                            <h6 class="text-muted mb-3">Informasi Tambahan</h6>
                            <div class="row">
                                <div class="col-md-6">
                                    <table class="table table-sm">
                                        <tr>
                                            <td width="50%"><strong>Jaminan</strong></td>
                                            <td><?= htmlspecialchars($pembiayaan['jaminan']) ?></td>
                                        </tr>
                                        <tr>
                                            <td><strong>Keterangan</strong></td>
                                            <td><?= htmlspecialchars($pembiayaan['keterangan'] ?: '-') ?></td>
                                        </tr>
                                    </table>
                                </div>
                                <div class="col-md-6">
                                    <table class="table table-sm">
                                        <tr>
                                            <td width="50%"><strong>Tanggal Input</strong></td>
                                            <td><?= date('d/m/Y H:i', strtotime($pembiayaan['created_at'])) ?></td>
                                        </tr>
                                        <tr>
                                            <td><strong>Terakhir Update</strong></td>
                                            <td><?= date('d/m/Y H:i', strtotime($pembiayaan['updated_at'])) ?></td>
                                        </tr>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row mb-4">
                        <div class="col-md-12">
                            <h6 class="text-muted mb-3">Riwayat Angsuran</h6>
                            <?php if (empty($angsuran)): ?>
                                <div class="alert alert-info">Belum ada angsuran</div>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table table-sm">
                                        <thead class="table-light">
                                            <tr>
                                                <th>Ke</th>
                                                <th>Kode Transaksi</th>
                                                <th>Tanggal</th>
                                                <th>Pokok</th>
                                                <th>Bunga</th>
                                                <th>Total</th>
                                                <th>Status</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($angsuran as $a): ?>
                                                <tr>
                                                    <td><?= $a['angsuran_ke'] ?></td>
                                                    <td><?= htmlspecialchars($a['kode_transaksi']) ?></td>
                                                    <td><?= date('d/m/Y', strtotime($a['tanggal_bayar'])) ?></td>
                                                    <td class="text-end">Rp <?= number_format($a['jumlah_pokok'], 0, ',', '.') ?></td>
                                                    <td class="text-end">Rp <?= number_format($a['jumlah_bunga'], 0, ',', '.') ?></td>
                                                    <td class="text-end"><strong>Rp <?= number_format($a['total_angsuran'], 0, ',', '.') ?></strong></td>
                                                    <td>
                                                        <?php if ($a['status'] == 'Lunas'): ?>
                                                            <span class="badge bg-success">Lunas</span>
                                                        <?php else: ?>
                                                            <span class="badge bg-warning">Pending</span>
                                                        <?php endif; ?>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <div class="d-flex justify-content-between">
                        <a href="pembiayaan-list.php" class="btn btn-secondary">
                            <i class="fas fa-arrow-left"></i> Kembali ke Daftar
                        </a>
                        <div>
                            <?php if ($pembiayaan['status_pembiayaan'] == 'Aktif'): ?>
                                <a href="angsuran-bayar.php?pembiayaan_id=<?= $pembiayaan['id'] ?>" class="btn btn-success me-2">
                                    <i class="fas fa-money-bill-wave"></i> Bayar Angsuran
                                </a>
                            <?php endif; ?>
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