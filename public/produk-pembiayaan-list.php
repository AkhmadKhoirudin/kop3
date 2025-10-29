<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../app/helpers.php';

// session_start();

// Cek login
if (!isLoggedIn()) {
    header('Location: login.php');
    exit;
}

// Cek role
if (!hasRole(['admin', 'staff'])) {
    header('Location: dashboard.php');
    exit;
}

$title = 'Daftar Produk Pembiayaan';
require_once __DIR__ . '/../templates/header.php';

// Ambil data produk pembiayaan
try {
    $db = getDbConnection();
    $stmt = $db->query("SELECT * FROM produk_pembiayaan ORDER BY kode_produk");
    $produk = $stmt->fetchAll();
} catch (PDOException $e) {
    $error = "Gagal mengambil data produk pembiayaan: " . $e->getMessage();
    $produk = [];
}
?>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card shadow-sm">
                <div class="card-header bg-success text-white">
                    <div class="row align-items-center">
                        <div class="col">
                            <h5 class="mb-0">
                                <i class="fas fa-hand-holding-usd me-2"></i>Daftar Produk Pembiayaan
                            </h5>
                        </div>
                        <div class="col-auto">
                            <a href="produk-pembiayaan-tambah.php" class="btn btn-light btn-sm">
                                <i class="fas fa-plus me-1"></i>Tambah Produk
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

                    <?php if (empty($produk)): ?>
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>Belum ada data produk pembiayaan.
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover" id="dataTable">
                                <thead class="table-light">
                                    <tr>
                                        <th width="10%">No</th>
                                        <th>Kode Produk</th>
                                        <th>Nama Produk</th>
                                        <th>Jenis Pembiayaan</th>
                                        <th>Minimal</th>
                                        <th>Maksimal</th>
                                        <th>Margin/Nisbah</th>
                                        <th>Jangka Waktu</th>
                                        <th>Status</th>
                                        <th width="15%">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($produk as $index => $item): ?>
                                        <tr>
                                            <td><?= $index + 1 ?></td>
                                            <td><?= htmlspecialchars($item['kode_produk']) ?></td>
                                            <td><?= htmlspecialchars($item['nama_produk']) ?></td>
                                            <td><?= htmlspecialchars($item['jenis_pembiayaan']) ?></td>
                                            <td>Rp <?= number_format($item['minimal_pembiayaan'], 0, ',', '.') ?></td>
                                            <td>Rp <?= number_format($item['maksimal_pembiayaan'], 0, ',', '.') ?></td>
                                            <td>
                                                <?php if ($item['margin_pertahun'] > 0): ?>
                                                    <?= $item['margin_pertahun'] ?>% (Margin)
                                                <?php elseif ($item['nisbah_bagi_hasil'] > 0): ?>
                                                    <?= $item['nisbah_bagi_hasil'] ?>% (Nisbah)
                                                <?php else: ?>
                                                    Tidak ada
                                                <?php endif; ?>
                                            </td>
                                            <td><?= $item['jangka_waktu'] ?> Bulan</td>
                                            <td>
                                                <?php if ($item['is_active']): ?>
                                                    <span class="badge bg-success">Aktif</span>
                                                <?php else: ?>
                                                    <span class="badge bg-danger">Tidak Aktif</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <div class="btn-group btn-group-sm">
                                                    <a href="produk-pembiayaan-edit.php?id=<?= $item['id'] ?>" 
                                                       class="btn btn-warning" title="Edit">
                                                        <i class="fas fa-edit"></i>
                                                    </a>
                                                    <button type="button" class="btn btn-danger" 
                                                            onclick="confirmDelete('<?= $item['id'] ?>', '<?= htmlspecialchars($item['nama_produk']) ?>')"
                                                            title="Hapus">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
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
// Custom functions for this page
function confirmDelete(id, nama) {
    if (confirm(`Apakah Anda yakin ingin menghapus produk pembiayaan "${nama}"?`)) {
        // Implementasi hapus data
        alert('Fitur hapus akan diimplementasikan');
    }
}

// Initialize DataTable with custom settings
$(document).ready(function() {
    if (!$.fn.DataTable.isDataTable('#dataTable')) {
        $('#dataTable').DataTable({
            language: {
                url: '//cdn.datatables.net/plug-ins/1.11.5/i18n/id.json'
            },
            pageLength: 25,
            order: [[0, 'asc']],
            destroy: true // Allow reinitialization
        });
    }
});
</script>

<?php require_once __DIR__ . '/../templates/footer.php'; ?>