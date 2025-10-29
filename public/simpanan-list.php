<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../app/helpers.php';

// session_start();
requireLogin();

$title = 'Data Simpanan';
require_once __DIR__ . '/../templates/header.php';

// Pagination
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$limit = 20;
$offset = ($page - 1) * $limit;

// Filter
$search = isset($_GET['search']) && !empty($_GET['search']) ? sanitize($_GET['search']) : '';
$status = isset($_GET['status']) && !empty($_GET['status']) ? sanitize($_GET['status']) : '';
$produk_id = isset($_GET['produk_id']) && !empty($_GET['produk_id']) ? intval($_GET['produk_id']) : '';

// Inisialisasi variabel untuk filter
$produk_options = [];

try {
    $db = getDbConnection();
    
    // Build query
    $where_conditions = [];
    $params = [];
    
    if (!empty($search)) {
        $search_param = "%$search%";
        $where_conditions[] = "(a.nama_lengkap LIKE :search1 OR a.nomor_anggota LIKE :search2 OR rs.nomor_rekening LIKE :search3)";
        $params['search1'] = $search_param;
        $params['search2'] = $search_param;
        $params['search3'] = $search_param;
    }
    
    if (!empty($status) && $status !== '') {
        $where_conditions[] = "rs.status_rekening = :status";
        $params['status'] = $status;
    }
    
    if (!empty($produk_id) && $produk_id !== '') {
        $where_conditions[] = "rs.produk_simpanan_id = :produk_id";
        $params['produk_id'] = $produk_id;
    }
    
    $where_clause = !empty($where_conditions) ? "WHERE " . implode(" AND ", $where_conditions) : "";
    
    // Count total records
    $count_query = "SELECT COUNT(*) as total 
                    FROM rekening_simpanan rs 
                    JOIN anggota a ON rs.anggota_id = a.id 
                    JOIN produk_simpanan ps ON rs.produk_simpanan_id = ps.id 
                    $where_clause";
    
    $count_stmt = $db->prepare($count_query);
    foreach ($params as $key => $value) {
        $count_stmt->bindValue(':' . $key, $value);
    }
    $count_stmt->execute();
    $total_records = $count_stmt->fetch()['total'];
    $total_pages = ceil($total_records / $limit);
    
    // Get savings accounts
    $query = "SELECT 
                rs.id,
                rs.nomor_rekening,
                rs.saldo,
                rs.tanggal_buka,
                rs.status_rekening,
                a.nomor_anggota,
                a.nama_lengkap,
                a.alamat,
                ps.kode_produk,
                ps.nama_produk,
                ps.bunga_pertahun,
                u.username as nama_user
              FROM rekening_simpanan rs
              JOIN anggota a ON rs.anggota_id = a.id
              JOIN produk_simpanan ps ON rs.produk_simpanan_id = ps.id
              JOIN users u ON a.user_id = u.id
              $where_clause
              ORDER BY rs.tanggal_buka DESC, rs.id DESC
              LIMIT :limit OFFSET :offset";
    
    $stmt = $db->prepare($query);
    foreach ($params as $key => $value) {
        $stmt->bindValue(':' . $key, $value);
    }
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $simpanan = $stmt->fetchAll();
    
    // Get produk simpanan options for filter
    $produk_query = "SELECT id, kode_produk, nama_produk FROM produk_simpanan WHERE is_active = 1 ORDER BY nama_produk";
    $produk_stmt = $db->query($produk_query);
    $produk_options = $produk_stmt->fetchAll();
    
} catch (PDOException $e) {
    $error = "Gagal mengambil data: " . $e->getMessage();
    $simpanan = [];
    $total_pages = 1;
    $produk_options = []; // Pastikan variabel ini tetap ada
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
                                <i class="fas fa-wallet me-2"></i>Data Simpanan
                            </h5>
                        </div>
                        <div class="col-auto">
                            <a href="simpanan-baru.php" class="btn btn-success btn-sm">
                                <i class="fas fa-plus"></i> Rekening Baru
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
                                       placeholder="Nama, No. Anggota, No. Rekening">
                            </div>
                            <div class="col-md-2">
                                <label for="status" class="form-label">Status</label>
                                <select class="form-control" id="status" name="status">
                                    <option value="">Semua</option>
                                    <option value="Aktif" <?= $status == 'Aktif' ? 'selected' : '' ?>>Aktif</option>
                                    <option value="Tutup" <?= $status == 'Tutup' ? 'selected' : '' ?>>Tutup</option>
                                    <option value="Diblokir" <?= $status == 'Diblokir' ? 'selected' : '' ?>>Diblokir</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label for="produk_id" class="form-label">Produk Simpanan</label>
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
                                    <a href="simpanan-list.php" class="btn btn-secondary">
                                        <i class="fas fa-undo"></i> Reset
                                    </a>
                                </div>
                            </div>
                        </div>
                    </form>
                    
                    <?php if (isset($error)): ?>
                        <div class="alert alert-danger"><?= $error ?></div>
                    <?php endif; ?>
                    
                    <?php if (empty($simpanan)): ?>
                        <div class="alert alert-info">Tidak ada data rekening simpanan</div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead class="table-light">
                                    <tr>
                                        <th>No</th>
                                        <th>No. Rekening</th>
                                        <th>Anggota</th>
                                        <th>Produk</th>
                                        <th>Saldo</th>
                                        <th>Suku Bunga</th>
                                        <th>Tanggal Buka</th>
                                        <th>Status</th>
                                        <th>User</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($simpanan as $index => $s): ?>
                                        <tr>
                                            <td><?= $offset + $index + 1 ?></td>
                                            <td><?= htmlspecialchars($s['nomor_rekening']) ?></td>
                                            <td>
                                                <?= htmlspecialchars($s['nomor_anggota']) ?><br>
                                                <small class="text-muted"><?= htmlspecialchars($s['nama_lengkap']) ?></small>
                                            </td>
                                            <td>
                                                <?= htmlspecialchars($s['kode_produk']) ?><br>
                                                <small class="text-muted"><?= htmlspecialchars($s['nama_produk']) ?></small>
                                            </td>
                                            <td class="text-end">
                                                <strong>Rp <?= number_format($s['saldo'], 0, ',', '.') ?></strong>
                                            </td>
                                            <td><?= $s['bunga_pertahun'] ?>% per tahun</td>
                                            <td><?= date('d/m/Y', strtotime($s['tanggal_buka'])) ?></td>
                                            <td>
                                                <?php if ($s['status_rekening'] == 'Aktif'): ?>
                                                    <span class="badge bg-success">Aktif</span>
                                                <?php elseif ($s['status_rekening'] == 'Tutup'): ?>
                                                    <span class="badge bg-danger">Tutup</span>
                                                <?php else: ?>
                                                    <span class="badge bg-warning">Diblokir</span>
                                                <?php endif; ?>
                                            </td>
                                            <td><?= htmlspecialchars($s['nama_user']) ?></td>
                                            <td>
                                                <div class="btn-group" role="group">
                                                    <a href="simpanan-detail.php?id=<?= $s['id'] ?>" 
                                                       class="btn btn-info btn-sm">
                                                        <i class="fas fa-eye"></i>
                                                    </a>
                                                    <?php if ($s['status_rekening'] == 'Aktif'): ?>
                                                        <a href="transaksi-setor.php?rekening_id=<?= $s['id'] ?>" 
                                                           class="btn btn-success btn-sm">
                                                            <i class="fas fa-plus"></i>
                                                        </a>
                                                        <a href="transaksi-tarik.php?rekening_id=<?= $s['id'] ?>" 
                                                           class="btn btn-warning btn-sm">
                                                            <i class="fas fa-minus"></i>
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
<script>
document.getElementById('search').addEventListener('input', function() {
  const search = this.value;
  const status = document.getElementById('status').value;
  const produk_id = document.getElementById('produk_id').value;
  const url = `simpanan-list.php?search=${encodeURIComponent(search)}&status=${status}&produk_id=${produk_id}`;

  fetch(url)
    .then(res => res.text())
    .then(html => {
      const parser = new DOMParser();
      const doc = parser.parseFromString(html, 'text/html');
      const table = doc.querySelector('.table-responsive');
      document.querySelector('.table-responsive').innerHTML = table.innerHTML;
    })
    .catch(err => console.error(err));
});
</script>

<?php require_once __DIR__ . '/../templates/footer.php'; ?>