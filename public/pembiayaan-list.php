<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../app/helpers.php';

// session_start();
requireLogin();

$title = 'Data Pembiayaan';
require_once __DIR__ . '/../templates/header.php';

// Pagination
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$limit = 20;
$offset = ($page - 1) * $limit;

// Filter
$search = isset($_GET['search']) ? sanitize($_GET['search']) : '';
$status = isset($_GET['status']) ? sanitize($_GET['status']) : '';
$produk_id = isset($_GET['produk_id']) ? intval($_GET['produk_id']) : '';

try {
    $db = getDbConnection();
    
    // Build query
    $where_conditions = [];
    $params = [];
    
    if (!empty($search)) {
        $where_conditions[] = "(a.nama_lengkap LIKE :search OR a.nomor_anggota LIKE :search OR p.nomor_pembiayaan LIKE :search)";
        $params['search'] = "%$search%";
    }
    
    if (!empty($status)) {
        $where_conditions[] = "p.status_pembiayaan = :status";
        $params['status'] = $status;
    }
    
    if (!empty($produk_id)) {
        $where_conditions[] = "p.produk_pembiayaan_id = :produk_id";
        $params['produk_id'] = $produk_id;
    }
    
    $where_clause = !empty($where_conditions) ? "WHERE " . implode(" AND ", $where_conditions) : "";
    
    // Count total records
    $count_query = "SELECT COUNT(*) as total 
                    FROM pembiayaan p 
                    JOIN anggota a ON p.anggota_id = a.id 
                    $where_clause";
    
    $count_stmt = $db->prepare($count_query);
    $count_stmt->execute($params);
    $total_records = $count_stmt->fetch()['total'];
    $total_pages = ceil($total_records / $limit);
    
    // Get financing data
    $query = "SELECT
                p.id,
                p.nomor_pembiayaan,
                p.jumlah_pembiayaan,
                p.jangka_waktu,
                p.margin,
                p.angsuran_pokok,
                p.angsuran_margin,
                p.total_angsuran,
                p.sisa_pokok,
                p.tanggal_pencairan,
                p.tanggal_jatuh_tempo,
                p.status_pembiayaan,
                a.nomor_anggota,
                a.nama_lengkap,
                pp.kode_produk,
                pp.nama_produk
              FROM pembiayaan p
              JOIN anggota a ON p.anggota_id = a.id
              JOIN produk_pembiayaan pp ON p.produk_pembiayaan_id = pp.id
              $where_clause
              ORDER BY p.tanggal_pencairan DESC, p.id DESC
              LIMIT :limit OFFSET :offset";
    
    $stmt = $db->prepare($query);
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->bindValue('limit', $limit, PDO::PARAM_INT);
    $stmt->bindValue('offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $pembiayaan = $stmt->fetchAll();
    
    // Get produk pembiayaan options for filter
    $produk_query = "SELECT id, kode_produk, nama_produk FROM produk_pembiayaan WHERE is_active = 1 ORDER BY nama_produk";
    $produk_stmt = $db->query($produk_query);
    $produk_options = $produk_stmt->fetchAll();
    
} catch (PDOException $e) {
    $error = "Gagal mengambil data: " . $e->getMessage();
    $pembiayaan = [];
    $total_pages = 1;
    $produk_options = [];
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
                                <i class="fas fa-hand-holding-usd me-2"></i>Data Pembiayaan
                            </h5>
                        </div>
                        <div class="col-auto">
                            <a href="pembiayaan-tambah.php" class="btn btn-success btn-sm">
                                <i class="fas fa-plus"></i> Pembiayaan Baru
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
                                       placeholder="Nama, No. Anggota, No. Pembiayaan">
                            </div>
                            <div class="col-md-2">
                                <label for="status" class="form-label">Status</label>
                                <select class="form-control" id="status" name="status">
                                    <option value="">Semua</option>
                                    <option value="Aktif" <?= $status == 'Aktif' ? 'selected' : '' ?>>Aktif</option>
                                    <option value="Lunas" <?= $status == 'Lunas' ? 'selected' : '' ?>>Lunas</option>
                                    <option value="Macet" <?= $status == 'Macet' ? 'selected' : '' ?>>Macet</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label for="produk_id" class="form-label">Produk Pembiayaan</label>
                                <select class="form-control" id="produk_id" name="produk_id">
                                    <option value="">Semua Produk</option>
                                    <?php foreach ($produk_options as $produk): ?>
                                        <option value="<?= $produk['id'] ?>" 
                                                <?= $produk_id == $produk['id'] ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($produk['kode_produk'] . ' - ' . $produk['nama_produk']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">&nbsp;</label>
                                <div class="d-grid gap-2">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-filter"></i> Filter
                                    </button>
                                    <a href="pembiayaan-list.php" class="btn btn-secondary">
                                        <i class="fas fa-undo"></i> Reset
                                    </a>
                                </div>
                            </div>
                        </div>
                    </form>
                    
                    <?php if (isset($error)): ?>
                        <div class="alert alert-danger"><?= $error ?></div>
                    <?php endif; ?>
                    
                    <?php if (empty($pembiayaan)): ?>
                        <div class="alert alert-info">Tidak ada data pembiayaan</div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead class="table-light">
                                    <tr>
                                        <th>No</th>
                                        <th>No. Pembiayaan</th>
                                        <th>Anggota</th>
                                        <th>Produk</th>
                                        <th>Jumlah</th>
                                        <th>Jangka Waktu</th>
                                        <th>Suku Bunga</th>
                                        <th>Angsuran</th>
                                        <th>Sisa Pokok</th>
                                        <th>Status</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($pembiayaan as $index => $p): ?>
                                        <tr>
                                            <td><?= $offset + $index + 1 ?></td>
                                            <td><?= htmlspecialchars($p['nomor_pembiayaan']) ?></td>
                                            <td>
                                                <?= htmlspecialchars($p['nomor_anggota']) ?><br>
                                                <small class="text-muted"><?= htmlspecialchars($p['nama_lengkap']) ?></small>
                                            </td>
                                            <td>
                                                <?= htmlspecialchars($p['kode_produk']) ?><br>
                                                <small class="text-muted"><?= htmlspecialchars($p['nama_produk']) ?></small>
                                            </td>
                                            <td class="text-end">Rp <?= number_format($p['jumlah_pembiayaan'], 0, ',', '.') ?></td>
                                            <td><?= $p['jangka_waktu'] ?> bulan</td>
                                            <td><?= $p['margin'] ?>%</td>
                                            <td class="text-end">Rp <?= number_format($p['total_angsuran'], 0, ',', '.') ?></td>
                                            <td class="text-end">Rp <?= number_format($p['sisa_pokok'], 0, ',', '.') ?></td>
                                            <td>
                                                <?php if ($p['status_pembiayaan'] == 'Aktif'): ?>
                                                    <span class="badge bg-success">Aktif</span>
                                                <?php elseif ($p['status_pembiayaan'] == 'Lunas'): ?>
                                                    <span class="badge bg-primary">Lunas</span>
                                                <?php else: ?>
                                                    <span class="badge bg-danger">Macet</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <div class="btn-group" role="group">
                                                    <a href="pembiayaan-detail.php?id=<?= $p['id'] ?>" 
                                                       class="btn btn-info btn-sm">
                                                        <i class="fas fa-eye"></i>
                                                    </a>
                                                    <?php if ($p['status_pembiayaan'] == 'Aktif'): ?>
                                                        <a href="angsuran-bayar.php?pembiayaan_id=<?= $p['id'] ?>" 
                                                           class="btn btn-success btn-sm">
                                                            <i class="fas fa-money-bill-wave"></i>
                                                        </a>
                                                    <?php endif; ?>
                                                </div>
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