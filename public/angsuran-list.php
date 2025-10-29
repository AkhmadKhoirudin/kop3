<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../app/helpers.php';

// session_start();
requireLogin();

$title = 'Data Angsuran';
require_once __DIR__ . '/../templates/header.php';

// Pagination
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$limit = 20;
$offset = ($page - 1) * $limit;

// Filter
$search = isset($_GET['search']) ? sanitize($_GET['search']) : '';
$status = isset($_GET['status']) ? sanitize($_GET['status']) : '';
$pembiayaan_id = isset($_GET['pembiayaan_id']) ? intval($_GET['pembiayaan_id']) : '';

try {
    $db = getDbConnection();
    
    // Build query
    $where_conditions = [];
    $params = [];
    
    if (!empty($search)) {
        $where_conditions[] = "(a.nama_lengkap LIKE :search OR a.nomor_anggota LIKE :search OR p.nomor_pembiayaan LIKE :search OR an.kode_transaksi LIKE :search)";
        $params['search'] = "%$search%";
    }
    
    if (!empty($status)) {
        $where_conditions[] = "an.status = :status";
        $params['status'] = $status;
    }
    
    if (!empty($pembiayaan_id)) {
        $where_conditions[] = "an.pembiayaan_id = :pembiayaan_id";
        $params['pembiayaan_id'] = $pembiayaan_id;
    }
    
    $where_clause = !empty($where_conditions) ? "WHERE " . implode(" AND ", $where_conditions) : "";
    
    // Count total records
    $count_query = "SELECT COUNT(*) as total 
                    FROM angsuran an 
                    JOIN pembiayaan p ON an.pembiayaan_id = p.id 
                    JOIN anggota a ON p.anggota_id = a.id 
                    $where_clause";
    
    $count_stmt = $db->prepare($count_query);
    $count_stmt->execute($params);
    $total_records = $count_stmt->fetch()['total'];
    $total_pages = ceil($total_records / $limit);
    
    // Get installment data
    $query = "SELECT
                an.id,
                an.kode_transaksi,
                an.angsuran_ke,
                an.jumlah_pokok,
                an.jumlah_bunga,
                an.total_angsuran,
                an.tanggal_bayar,
                an.status,
                p.nomor_pembiayaan,
                p.jumlah_pembiayaan,
                p.jangka_waktu,
                a.nomor_anggota,
                a.nama_lengkap,
                u.username as nama_user
              FROM angsuran an
              JOIN pembiayaan p ON an.pembiayaan_id = p.id
              JOIN anggota a ON p.anggota_id = a.id
              JOIN users u ON an.user_id = u.id
              $where_clause
              ORDER BY an.tanggal_bayar DESC, an.id DESC
              LIMIT :limit OFFSET :offset";
    
    $stmt = $db->prepare($query);
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->bindValue('limit', $limit, PDO::PARAM_INT);
    $stmt->bindValue('offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $angsuran = $stmt->fetchAll();
    
} catch (PDOException $e) {
    $error = "Gagal mengambil data: " . $e->getMessage();
    $angsuran = [];
    $total_pages = 1;
}
?>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card shadow-sm">
                <div class="card-header bg-primary text-white">
                    <div class="row align-items-center">
                        <div class="col">
                            <h5 class="mb-0">
                                <i class="fas fa-money-bill-wave me-2"></i>Data Angsuran
                            </h5>
                        </div>
                        <div class="col-auto">
                            <a href="angsuran-bayar.php" class="btn btn-success btn-sm">
                                <i class="fas fa-plus"></i> Bayar Angsuran
                            </a>
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    <?php showAlert(); ?>
                    
                    <!-- Filter Form -->
                    <form method="GET" class="mb-4">
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label for="search" class="form-label">Cari</label>
                                <input type="text" class="form-control" id="search" name="search" 
                                       value="<?= htmlspecialchars($search) ?>" 
                                       placeholder="Nama, No. Anggota, No. Pembiayaan, Kode Transaksi">
                            </div>
                            <div class="col-md-2">
                                <label for="status" class="form-label">Status</label>
                                <select class="form-control" id="status" name="status">
                                    <option value="">Semua</option>
                                    <option value="Lunas" <?= $status == 'Lunas' ? 'selected' : '' ?>>Lunas</option>
                                    <option value="Pending" <?= $status == 'Pending' ? 'selected' : '' ?>>Pending</option>
                                    <option value="Gagal" <?= $status == 'Gagal' ? 'selected' : '' ?>>Gagal</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">&nbsp;</label>
                                <div class="d-grid gap-2">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-filter"></i> Filter
                                    </button>
                                    <a href="angsuran-list.php" class="btn btn-secondary">
                                        <i class="fas fa-undo"></i> Reset
                                    </a>
                                </div>
                            </div>
                        </div>
                    </form>
                    
                    <?php if (isset($error)): ?>
                        <div class="alert alert-danger"><?= $error ?></div>
                    <?php endif; ?>
                    
                    <?php if (empty($angsuran)): ?>
                        <div class="alert alert-info">Tidak ada data angsuran</div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead class="table-light">
                                    <tr>
                                        <th>No</th>
                                        <th>Kode Transaksi</th>
                                        <th>Pembiayaan</th>
                                        <th>Anggota</th>
                                        <th>Angsuran Ke</th>
                                        <th>Pokok</th>
                                        <th>Bunga</th>
                                        <th>Total</th>
                                        <th>Tanggal Bayar</th>
                                        <th>Status</th>
                                        <th>User</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($angsuran as $index => $a): ?>
                                        <tr>
                                            <td><?= $offset + $index + 1 ?></td>
                                            <td><?= htmlspecialchars($a['kode_transaksi']) ?></td>
                                            <td><?= htmlspecialchars($a['nomor_pembiayaan']) ?></td>
                                            <td>
                                                <?= htmlspecialchars($a['nomor_anggota']) ?><br>
                                                <small class="text-muted"><?= htmlspecialchars($a['nama_lengkap']) ?></small>
                                            </td>
                                            <td><?= $a['angsuran_ke'] ?></td>
                                            <td class="text-end">Rp <?= number_format($a['jumlah_pokok'], 0, ',', '.') ?></td>
                                            <td class="text-end">Rp <?= number_format($a['jumlah_bunga'], 0, ',', '.') ?></td>
                                            <td class="text-end"><strong>Rp <?= number_format($a['total_angsuran'], 0, ',', '.') ?></strong></td>
                                            <td><?= date('d/m/Y', strtotime($a['tanggal_bayar'])) ?></td>
                                            <td>
                                                <?php if ($a['status'] == 'Lunas'): ?>
                                                    <span class="badge bg-success">Lunas</span>
                                                <?php elseif ($a['status'] == 'Pending'): ?>
                                                    <span class="badge bg-warning">Pending</span>
                                                <?php else: ?>
                                                    <span class="badge bg-danger">Gagal</span>
                                                <?php endif; ?>
                                            </td>
                                            <td><?= htmlspecialchars($a['nama_user']) ?></td>
                                            <td>
                                                <a href="angsuran-detail.php?id=<?= $a['id'] ?>" 
                                                   class="btn btn-info btn-sm">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        
                        <!-- Pagination -->
                        <?php if ($total_pages > 1): ?>
                            <nav aria-label="Page navigation">
                                <ul class="pagination justify-content-center">
                                    <?php if ($page > 1): ?>
                                        <li class="page-item">
                                            <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $page - 1])) ?>">
                                                <i class="fas fa-chevron-left"></i>
                                            </a>
                                        </li>
                                    <?php endif; ?>
                                    
                                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                                        <li class="page-item <?= $i == $page ? 'active' : '' ?>">
                                            <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $i])) ?>">
                                                <?= $i ?>
                                            </a>
                                        </li>
                                    <?php endfor; ?>
                                    
                                    <?php if ($page < $total_pages): ?>
                                        <li class="page-item">
                                            <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $page + 1])) ?>">
                                                <i class="fas fa-chevron-right"></i>
                                            </a>
                                        </li>
                                    <?php endif; ?>
                                </ul>
                            </nav>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../templates/footer.php'; ?>