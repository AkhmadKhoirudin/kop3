<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../app/helpers.php';

// session_start();
requireLogin();

$title = 'Daftar Transaksi';
require_once __DIR__ . '/../templates/header.php';

// Pagination
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$limit = 20;
$offset = ($page - 1) * $limit;

// Filter
$search = isset($_GET['search']) ? sanitize($_GET['search']) : '';
$jenis_transaksi = isset($_GET['jenis_transaksi']) ? sanitize($_GET['jenis_transaksi']) : '';
$tanggal_dari = isset($_GET['tanggal_dari']) ? sanitize($_GET['tanggal_dari']) : '';
$tanggal_sampai = isset($_GET['tanggal_sampai']) ? sanitize($_GET['tanggal_sampai']) : '';

try {
    $db = getDbConnection();
    
    // Build query
    $where_conditions = [];
    $params = [];
    
    if (!empty($search)) {
        $where_conditions[] = "(a.nama_lengkap LIKE :search OR a.nomor_anggota LIKE :search OR t.kode_transaksi LIKE :search)";
        $params['search'] = "%$search%";
    }
    
    if (!empty($jenis_transaksi)) {
        $where_conditions[] = "t.jenis_transaksi = :jenis_transaksi";
        $params['jenis_transaksi'] = $jenis_transaksi;
    }
    
    if (!empty($tanggal_dari)) {
        $where_conditions[] = "t.tanggal_transaksi >= :tanggal_dari";
        $params['tanggal_dari'] = $tanggal_dari;
    }
    
    if (!empty($tanggal_sampai)) {
        $where_conditions[] = "t.tanggal_transaksi <= :tanggal_sampai";
        $params['tanggal_sampai'] = $tanggal_sampai;
    }
    
    $where_clause = !empty($where_conditions) ? "WHERE " . implode(" AND ", $where_conditions) : "";
    
    // Count total records
    $count_query = "SELECT COUNT(*) as total 
                    FROM transaksi t 
                    JOIN anggota a ON t.anggota_id = a.id 
                    $where_clause";
    
    $count_stmt = $db->prepare($count_query);
    $count_stmt->execute($params);
    $total_records = $count_stmt->fetch()['total'];
    $total_pages = ceil($total_records / $limit);
    
    // Get transactions
    $query = "SELECT 
                t.id,
                t.kode_transaksi,
                t.jenis_transaksi,
                t.jumlah,
                t.saldo_sebelum,
                t.saldo_sesudah,
                t.tanggal_transaksi,
                t.status,
                a.nomor_anggota,
                a.nama_lengkap,
                ps.nama_produk,
                rs.nomor_rekening,
                u.username
              FROM transaksi t
              JOIN anggota a ON t.anggota_id = a.id
              JOIN rekening_simpanan rs ON t.rekening_simpanan_id = rs.id
              JOIN produk_simpanan ps ON rs.produk_simpanan_id = ps.id
              JOIN users u ON t.user_id = u.id
              $where_clause
              ORDER BY t.tanggal_transaksi DESC, t.id DESC
              LIMIT :limit OFFSET :offset";
    
    $stmt = $db->prepare($query);
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->bindValue('limit', $limit, PDO::PARAM_INT);
    $stmt->bindValue('offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $transaksi = $stmt->fetchAll();
    
    // Get jenis transaksi options for filter
    $jenis_query = "SELECT DISTINCT jenis_transaksi FROM transaksi ORDER BY jenis_transaksi";
    $jenis_stmt = $db->query($jenis_query);
    $jenis_options = $jenis_stmt->fetchAll(PDO::FETCH_COLUMN);
    
} catch (PDOException $e) {
    $error = "Gagal mengambil data: " . $e->getMessage();
    $transaksi = [];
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
                                <i class="fas fa-list me-2"></i>Daftar Transaksi
                            </h5>
                        </div>
                        <div class="col-auto">
                            <a href="transaksi-setor.php" class="btn btn-success btn-sm">
                                <i class="fas fa-plus"></i> Setor Tunai
                            </a>
                            <a href="transaksi-tarik.php" class="btn btn-warning btn-sm">
                                <i class="fas fa-minus"></i> Tarik Tunai
                            </a>
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    <?php showAlert(); ?>
                    
                    <!-- Filter Form -->
                    <form method="GET" class="mb-4">
                        <div class="row g-3">
                            <div class="col-md-3">
                                <label for="search" class="form-label">Cari</label>
                                <input type="text" class="form-control" id="search" name="search" 
                                       value="<?= htmlspecialchars($search) ?>" 
                                       placeholder="Nama, No. Anggota, Kode Transaksi">
                            </div>
                            <div class="col-md-2">
                                <label for="jenis_transaksi" class="form-label">Jenis Transaksi</label>
                                <select class="form-control" id="jenis_transaksi" name="jenis_transaksi">
                                    <option value="">Semua</option>
                                    <?php foreach ($jenis_options as $jenis): ?>
                                        <option value="<?= htmlspecialchars($jenis) ?>" 
                                                <?= $jenis_transaksi == $jenis ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($jenis) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label for="tanggal_dari" class="form-label">Dari Tanggal</label>
                                <input type="date" class="form-control" id="tanggal_dari" name="tanggal_dari" 
                                       value="<?= htmlspecialchars($tanggal_dari) ?>">
                            </div>
                            <div class="col-md-2">
                                <label for="tanggal_sampai" class="form-label">Sampai Tanggal</label>
                                <input type="date" class="form-control" id="tanggal_sampai" name="tanggal_sampai" 
                                       value="<?= htmlspecialchars($tanggal_sampai) ?>">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">&nbsp;</label>
                                <div class="d-grid gap-2">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-filter"></i> Filter
                                    </button>
                                    <a href="transaksi-list.php" class="btn btn-secondary">
                                        <i class="fas fa-undo"></i> Reset
                                    </a>
                                </div>
                            </div>
                        </div>
                    </form>
                    
                    <?php if (isset($error)): ?>
                        <div class="alert alert-danger"><?= $error ?></div>
                    <?php endif; ?>
                    
                    <?php if (empty($transaksi)): ?>
                        <div class="alert alert-info">Tidak ada data transaksi</div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead class="table-light">
                                    <tr>
                                        <th>No</th>
                                        <th>Kode Transaksi</th>
                                        <th>Tanggal</th>
                                        <th>Anggota</th>
                                        <th>Rekening</th>
                                        <th>Jenis</th>
                                        <th>Jumlah</th>
                                        <th>Saldo Akhir</th>
                                        <th>Status</th>
                                        <th>User</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($transaksi as $index => $t): ?>
                                        <tr>
                                            <td><?= $offset + $index + 1 ?></td>
                                            <td><?= htmlspecialchars($t['kode_transaksi']) ?></td>
                                            <td><?= date('d/m/Y H:i', strtotime($t['tanggal_transaksi'])) ?></td>
                                            <td>
                                                <?= htmlspecialchars($t['nomor_anggota']) ?><br>
                                                <small class="text-muted"><?= htmlspecialchars($t['nama_lengkap']) ?></small>
                                            </td>
                                            <td>
                                                <?= htmlspecialchars($t['nomor_rekening']) ?><br>
                                                <small class="text-muted"><?= htmlspecialchars($t['nama_produk']) ?></small>
                                            </td>
                                            <td><?= htmlspecialchars($t['jenis_transaksi']) ?></td>
                                            <td class="text-end">
                                                <?php if (strpos($t['jenis_transaksi'], 'Setor') !== false): ?>
                                                    <span class="text-success">+ Rp <?= number_format($t['jumlah'], 0, ',', '.') ?></span>
                                                <?php else: ?>
                                                    <span class="text-danger">- Rp <?= number_format($t['jumlah'], 0, ',', '.') ?></span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="text-end">Rp <?= number_format($t['saldo_sesudah'], 0, ',', '.') ?></td>
                                            <td>
                                                <?php if ($t['status'] == 'Sukses'): ?>
                                                    <span class="badge bg-success">Sukses</span>
                                                <?php elseif ($t['status'] == 'Pending'): ?>
                                                    <span class="badge bg-warning">Pending</span>
                                                <?php else: ?>
                                                    <span class="badge bg-danger">Gagal</span>
                                                <?php endif; ?>
                                            </td>
                                            <td><?= htmlspecialchars($t['username']) ?></td>
                                            <td>
                                                <a href="transaksi-detail.php?id=<?= $t['id'] ?>" 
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