<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../app/helpers.php';

// session_start();
requireLogin();

$title = 'Data Penarikan Tunai';
require_once __DIR__ . '/../templates/header.php';

// Ambil data penarikan secara spesifik
try {
    $db = getDbConnection();
    
    // Query untuk mendapatkan data penarikan
    $query = "SELECT t.*, a.nama_lengkap, a.nomor_anggota, rs.nomor_rekening, ps.nama_produk
              FROM transaksi t 
              JOIN anggota a ON t.anggota_id = a.id 
              JOIN rekening_simpanan rs ON t.rekening_simpanan_id = rs.id 
              JOIN produk_simpanan ps ON rs.produk_simpanan_id = ps.id
              WHERE t.jenis_transaksi = 'Tarik Tunai'
              ORDER BY t.tanggal_transaksi DESC, t.id DESC";
    
    $stmt = $db->query($query);
    $penarikan = $stmt->fetchAll();
    
    // Hitung statistik
    $statsQuery = "SELECT 
                    COUNT(*) as total_penarikan,
                    SUM(jumlah) as total_nominal,
                    AVG(jumlah) as rata_rata,
                    DATE(tanggal_transaksi) as tanggal
                   FROM transaksi 
                   WHERE jenis_transaksi = 'Tarik Tunai'
                   GROUP BY DATE(tanggal_transaksi)
                   ORDER BY tanggal DESC
                   LIMIT 30";
    
    $statsStmt = $db->query($statsQuery);
    $statistik = $statsStmt->fetchAll();
    
} catch (PDOException $e) {
    $error = "Gagal mengambil data penarikan: " . $e->getMessage();
    $penarikan = [];
    $statistik = [];
}
?>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card shadow-sm">
                <div class="card-header bg-warning text-dark">
                    <div class="row align-items-center">
                        <div class="col">
                            <h5 class="mb-0">
                                <i class="fas fa-minus-circle me-2"></i>Data Penarikan Tunai
                            </h5>
                        </div>
                        <div class="col-auto">
                            <a href="transaksi-tarik.php" class="btn btn-dark btn-sm">
                                <i class="fas fa-plus me-1"></i>Tambah Penarikan
                            </a>
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    <?php if (isset($error)): ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <i class="fas fa-exclamation-triangle me-2"></i><?= $error ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <!-- Statistik Penarikan -->
                    <?php if (!empty($statistik)): ?>
                        <div class="row mb-4">
                            <div class="col-md-4">
                                <div class="card border-warning">
                                    <div class="card-body text-center">
                                        <h5 class="text-warning">
                                            <i class="fas fa-chart-line"></i> Total Penarikan
                                        </h5>
                                        <h3 class="mb-0"><?= count($penarikan) ?></h3>
                                        <small class="text-muted">transaksi</small>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="card border-success">
                                    <div class="card-body text-center">
                                        <h5 class="text-success">
                                            <i class="fas fa-money-bill-wave"></i> Total Nominal
                                        </h5>
                                        <h3 class="mb-0">Rp <?= number_format(array_sum(array_column($penarikan, 'jumlah')), 0, ',', '.') ?></h3>
                                        <small class="text-muted">tertarik</small>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="card border-info">
                                    <div class="card-body text-center">
                                        <h5 class="text-info">
                                            <i class="fas fa-calculator"></i> Rata-rata
                                        </h5>
                                        <h3 class="mb-0">Rp <?= number_format(array_sum(array_column($penarikan, 'jumlah')) / count($penarikan), 0, ',', '.') ?></h3>
                                        <small class="text-muted">per transaksi</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>

                    <?php if (empty($penarikan)): ?>
                        <div class="alert alert-warning">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            <strong>Belum ada data penarikan tunai.</strong><br>
                            Silakan tambah transaksi penarikan melalui menu <a href="transaksi-tarik.php" class="alert-link">Tarik Tunai</a>.
                        </div>
                        
                        <div class="text-center mt-4">
                            <a href="transaksi-tarik.php" class="btn btn-warning btn-lg">
                                <i class="fas fa-minus-circle"></i> Buat Penarikan Pertama
                            </a>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover" id="penarikanTable">
                                <thead class="table-warning">
                                    <tr>
                                        <th width="5%">No</th>
                                        <th>Kode Transaksi</th>
                                        <th>Tanggal</th>
                                        <th>Anggota</th>
                                        <th>Rekening</th>
                                        <th>Produk</th>
                                        <th>Jumlah</th>
                                        <th>Status</th>
                                        <th width="10%">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($penarikan as $index => $item): ?>
                                        <tr>
                                            <td><?= $index + 1 ?></td>
                                            <td><?= htmlspecialchars($item['kode_transaksi']) ?></td>
                                            <td><?= formatDate($item['tanggal_transaksi']) ?></td>
                                            <td>
                                                <?= htmlspecialchars($item['nomor_anggota']) ?><br>
                                                <small class="text-muted"><?= htmlspecialchars($item['nama_lengkap']) ?></small>
                                            </td>
                                            <td><?= htmlspecialchars($item['nomor_rekening']) ?></td>
                                            <td><?= htmlspecialchars($item['nama_produk']) ?></td>
                                            <td class="text-end">
                                                <strong>Rp <?= number_format($item['jumlah'], 0, ',', '.') ?></strong>
                                            </td>
                                            <td>
                                                <?php 
                                                $statusClass = '';
                                                switch ($item['status']) {
                                                    case 'Sukses': $statusClass = 'success'; break;
                                                    case 'Pending': $statusClass = 'warning'; break;
                                                    case 'Gagal': $statusClass = 'danger'; break;
                                                    case 'Batal': $statusClass = 'secondary'; break;
                                                }
                                                ?>
                                                <span class="badge bg-<?= $statusClass ?>">
                                                    <?= $item['status'] ?>
                                                </span>
                                            </td>
                                            <td>
                                                <div class="btn-group btn-group-sm">
                                                    <a href="transaksi-detail.php?id=<?= $item['id'] ?>" 
                                                       class="btn btn-info" title="Detail Penarikan">
                                                        <i class="fas fa-eye"></i>
                                                    </a>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Initialize DataTable with custom settings
$(document).ready(function() {
    if (!$.fn.DataTable.isDataTable('#penarikanTable')) {
        $('#penarikanTable').DataTable({
            language: {
                url: '//cdn.datatables.net/plug-ins/1.11.5/i18n/id.json'
            },
            pageLength: 25,
            order: [[1, 'desc']],
            destroy: true // Allow reinitialization
        });
    }
});
</script>

<?php require_once __DIR__ . '/../templates/footer.php'; ?>