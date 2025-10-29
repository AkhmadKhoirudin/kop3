<?php
require_once '../config/config.php';
require_once '../app/helpers.php';

// session_start();
requireLogin();

// Cek role - admin, staff, dan member bisa akses jurnal
if (!hasRole(['admin', 'staff', 'member'])) {
    header('Location: dashboard.php');
    exit;
}

$page_title = "Jurnal Umum";
include '../templates/header.php';

// Get filter parameters
$tanggal_awal = isset($_GET['tanggal_awal']) ? $_GET['tanggal_awal'] : date('Y-m-01');
$tanggal_akhir = isset($_GET['tanggal_akhir']) ? $_GET['tanggal_akhir'] : date('Y-m-d');
$status = isset($_GET['status']) ? $_GET['status'] : '';

// Build query conditions
$where_conditions = [];
$params = [];

if ($tanggal_awal) {
    $where_conditions[] = "j.tanggal_jurnal >= :tanggal_awal";
    $params['tanggal_awal'] = $tanggal_awal;
}

if ($tanggal_akhir) {
    $where_conditions[] = "j.tanggal_jurnal <= :tanggal_akhir";
    $params['tanggal_akhir'] = $tanggal_akhir;
}

if ($status) {
    $where_conditions[] = "j.status = :status";
    $params['status'] = $status;
}

$where_sql = $where_conditions ? "WHERE " . implode(" AND ", $where_conditions) : "";

// Get jurnal data
$query = "
    SELECT 
        j.*,
        u.username,
        COUNT(jd.id) as jumlah_detail
    FROM jurnal j
    LEFT JOIN users u ON j.user_id = u.id
    LEFT JOIN jurnal_detail jd ON j.id = jd.jurnal_id
    $where_sql
    GROUP BY j.id
    ORDER BY j.tanggal_jurnal DESC, j.kode_jurnal DESC
";

$jurnal = fetchAll($query, $params);

// Get status list
$status_list = ['Draft', 'Posting', 'Batal'];

// Calculate totals
$total_debit = 0;
$total_kredit = 0;
foreach ($jurnal as $item) {
    $total_debit += $item['total_debit'];
    $total_kredit += $item['total_kredit'];
}
?>

<div class="row mb-4">
    <div class="col-12">
        <div class="card shadow">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">Filter Jurnal Umum</h6>
            </div>
            <div class="card-body">
                <form method="GET" class="row g-3">
                    <div class="col-md-3">
                        <label for="tanggal_awal" class="form-label">Tanggal Awal</label>
                        <input type="date" class="form-control" id="tanggal_awal" name="tanggal_awal" 
                               value="<?= htmlspecialchars($tanggal_awal) ?>">
                    </div>
                    <div class="col-md-3">
                        <label for="tanggal_akhir" class="form-label">Tanggal Akhir</label>
                        <input type="date" class="form-control" id="tanggal_akhir" name="tanggal_akhir" 
                               value="<?= htmlspecialchars($tanggal_akhir) ?>">
                    </div>
                    <div class="col-md-3">
                        <label for="status" class="form-label">Status</label>
                        <select class="form-control" id="status" name="status">
                            <option value="">Semua Status</option>
                            <?php foreach ($status_list as $st): ?>
                                <option value="<?= htmlspecialchars($st) ?>" 
                                        <?= $status == $st ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($st) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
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

<div class="row mb-4">
    <div class="col-md-8">
        <div class="card shadow">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">Daftar Jurnal Umum</h6>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-bordered" id="dataTable">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Kode Jurnal</th>
                                <th>Tanggal</th>
                                <th>Keterangan</th>
                                <th>Total Debit</th>
                                <th>Total Kredit</th>
                                <th>Status</th>
                                <th>User</th>
                                <th>Detail</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $no = 1;
                            foreach ($jurnal as $item): 
                                $badge_class = '';
                                switch ($item['status']) {
                                    case 'Draft': $badge_class = 'secondary'; break;
                                    case 'Posting': $badge_class = 'success'; break;
                                    case 'Batal': $badge_class = 'danger'; break;
                                }
                            ?>
                                <tr>
                                    <td><?= $no++ ?></td>
                                    <td><strong><?= htmlspecialchars($item['kode_jurnal']) ?></strong></td>
                                    <td><?= formatDate($item['tanggal_jurnal']) ?></td>
                                    <td><?= htmlspecialchars($item['keterangan']) ?></td>
                                    <td><?= formatRupiah($item['total_debit']) ?></td>
                                    <td><?= formatRupiah($item['total_kredit']) ?></td>
                                    <td>
                                        <span class="badge bg-<?= $badge_class ?>">
                                            <?= htmlspecialchars($item['status']) ?>
                                        </span>
                                    </td>
                                    <td><?= htmlspecialchars($item['username']) ?></td>
                                    <td><?= number_format($item['jumlah_detail']) ?> transaksi</td>
                                    <td>
                                        <div class="btn-group" role="group">
                                            <a href="jurnal-detail.php?id=<?= $item['id'] ?>" class="btn btn-info btn-sm">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            <?php if ($item['status'] == 'Draft'): ?>
                                                <a href="jurnal-edit.php?id=<?= $item['id'] ?>" class="btn btn-warning btn-sm">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                <a href="jurnal-posting.php?id=<?= $item['id'] ?>" class="btn btn-success btn-sm" 
                                                   onclick="return confirm('Posting jurnal ini?')">
                                                    <i class="fas fa-check"></i>
                                                </a>
                                                <a href="jurnal-hapus.php?id=<?= $item['id'] ?>" class="btn btn-danger btn-sm" 
                                                   onclick="return confirm('Hapus jurnal ini?')">
                                                    <i class="fas fa-trash"></i>
                                                </a>
                                            <?php endif; ?>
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
    <div class="col-md-4">
        <div class="card shadow">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">Ringkasan Jurnal</h6>
            </div>
            <div class="card-body">
                <p><strong>Periode:</strong> <?= formatDate($tanggal_awal) ?> s/d <?= formatDate($tanggal_akhir) ?></p>
                <p><strong>Total Jurnal:</strong> <?= number_format(count($jurnal)) ?></p>
                <p><strong>Total Debit:</strong> <?= formatRupiah($total_debit) ?></p>
                <p><strong>Total Kredit:</strong> <?= formatRupiah($total_kredit) ?></p>
                <p><strong>Balance:</strong> <?= formatRupiah($total_debit - $total_kredit) ?></p>
                <hr>
                <div class="d-grid gap-2">
                    <a href="jurnal-tambah.php" class="btn btn-primary">
                        <i class="fas fa-plus"></i> Tambah Jurnal
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="../app/datatable-helper.js"></script>
<script>
safeInitDataTable('#dataTable', {
    "language": {
        "url": "//cdn.datatables.net/plug-ins/1.13.6/i18n/id.json"
    },
    "order": [[2, "desc"]],
    "pageLength": 25
});
</script>

<?php include '../templates/footer.php'; ?>