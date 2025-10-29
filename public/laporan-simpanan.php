<?php
require_once '../config/config.php';
require_once '../app/helpers.php';

// session_start();
requireLogin();

// Cek role - admin, staff, dan member bisa akses laporan
if (!hasRole(['admin', 'staff', 'member'])) {
    header('Location: dashboard.php');
    exit;
}

$page_title = "Laporan Simpanan";
include '../templates/header.php';

// Get filter parameters
$tanggal_awal = isset($_GET['tanggal_awal']) ? $_GET['tanggal_awal'] : date('Y-m-01');
$tanggal_akhir = isset($_GET['tanggal_akhir']) ? $_GET['tanggal_akhir'] : date('Y-m-d');
$produk_simpanan_id = isset($_GET['produk_simpanan_id']) ? $_GET['produk_simpanan_id'] : '';
$status_rekening = isset($_GET['status_rekening']) ? $_GET['status_rekening'] : '';

// Build query conditions
$where_conditions = [];
$params = [];

if ($tanggal_awal) {
    $where_conditions[] = "rs.tanggal_buka >= :tanggal_awal";
    $params['tanggal_awal'] = $tanggal_awal;
}

if ($tanggal_akhir) {
    $where_conditions[] = "rs.tanggal_buka <= :tanggal_akhir";
    $params['tanggal_akhir'] = $tanggal_akhir;
}

if ($produk_simpanan_id) {
    $where_conditions[] = "rs.produk_simpanan_id = :produk_simpanan_id";
    $params['produk_simpanan_id'] = $produk_simpanan_id;
}

if ($status_rekening) {
    $where_conditions[] = "rs.status_rekening = :status_rekening";
    $params['status_rekening'] = $status_rekening;
}

$where_sql = $where_conditions ? "WHERE " . implode(" AND ", $where_conditions) : "";

// Get savings account data
$query = "
    SELECT 
        rs.*,
        a.nama_lengkap,
        a.nomor_anggota,
        ps.kode_produk,
        ps.nama_produk,
        ps.jenis_produk,
        COUNT(t.id) as jumlah_transaksi,
        SUM(CASE WHEN t.jenis_transaksi = 'Setor Tunai' THEN t.jumlah ELSE 0 END) as total_setoran,
        SUM(CASE WHEN t.jenis_transaksi = 'Tarik Tunai' THEN t.jumlah ELSE 0 END) as total_penarikan
    FROM rekening_simpanan rs
    LEFT JOIN anggota a ON rs.anggota_id = a.id
    LEFT JOIN produk_simpanan ps ON rs.produk_simpanan_id = ps.id
    LEFT JOIN transaksi t ON rs.id = t.rekening_simpanan_id AND t.status = 'Sukses'
    $where_sql
    GROUP BY rs.id
    ORDER BY rs.tanggal_buka DESC, a.nama_lengkap ASC
";

$rekening_simpanan = fetchAll($query, $params);

// Get summary by product
$summary_query = "
    SELECT 
        ps.nama_produk,
        ps.jenis_produk,
        COUNT(rs.id) as jumlah_rekening,
        SUM(rs.saldo) as total_saldo,
        AVG(rs.saldo) as rata_rata_saldo
    FROM rekening_simpanan rs
    LEFT JOIN produk_simpanan ps ON rs.produk_simpanan_id = ps.id
    $where_sql
    GROUP BY ps.id, ps.nama_produk, ps.jenis_produk
    ORDER BY ps.nama_produk
";

$summary_by_product = fetchAll($summary_query, $params);

// Get product list for dropdown
$produk_simpanan = fetchAll("SELECT * FROM produk_simpanan WHERE is_active = 1 ORDER BY nama_produk");

// Get status list
$status_list = ['Aktif', 'Tutup', 'Diblokir'];

// Calculate totals
$total_rekening = 0;
$total_saldo = 0;
foreach ($summary_by_product as $item) {
    $total_rekening += $item['jumlah_rekening'];
    $total_saldo += $item['total_saldo'];
}
?>

<div class="row mb-4">
    <div class="col-12">
        <div class="card shadow">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">Filter Laporan Simpanan</h6>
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
                        <label for="produk_simpanan_id" class="form-label">Produk Simpanan</label>
                        <select class="form-control" id="produk_simpanan_id" name="produk_simpanan_id">
                            <option value="">Semua Produk</option>
                            <?php foreach ($produk_simpanan as $produk): ?>
                                <option value="<?= htmlspecialchars($produk['id']) ?>" 
                                        <?= $produk_simpanan_id == $produk['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($produk['nama_produk']) ?> (<?= htmlspecialchars($produk['kode_produk']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label for="status_rekening" class="form-label">Status Rekening</label>
                        <select class="form-control" id="status_rekening" name="status_rekening">
                            <option value="">Semua Status</option>
                            <?php foreach ($status_list as $status): ?>
                                <option value="<?= htmlspecialchars($status) ?>" 
                                        <?= $status_rekening == $status ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($status) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-12">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-filter"></i> Filter
                        </button>
                        <a href="laporan-simpanan.php" class="btn btn-secondary">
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
    <div class="col-md-8">
        <div class="card shadow">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">Ringkasan per Produk</h6>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-sm">
                        <thead>
                            <tr>
                                <th>Produk</th>
                                <th>Jenis</th>
                                <th>Jumlah Rekening</th>
                                <th>Total Saldo</th>
                                <th>Rata-rata Saldo</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($summary_by_product as $item): ?>
                                <tr>
                                    <td><?= htmlspecialchars($item['nama_produk']) ?></td>
                                    <td><?= htmlspecialchars($item['jenis_produk']) ?></td>
                                    <td><?= number_format($item['jumlah_rekening']) ?></td>
                                    <td><?= formatRupiah($item['total_saldo']) ?></td>
                                    <td><?= formatRupiah($item['rata_rata_saldo']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                            <tr class="table-active">
                                <th colspan="2">Total</th>
                                <th><?= number_format($total_rekening) ?></th>
                                <th><?= formatRupiah($total_saldo) ?></th>
                                <th><?= formatRupiah($total_rekening > 0 ? $total_saldo / $total_rekening : 0) ?></th>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card shadow">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">Informasi Laporan</h6>
            </div>
            <div class="card-body">
                <p><strong>Periode:</strong> <?= formatDate($tanggal_awal) ?> s/d <?= formatDate($tanggal_akhir) ?></p>
                <p><strong>Total Rekening:</strong> <?= number_format(count($rekening_simpanan)) ?></p>
                <p><strong>Total Saldo:</strong> <?= formatRupiah(array_sum(array_column($rekening_simpanan, 'saldo'))) ?></p>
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
                <h6 class="m-0 font-weight-bold text-primary">Detail Rekening Simpanan</h6>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-bordered" id="dataTable">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Nomor Rekening</th>
                                <th>Nomor Anggota</th>
                                <th>Nama Anggota</th>
                                <th>Produk</th>
                                <th>Jenis</th>
                                <th>Saldo</th>
                                <th>Tanggal Buka</th>
                                <th>Status</th>
                                <th>Jumlah Transaksi</th>
                                <th>Total Setoran</th>
                                <th>Total Penarikan</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $no = 1;
                            foreach ($rekening_simpanan as $item): 
                                $badge_class = '';
                                switch ($item['status_rekening']) {
                                    case 'Aktif': $badge_class = 'success'; break;
                                    case 'Tutup': $badge_class = 'secondary'; break;
                                    case 'Diblokir': $badge_class = 'danger'; break;
                                }
                            ?>
                                <tr>
                                    <td><?= $no++ ?></td>
                                    <td><?= htmlspecialchars($item['nomor_rekening']) ?></td>
                                    <td><?= htmlspecialchars($item['nomor_anggota']) ?></td>
                                    <td><?= htmlspecialchars($item['nama_lengkap']) ?></td>
                                    <td><?= htmlspecialchars($item['nama_produk']) ?></td>
                                    <td><?= htmlspecialchars($item['jenis_produk']) ?></td>
                                    <td><?= formatRupiah($item['saldo']) ?></td>
                                    <td><?= formatDate($item['tanggal_buka']) ?></td>
                                    <td>
                                        <span class="badge bg-<?= $badge_class ?>">
                                            <?= htmlspecialchars($item['status_rekening']) ?>
                                        </span>
                                    </td>
                                    <td><?= number_format($item['jumlah_transaksi']) ?></td>
                                    <td><?= formatRupiah($item['total_setoran']) ?></td>
                                    <td><?= formatRupiah($item['total_penarikan']) ?></td>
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
    a.download = 'laporan-simpanan-<?= date('Y-m-d') ?>.xls';
    a.click();
}

$(document).ready(function() {
    $('#dataTable').DataTable({
        "language": {
            "url": "//cdn.datatables.net/plug-ins/1.13.6/i18n/id.json"
        },
        "order": [[7, "desc"]],
        "pageLength": 25
    });
});
</script>

<?php include '../templates/footer.php'; ?>