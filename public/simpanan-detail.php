<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../app/helpers.php';

// session_start();
requireLogin();

// Ambil ID rekening dari parameter
$rekening_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($rekening_id <= 0) {
    setAlert('danger', 'ID rekening tidak valid');
    header('Location: simpanan-list.php');
    exit;
}

try {
    $db = getDbConnection();
    
    // Query untuk mengambil detail rekening
    $query = "SELECT 
                rs.*,
                a.nomor_anggota,
                a.nama_lengkap,
                a.alamat,
                a.telepon,
                a.email,
                ps.kode_produk,
                ps.nama_produk,
                ps.bunga_pertahun,
                ps.minimal_setoran,
                ps.biaya_admin_bulanan as biaya_administrasi,
                u.username as nama_user
              FROM rekening_simpanan rs
              JOIN anggota a ON rs.anggota_id = a.id
              JOIN produk_simpanan ps ON rs.produk_simpanan_id = ps.id
              JOIN users u ON a.user_id = u.id
              WHERE rs.id = :rekening_id";
    
    $stmt = $db->prepare($query);
    $stmt->execute(['rekening_id' => $rekening_id]);
    $rekening = $stmt->fetch();
    
    if (!$rekening) {
        setAlert('danger', 'Rekening tidak ditemukan');
        header('Location: simpanan-list.php');
        exit;
    }
    
    // Ambil transaksi terakhir
    $transaksi_query = "SELECT * FROM transaksi 
                       WHERE rekening_simpanan_id = :rekening_id 
                       ORDER BY tanggal_transaksi DESC, id DESC 
                       LIMIT 10";
    
    $transaksi_stmt = $db->prepare($transaksi_query);
    $transaksi_stmt->execute(['rekening_id' => $rekening_id]);
    $transaksi = $transaksi_stmt->fetchAll();
    
} catch (PDOException $e) {
    setAlert('danger', 'Gagal mengambil data rekening: ' . $e->getMessage());
    header('Location: simpanan-list.php');
    exit;
}

$title = 'Detail Rekening Simpanan';
require_once __DIR__ . '/../templates/header.php';
?>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card shadow-sm">
                <div class="card-header bg-info text-white">
                    <h5 class="mb-0">
                        <i class="fas fa-wallet me-2"></i>Detail Rekening Simpanan
                    </h5>
                </div>
                <div class="card-body">
                    <?php showAlert(); ?>
                    
                    <div class="row mb-4">
                        <div class="col-md-6">
                            <table class="table table-borderless">
                                <tr>
                                    <td width="30%"><strong>Nomor Rekening</strong></td>
                                    <td><?= htmlspecialchars($rekening['nomor_rekening']) ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Anggota</strong></td>
                                    <td><?= htmlspecialchars($rekening['nomor_anggota'] . ' - ' . $rekening['nama_lengkap']) ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Alamat</strong></td>
                                    <td><?= htmlspecialchars($rekening['alamat']) ?></td>
                                </tr>
                                <tr>
                                    <td><strong>No. Telp</strong></td>
                                    <td><?= htmlspecialchars($rekening['telepon']) ?></td>
                                </tr>
                            </table>
                        </div>
                        <div class="col-md-6">
                            <table class="table table-borderless">
                                <tr>
                                    <td width="30%"><strong>Produk</strong></td>
                                    <td><?= htmlspecialchars($rekening['kode_produk'] . ' - ' . $rekening['nama_produk']) ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Saldo</strong></td>
                                    <td><strong>Rp <?= number_format($rekening['saldo'], 0, ',', '.') ?></strong></td>
                                </tr>
                                <tr>
                                    <td><strong>Suku Bunga</strong></td>
                                    <td><?= $rekening['bunga_pertahun'] ?>% per tahun</td>
                                </tr>
                                <tr>
                                    <td><strong>Status</strong></td>
                                    <td>
                                        <?php if ($rekening['status_rekening'] == 'Aktif'): ?>
                                            <span class="badge bg-success">Aktif</span>
                                        <?php elseif ($rekening['status_rekening'] == 'Tutup'): ?>
                                            <span class="badge bg-danger">Tutup</span>
                                        <?php else: ?>
                                            <span class="badge bg-warning">Diblokir</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            </table>
                        </div>
                    </div>
                    
                    <div class="row mb-4">
                        <div class="col-md-12">
                            <div class="alert alert-info">
                                <h6 class="alert-heading">Informasi Rekening</h6>
                                <div class="row">
                                    <div class="col-md-6">
                                        <p><strong>Tanggal Buka:</strong> <?= date('d/m/Y', strtotime($rekening['tanggal_buka'])) ?></p>
                                        <p><strong>Minimal Setoran:</strong> Rp <?= number_format($rekening['minimal_setoran'], 0, ',', '.') ?></p>
                                    </div>
                                    <div class="col-md-6">
                                        <p><strong>Biaya Administrasi:</strong> Rp <?= number_format($rekening['biaya_administrasi'], 0, ',', '.') ?></p>
                                        <p><strong>User Input:</strong> <?= htmlspecialchars($rekening['nama_user']) ?></p>
                                    </div>
                                </div>
                                <?php if ($rekening['keterangan']): ?>
                                    <p><strong>Keterangan:</strong> <?= htmlspecialchars($rekening['keterangan']) ?></p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-12">
                            <h6 class="text-muted mb-3">Transaksi Terakhir</h6>
                            <?php if (empty($transaksi)): ?>
                                <div class="alert alert-info">Belum ada transaksi</div>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table table-sm">
                                        <thead class="table-light">
                                            <tr>
                                                <th>Tanggal</th>
                                                <th>Kode Transaksi</th>
                                                <th>Jenis</th>
                                                <th>Jumlah</th>
                                                <th>Saldo Akhir</th>
                                                <th>Keterangan</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($transaksi as $t): ?>
                                                <tr>
                                                    <td><?= date('d/m/Y H:i', strtotime($t['tanggal_transaksi'])) ?></td>
                                                    <td><?= htmlspecialchars($t['kode_transaksi']) ?></td>
                                                    <td><?= htmlspecialchars($t['jenis_transaksi']) ?></td>
                                                    <td class="text-end">
                                                        <?php if (strpos($t['jenis_transaksi'], 'Setor') !== false || strpos($t['jenis_transaksi'], 'Awal') !== false): ?>
                                                            <span class="text-success">+ Rp <?= number_format($t['jumlah'], 0, ',', '.') ?></span>
                                                        <?php else: ?>
                                                            <span class="text-danger">- Rp <?= number_format($t['jumlah'], 0, ',', '.') ?></span>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td class="text-end">Rp <?= number_format($t['saldo_sesudah'], 0, ',', '.') ?></td>
                                                    <td><?= htmlspecialchars($t['keterangan'] ?: '-') ?></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <div class="d-flex justify-content-between mt-4">
                        <a href="simpanan-list.php" class="btn btn-secondary">
                            <i class="fas fa-arrow-left"></i> Kembali ke Daftar
                        </a>
                        <div>
                            <?php if ($rekening['status_rekening'] == 'Aktif'): ?>
                                <a href="transaksi-setor.php?rekening_id=<?= $rekening['id'] ?>" class="btn btn-success me-2">
                                    <i class="fas fa-plus"></i> Setor Tunai
                                </a>
                                <a href="transaksi-tarik.php?rekening_id=<?= $rekening['id'] ?>" class="btn btn-warning me-2">
                                    <i class="fas fa-minus"></i> Tarik Tunai
                                </a>
                                <a href="simpanan-tutup.php?id=<?= $rekening['id'] ?>" class="btn btn-danger">
                                    <i class="fas fa-times"></i> Tutup Rekening
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../templates/footer.php'; ?>