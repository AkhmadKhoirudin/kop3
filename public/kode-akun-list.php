<?php
require_once '../config/config.php';
require_once '../app/helpers.php';

// session_start();
requireLogin();

// Cek role - hanya admin dan staff yang bisa akses
if (!hasRole(['admin', 'staff'])) {
    header('Location: dashboard.php');
    exit;
}

$page_title = "Kode Akun";
include '../templates/header.php';

// Get filter parameters
$search = isset($_GET['search']) ? $_GET['search'] : '';
$tipe_akun = isset($_GET['tipe_akun']) ? $_GET['tipe_akun'] : '';
$level = isset($_GET['level']) ? $_GET['level'] : '';

// Build query conditions
$where_conditions = [];
$params = [];

if ($search) {
    $where_conditions[] = "(ka.kode_akun LIKE :search OR ka.nama_akun LIKE :search)";
    $params['search'] = "%$search%";
}

if ($tipe_akun) {
    $where_conditions[] = "ka.tipe_akun = :tipe_akun";
    $params['tipe_akun'] = $tipe_akun;
}

if ($level) {
    $where_conditions[] = "ka.level = :level";
    $params['level'] = $level;
}

$where_sql = $where_conditions ? "WHERE " . implode(" AND ", $where_conditions) : "";

// Get kode akun data
$query = "
    SELECT 
        ka.*,
        ka_induk.kode_akun as kode_induk,
        ka_induk.nama_akun as nama_induk
    FROM kode_akun ka
    LEFT JOIN kode_akun ka_induk ON ka.induk_id = ka_induk.id
    $where_sql
    ORDER BY ka.kode_akun ASC
";

$kode_akun = fetchAll($query, $params);

// Get tipe akun list
$tipe_list = ['Asset', 'Liabilitas', 'Ekuitas', 'Pendapatan', 'Beban'];

// Get level list
$level_list = [1, 2, 3];
?>

<div class="row mb-4">
    <div class="col-12">
        <div class="card shadow">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">Filter Kode Akun</h6>
            </div>
            <div class="card-body">
                <form method="GET" class="row g-3">
                    <div class="col-md-4">
                        <label for="search" class="form-label">Pencarian</label>
                        <input type="text" class="form-control" id="search" name="search" 
                               value="<?= htmlspecialchars($search) ?>" placeholder="Cari kode atau nama akun">
                    </div>
                    <div class="col-md-3">
                        <label for="tipe_akun" class="form-label">Tipe Akun</label>
                        <select class="form-control" id="tipe_akun" name="tipe_akun">
                            <option value="">Semua Tipe</option>
                            <?php foreach ($tipe_list as $tipe): ?>
                                <option value="<?= htmlspecialchars($tipe) ?>" 
                                        <?= $tipe_akun == $tipe ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($tipe) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label for="level" class="form-label">Level</label>
                        <select class="form-control" id="level" name="level">
                            <option value="">Semua Level</option>
                            <?php foreach ($level_list as $lvl): ?>
                                <option value="<?= htmlspecialchars($lvl) ?>" 
                                        <?= $level == $lvl ? 'selected' : '' ?>>
                                    Level <?= htmlspecialchars($lvl) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">&nbsp;</label>
                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-filter"></i> Filter
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-12">
        <div class="card shadow">
            <div class="card-header py-3 d-flex justify-content-between align-items-center">
                <h6 class="m-0 font-weight-bold text-primary">Daftar Kode Akun</h6>
                <a href="kode-akun-tambah.php" class="btn btn-primary btn-sm">
                    <i class="fas fa-plus"></i> Tambah Akun
                </a>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-bordered" id="dataTable">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Kode Akun</th>
                                <th>Nama Akun</th>
                                <th>Tipe Akun</th>
                                <th>Kategori</th>
                                <th>Level</th>
                                <th>Saldo Normal</th>
                                <th>Saldo Akhir</th>
                                <th>Induk</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $no = 1;
                            foreach ($kode_akun as $item): 
                                $badge_class = '';
                                switch ($item['tipe_akun']) {
                                    case 'Asset': $badge_class = 'primary'; break;
                                    case 'Liabilitas': $badge_class = 'warning'; break;
                                    case 'Ekuitas': $badge_class = 'info'; break;
                                    case 'Pendapatan': $badge_class = 'success'; break;
                                    case 'Beban': $badge_class = 'danger'; break;
                                }
                            ?>
                                <tr>
                                    <td><?= $no++ ?></td>
                                    <td><strong><?= htmlspecialchars($item['kode_akun']) ?></strong></td>
                                    <td><?= htmlspecialchars($item['nama_akun']) ?></td>
                                    <td>
                                        <span class="badge bg-<?= $badge_class ?>">
                                            <?= htmlspecialchars($item['tipe_akun']) ?>
                                        </span>
                                    </td>
                                    <td><?= htmlspecialchars($item['kategori_akun'] ?? '-') ?></td>
                                    <td><?= htmlspecialchars($item['level']) ?></td>
                                    <td><?= htmlspecialchars($item['saldo_normal']) ?></td>
                                    <td><?= formatRupiah($item['saldo_akhir']) ?></td>
                                    <td><?= htmlspecialchars($item['nama_induk'] ?? '-') ?></td>
                                    <td>
                                        <span class="badge bg-<?= $item['is_active'] ? 'success' : 'secondary' ?>">
                                            <?= $item['is_active'] ? 'Aktif' : 'Tidak Aktif' ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="btn-group" role="group">
                                            <a href="kode-akun-edit.php?id=<?= $item['id'] ?>" class="btn btn-warning btn-sm">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <a href="kode-akun-hapus.php?id=<?= $item['id'] ?>" class="btn btn-danger btn-sm" 
                                               onclick="return confirm('Apakah Anda yakin ingin menghapus akun ini?')">
                                                <i class="fas fa-trash"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Inisialisasi DataTable setelah DOM loaded
document.addEventListener('DOMContentLoaded', function() {
    // Cek apakah jQuery dan DataTable tersedia
    if (typeof $ !== 'undefined' && $.fn.DataTable) {
        $('#dataTable').DataTable({
            "language": {
                "url": "//cdn.datatables.net/plug-ins/1.13.6/i18n/id.json"
            },
            "order": [[1, "asc"]],
            "pageLength": 25
        });
    } else {
        // Fallback jika jQuery tidak tersedia
        console.log('jQuery atau DataTable tidak tersedia, tabel akan ditampilkan tanpa fitur sorting');
    }
});
</script>

<?php include '../templates/footer.php'; ?>