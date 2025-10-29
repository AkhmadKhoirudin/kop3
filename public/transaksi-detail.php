<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../app/helpers.php';

// session_start();
requireLogin();

// Ambil ID transaksi dari parameter
$transaksi_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($transaksi_id <= 0) {
    setAlert('danger', 'ID transaksi tidak valid');
    header('Location: transaksi-list.php');
    exit;
}

try {
    $db = getDbConnection();
    
    // Query untuk mengambil detail transaksi
    $query = "SELECT 
                t.*,
                a.nomor_anggota,
                a.nama_lengkap,
                ps.nama_produk,
                rs.nomor_rekening,
                u.username as nama_user
              FROM transaksi t
              JOIN anggota a ON t.anggota_id = a.id
              JOIN rekening_simpanan rs ON t.rekening_simpanan_id = rs.id
              JOIN produk_simpanan ps ON rs.produk_simpanan_id = ps.id
              JOIN users u ON t.user_id = u.id
              WHERE t.id = :transaksi_id";
    
    $stmt = $db->prepare($query);
    $stmt->execute(['transaksi_id' => $transaksi_id]);
    $transaksi = $stmt->fetch();
    
    if (!$transaksi) {
        setAlert('danger', 'Transaksi tidak ditemukan');
        header('Location: transaksi-list.php');
        exit;
    }
    
} catch (PDOException $e) {
    setAlert('danger', 'Gagal mengambil data transaksi: ' . $e->getMessage());
    header('Location: transaksi-list.php');
    exit;
}

$title = 'Detail Transaksi';
require_once __DIR__ . '/../templates/header.php';
?>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card shadow-sm">
                <div class="card-header bg-info text-white">
                    <h5 class="mb-0">
                        <i class="fas fa-receipt me-2"></i>Detail Transaksi
                    </h5>
                </div>
                <div class="card-body">
                    <?php showAlert(); ?>
                    
                    <div class="row mb-4">
                        <div class="col-md-6">
                            <table class="table table-borderless">
                                <tr>
                                    <td width="30%"><strong>Kode Transaksi</strong></td>
                                    <td><?= htmlspecialchars($transaksi['kode_transaksi']) ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Tanggal</strong></td>
                                    <td><?= date('d/m/Y H:i', strtotime($transaksi['tanggal_transaksi'])) ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Jenis Transaksi</strong></td>
                                    <td><?= htmlspecialchars($transaksi['jenis_transaksi']) ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Status</strong></td>
                                    <td>
                                        <?php if ($transaksi['status'] == 'Sukses'): ?>
                                            <span class="badge bg-success">Sukses</span>
                                        <?php elseif ($transaksi['status'] == 'Pending'): ?>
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
                                    <td width="30%"><strong>Anggota</strong></td>
                                    <td><?= htmlspecialchars($transaksi['nomor_anggota'] . ' - ' . $transaksi['nama_lengkap']) ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Rekening</strong></td>
                                    <td><?= htmlspecialchars($transaksi['nomor_rekening'] . ' - ' . $transaksi['nama_produk']) ?></td>
                                </tr>
                                <tr>
                                    <td><strong>User</strong></td>
                                    <td><?= htmlspecialchars($transaksi['nama_user']) ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Keterangan</strong></td>
                                    <td><?= htmlspecialchars($transaksi['keterangan'] ?: '-') ?></td>
                                </tr>
                            </table>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-12">
                            <h6 class="text-muted mb-3">Rincian Transaksi</h6>
                            <table class="table table-bordered">
                                <thead class="table-light">
                                    <tr>
                                        <th>Deskripsi</th>
                                        <th class="text-end">Jumlah</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <td>Saldo Sebelum Transaksi</td>
                                        <td class="text-end">Rp <?= number_format($transaksi['saldo_sebelum'], 0, ',', '.') ?></td>
                                    </tr>
                                    <tr>
                                        <td>Jumlah <?= $transaksi['jenis_transaksi'] ?></td>
                                        <td class="text-end">
                                            <?php if (strpos($transaksi['jenis_transaksi'], 'Setor') !== false): ?>
                                                <span class="text-success">+ Rp <?= number_format($transaksi['jumlah'], 0, ',', '.') ?></span>
                                            <?php else: ?>
                                                <span class="text-danger">- Rp <?= number_format($transaksi['jumlah'], 0, ',', '.') ?></span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <tr class="table-info">
                                        <td><strong>Saldo Setelah Transaksi</strong></td>
                                        <td class="text-end"><strong>Rp <?= number_format($transaksi['saldo_sesudah'], 0, ',', '.') ?></strong></td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    
                    <div class="d-flex justify-content-between mt-4">
                        <a href="transaksi-list.php" class="btn btn-secondary">
                            <i class="fas fa-arrow-left"></i> Kembali ke Daftar
                        </a>
                        <div>
                            <a href="transaksi-setor.php" class="btn btn-success me-2">
                                <i class="fas fa-plus"></i> Transaksi Baru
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