<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../app/helpers.php';

// session_start();
requireLogin();

// Pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$perPage = 10;
$offset = ($page - 1) * $perPage;

// Search
$search = isset($_GET['search']) ? sanitize($_GET['search']) : '';
$where = '';
$params = [];

if ($search) {
    $where = "WHERE (a.nomor_anggota LIKE ? OR a.nama_lengkap LIKE ? OR a.nik LIKE ? OR a.telepon LIKE ?)";
    $params = ["%$search%", "%$search%", "%$search%", "%$search%"];
}

try {
    $db = getDbConnection();
    
    // Count total records
    $stmt = $db->prepare("SELECT COUNT(*) as total FROM anggota a $where");
    $stmt->execute($params);
    $totalRecords = $stmt->fetch()['total'];
    $totalPages = ceil($totalRecords / $perPage);
    
    // Get members list
    $query = "
        SELECT a.*, u.username 
        FROM anggota a 
        LEFT JOIN users u ON a.user_id = u.id 
        $where 
        ORDER BY a.created_at DESC 
        LIMIT $perPage OFFSET $offset
    ";
    $stmt = $db->prepare($query);
    $stmt->execute($params);
    $anggota = $stmt->fetchAll();
    
} catch (PDOException $e) {
    die("Error: " . $e->getMessage());
}

$page_title = 'Data Anggota';
include __DIR__ . '/../templates/header.php';
?>

<div class="container-fluid">
    <!-- Page Heading -->
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">Data Anggota</h1>
        <div class="btn-group">
            <a href="anggota-tambah.php" class="btn btn-primary btn-sm">
                <i class="fas fa-plus"></i> Tambah Anggota
            </a>
            <a href="anggota-import.php" class="btn btn-success btn-sm">
                <i class="fas fa-upload"></i> Import Excel
            </a>
            <a href="anggota-export.php" class="btn btn-info btn-sm">
                <i class="fas fa-download"></i> Export Excel
            </a>
        </div>
    </div>

    <!-- Search Form -->
    <div class="card shadow mb-4">
        <div class="card-body">
            <form method="GET" class="row g-3">
                <div class="col-md-6">
                    <div class="input-group">
                        <input type="text" class="form-control" name="search" placeholder="Cari berdasarkan nomor anggota, nama, NIK, atau telepon..." value="<?= $search ?>">
                        <button class="btn btn-primary" type="submit">
                            <i class="fas fa-search"></i> Cari
                        </button>
                        <?php if ($search): ?>
                        <a href="anggota-list.php" class="btn btn-secondary">
                            <i class="fas fa-times"></i> Reset
                        </a>
                        <?php endif; ?>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Members Table -->
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">Daftar Anggota (Total: <?= number_format($totalRecords) ?>)</h6>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered" id="anggotaTable" width="100%" cellspacing="0">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Nomor Anggota</th>
                            <th>Nama Lengkap</th>
                            <th>NIK</th>
                            <th>Telepon</th>
                            <th>Alamat</th>
                            <th>Tanggal Masuk</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($anggota)): ?>
                        <tr>
                            <td colspan="9" class="text-center">Tidak ada data anggota</td>
                        </tr>
                        <?php else: ?>
                        <?php foreach ($anggota as $index => $row): ?>
                        <tr>
                            <td><?= $offset + $index + 1 ?></td>
                            <td><?= $row['nomor_anggota'] ?></td>
                            <td><?= $row['nama_lengkap'] ?></td>
                            <td><?= $row['nik'] ?></td>
                            <td><?= $row['telepon'] ?></td>
                            <td><?= substr($row['alamat'], 0, 50) . (strlen($row['alamat']) > 50 ? '...' : '') ?></td>
                            <td><?= formatDate($row['tanggal_masuk']) ?></td>
                            <td>
                                <span class="badge bg-<?= $row['status_anggota'] === 'Aktif' ? 'success' : ($row['status_anggota'] === 'Tidak Aktif' ? 'warning' : 'danger') ?>">
                                    <?= $row['status_anggota'] ?>
                                </span>
                            </td>
                            <td>
                                <div class="btn-group" role="group">
                                    <a href="anggota-detail.php?id=<?= $row['id'] ?>" class="btn btn-info btn-sm" title="Detail">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <a href="anggota-edit.php?id=<?= $row['id'] ?>" class="btn btn-warning btn-sm" title="Edit">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <a href="anggota-hapus.php?id=<?= $row['id'] ?>" class="btn btn-danger btn-sm btn-delete" title="Hapus">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <?php if ($totalPages > 1): ?>
            <nav aria-label="Page navigation" class="mt-4">
                <ul class="pagination justify-content-center">
                    <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                        <a class="page-link" href="?page=<?= $page - 1 ?>&search=<?= $search ?>" <?= $page <= 1 ? 'tabindex="-1"' : '' ?>>Previous</a>
                    </li>
                    
                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                        <?php if ($i == 1 || $i == $totalPages || ($i >= $page - 2 && $i <= $page + 2)): ?>
                        <li class="page-item <?= $i == $page ? 'active' : '' ?>">
                            <a class="page-link" href="?page=<?= $i ?>&search=<?= $search ?>"><?= $i ?></a>
                        </li>
                        <?php elseif ($i == $page - 3 || $i == $page + 3): ?>
                        <li class="page-item disabled">
                            <span class="page-link">...</span>
                        </li>
                        <?php endif; ?>
                    <?php endfor; ?>
                    
                    <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">
                        <a class="page-link" href="?page=<?= $page + 1 ?>&search=<?= $search ?>" <?= $page >= $totalPages ? 'tabindex="-1"' : '' ?>>Next</a>
                    </li>
                </ul>
            </nav>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    // Initialize DataTable for anggota table
    $('#anggotaTable').DataTable({
        language: {
            url: 'https://cdn.datatables.net/plug-ins/1.13.6/i18n/id.json'
        },
        responsive: true,
        pageLength: 10,
        order: [[0, 'asc']],
        destroy: true, // Allow reinitialization
        columnDefs: [
            { orderable: false, targets: [8] } // Disable sorting for Aksi column
        ]
    });
});
</script>

<?php include __DIR__ . '/../templates/footer.php'; ?>