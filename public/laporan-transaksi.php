<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../app/helpers.php';

// session_start();
requireLogin();

// Cek role - admin, staff, dan member bisa akses laporan
if (!isLoggedIn() || !hasRole(['admin', 'staff', 'member'])) {
    header('Location: dashboard.php');
    exit;
}

$page_title = "Laporan Transaksi";
include __DIR__ . '/../templates/header.php';

// Get filter parameters
$tanggal_awal = isset($_GET['tanggal_awal']) ? $_GET['tanggal_awal'] : date('Y-m-01');
$tanggal_akhir = isset($_GET['tanggal_akhir']) ? $_GET['tanggal_akhir'] : date('Y-m-d');
$jenis_transaksi = isset($_GET['jenis_transaksi']) ? $_GET['jenis_transaksi'] : '';
$status_transaksi = isset($_GET['status_transaksi']) ? $_GET['status_transaksi'] : '';

// Build query
$where_conditions = [];
$params = [];

if ($tanggal_awal) {
    $where_conditions[] = "t.tanggal_transaksi >= :tanggal_awal";
    $params['tanggal_awal'] = $tanggal_awal;
}

if ($tanggal_akhir) {
    $where_conditions[] = "t.tanggal_transaksi <= :tanggal_akhir";
    $params['tanggal_akhir'] = $tanggal_akhir;
}

if ($jenis_transaksi) {
    $where_conditions[] = "t.jenis_transaksi = :jenis_transaksi";
    $params['jenis_transaksi'] = $jenis_transaksi;
}

if ($status_transaksi) {
    $where_conditions[] = "t.status = :status_transaksi";
    $params['status_transaksi'] = $status_transaksi;
}

$where_sql = $where_conditions ? "WHERE " . implode(" AND ", $where_conditions) : "";

// Get transaction data
$query = "
    SELECT 
        t.*,
        a.nama_lengkap,
        a.nomor_anggota,
        rs.nomor_rekening,
        ps.nama_produk as nama_produk_simpanan,
        u.username
    FROM transaksi t
    LEFT JOIN anggota a ON t.anggota_id = a.id
    LEFT JOIN rekening_simpanan rs ON t.rekening_simpanan_id = rs.id
    LEFT JOIN produk_simpanan ps ON rs.produk_simpanan_id = ps.id
    LEFT JOIN users u ON t.user_id = u.id
    $where_sql
    ORDER BY t.tanggal_transaksi DESC, t.created_at DESC
";

$transaksi = fetchAll($query, $params);

// Get summary data
$summary_query = "
    SELECT 
        jenis_transaksi,
        COUNT(*) as jumlah_transaksi,
        SUM(jumlah) as total_nominal
    FROM transaksi t
    $where_sql
    GROUP BY jenis_transaksi
    ORDER BY jenis_transaksi
";

$summary = fetchAll($summary_query, $params);

// Get transaction types for dropdown
$jenis_transaksi_list = [
    'Setor Tunai', 'Tarik Tunai', 'Transfer Masuk', 'Transfer Keluar', 
    'Bagi Hasil', 'Administrasi', 'Pajak', 'Infak', 'Penalti', 'Pendapatan'
];

// Get status list
$status_list = ['Pending', 'Sukses', 'Gagal', 'Batal'];
?>

<div class="row mb-4">
    <div class="col-12">
        <div class="card shadow">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">Filter Laporan Transaksi</h6>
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
                        <label for="jenis_transaksi" class="form-label">Jenis Transaksi</label>
                        <select class="form-control" id="jenis_transaksi" name="jenis_transaksi">
                            <option value="">Semua Jenis</option>
                            <?php foreach ($jenis_transaksi_list as $jenis): ?>
                                <option value="<?= htmlspecialchars($jenis) ?>" 
                                        <?= $jenis_transaksi == $jenis ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($jenis) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label for="status_transaksi" class="form-label">Status</label>
                        <select class="form-control" id="status_transaksi" name="status_transaksi">
                            <option value="">Semua Status</option>
                            <?php foreach ($status_list as $status): ?>
                                <option value="<?= htmlspecialchars($status) ?>" 
                                        <?= $status_transaksi == $status ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($status) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-12">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-filter"></i> Filter
                        </button>
                        <a href="laporan-transaksi.php" class="btn btn-secondary">
                            <i class="fas fa-redo"></i> Reset
                        </a>
                        <button type="button" class="btn btn-success" onclick="exportToExcel()">
                            <i class="fas fa-file-excel"></i> Export Excel
                        </button>
                        <button type="button" class="btn btn-danger" onclick="window.print()">
                            <i class="fas fa-print"></i> Cetak
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<div class="row mb-4">
    <div class="col-md-6">
        <div class="card shadow">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">Ringkasan Transaksi</h6>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-sm">
                        <thead>
                            <tr>
                                <th>Jenis Transaksi</th>
                                <th>Jumlah</th>
                                <th>Total Nominal</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $total_transaksi = 0;
                            $total_nominal = 0;
                            foreach ($summary as $item): 
                                $total_transaksi += $item['jumlah_transaksi'];
                                $total_nominal += $item['total_nominal'];
                            ?>
                                <tr>
                                    <td><?= htmlspecialchars($item['jenis_transaksi']) ?></td>
                                    <td><?= number_format($item['jumlah_transaksi']) ?></td>
                                    <td><?= formatRupiah($item['total_nominal']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                            <tr class="table-active">
                                <th>Total</th>
                                <th><?= number_format($total_transaksi) ?></th>
                                <th><?= formatRupiah($total_nominal) ?></th>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card shadow">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">Informasi Laporan</h6>
            </div>
            <div class="card-body">
                <p><strong>Periode:</strong> <?= formatDate($tanggal_awal) ?> s/d <?= formatDate($tanggal_akhir) ?></p>
                <p><strong>Total Transaksi:</strong> <?= number_format(count($transaksi)) ?></p>
                <p><strong>Dicetak oleh:</strong> <?= htmlspecialchars($_SESSION['username']) ?></p>
                <p><strong>Tanggal Cetak:</strong> <?= formatDateTime(date('Y-m-d H:i:s')) ?></p>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-12">
        <div class="card shadow">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">Detail Transaksi</h6>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-bordered" id="dataTable">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Kode Transaksi</th>
                                <th>Tanggal</th>
                                <th>Nomor Anggota</th>
                                <th>Nama Anggota</th>
                                <th>Jenis Transaksi</th>
                                <th>Nominal</th>
                                <th>Saldo Akhir</th>
                                <th>Status</th>
                                <th>Keterangan</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $no = 1;
                            foreach ($transaksi as $item): 
                                $badge_class = '';
                                switch ($item['status']) {
                                    case 'Sukses': $badge_class = 'success'; break;
                                    case 'Pending': $badge_class = 'warning'; break;
                                    case 'Gagal': $badge_class = 'danger'; break;
                                    case 'Batal': $badge_class = 'secondary'; break;
                                }
                            ?>
                                <tr>
                                    <td><?= $no++ ?></td>
                                    <td><?= htmlspecialchars($item['kode_transaksi']) ?></td>
                                    <td><?= formatDate($item['tanggal_transaksi']) ?></td>
                                    <td><?= htmlspecialchars($item['nomor_anggota']) ?></td>
                                    <td><?= htmlspecialchars($item['nama_lengkap']) ?></td>
                                    <td><?= htmlspecialchars($item['jenis_transaksi']) ?></td>
                                    <td><?= formatRupiah($item['jumlah']) ?></td>
                                    <td><?= formatRupiah($item['saldo_sesudah']) ?></td>
                                    <td>
                                        <span class="badge bg-<?= $badge_class ?>">
                                            <?= htmlspecialchars($item['status']) ?>
                                        </span>
                                    </td>
                                    <td><?= htmlspecialchars($item['keterangan']) ?></td>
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
function exportToExcel() {
    const table = document.getElementById('dataTable');
    const html = table.outerHTML;
    const url = 'data:application/vnd.ms-excel,' + escape(html);
    const a = document.createElement('a');
    a.href = url;
    a.download = 'laporan-transaksi-<?= date('Y-m-d') ?>.xls';
    a.click();
}

$(document).ready(function() {
    $('#dataTable').DataTable({
        "language": {
            "url": "//cdn.datatables.net/plug-ins/1.13.6/i18n/id.json"
        },
        "order": [[1, "desc"]],
        "pageLength": 25
    });
});
</script>

<?php include __DIR__ . '/../templates/footer.php'; ?>