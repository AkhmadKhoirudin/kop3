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

$page_title = "Laporan Pembiayaan";
include '../templates/header.php';

// Get filter parameters
$tanggal_awal = isset($_GET['tanggal_awal']) ? $_GET['tanggal_awal'] : date('Y-m-01');
$tanggal_akhir = isset($_GET['tanggal_akhir']) ? $_GET['tanggal_akhir'] : date('Y-m-d');
$produk_pembiayaan_id = isset($_GET['produk_pembiayaan_id']) ? $_GET['produk_pembiayaan_id'] : '';
$status_pembiayaan = isset($_GET['status_pembiayaan']) ? $_GET['status_pembiayaan'] : '';
$jenis_pembiayaan = isset($_GET['jenis_pembiayaan']) ? $_GET['jenis_pembiayaan'] : '';

// Build query conditions
$where_conditions = [];
$params = [];

if ($tanggal_awal) {
    $where_conditions[] = "p.tanggal_pencairan >= :tanggal_awal";
    $params['tanggal_awal'] = $tanggal_awal;
}

if ($tanggal_akhir) {
    $where_conditions[] = "p.tanggal_pencairan <= :tanggal_akhir";
    $params['tanggal_akhir'] = $tanggal_akhir;
}

if ($produk_pembiayaan_id) {
    $where_conditions[] = "p.produk_pembiayaan_id = :produk_pembiayaan_id";
    $params['produk_pembiayaan_id'] = $produk_pembiayaan_id;
}

if ($status_pembiayaan) {
    $where_conditions[] = "p.status_pembiayaan = :status_pembiayaan";
    $params['status_pembiayaan'] = $status_pembiayaan;
}

if ($jenis_pembiayaan) {
    $where_conditions[] = "pp.jenis_pembiayaan = :jenis_pembiayaan";
    $params['jenis_pembiayaan'] = $jenis_pembiayaan;
}

$where_sql = $where_conditions ? "WHERE " . implode(" AND ", $where_conditions) : "";

// Get financing data
$query = "
    SELECT 
        p.*,
        a.nama_lengkap,
        a.nomor_anggota,
        pp.kode_produk,
        pp.nama_produk,
        pp.jenis_pembiayaan,
        COUNT(a2.id) as jumlah_angsuran,
        SUM(CASE WHEN a2.status_angsuran = 'Terbayar' THEN a2.pokok ELSE 0 END) as total_pokok_terbayar,
        SUM(CASE WHEN a2.status_angsuran = 'Terbayar' THEN a2.margin ELSE 0 END) as total_margin_terbayar,
        SUM(CASE WHEN a2.status_angsuran = 'Terbayar' THEN a2.total_angsuran ELSE 0 END) as total_angsuran_terbayar
    FROM pembiayaan p
    LEFT JOIN anggota a ON p.anggota_id = a.id
    LEFT JOIN produk_pembiayaan pp ON p.produk_pembiayaan_id = pp.id
    LEFT JOIN angsuran a2 ON p.id = a2.pembiayaan_id
    $where_sql
    GROUP BY p.id
    ORDER BY p.tanggal_pencairan DESC, a.nama_lengkap ASC
";

$pembiayaan = fetchAll($query, $params);

// Get summary by product
$summary_query = "
    SELECT 
        pp.nama_produk,
        pp.jenis_pembiayaan,
        COUNT(p.id) as jumlah_pembiayaan,
        SUM(p.jumlah_pembiayaan) as total_pembiayaan,
        SUM(p.margin) as total_margin,
        SUM(p.sisa_pokok) as total_sisa_pokok,
        SUM(p.sisa_margin) as total_sisa_margin,
        AVG(pp.margin_pertahun) as rata_rata_margin
    FROM pembiayaan p
    LEFT JOIN produk_pembiayaan pp ON p.produk_pembiayaan_id = pp.id
    $where_sql
    GROUP BY pp.id, pp.nama_produk, pp.jenis_pembiayaan
    ORDER BY pp.nama_produk
";

$summary_by_product = fetchAll($summary_query, $params);

// Get product list for dropdown
$produk_pembiayaan = fetchAll("SELECT * FROM produk_pembiayaan WHERE is_active = 1 ORDER BY nama_produk");

// Get status list
$status_list = ['Aktif', 'Lunas', 'Macet', 'Ditagih'];

// Get jenis list
$jenis_list = ['MURABAHAH', 'MUSYARAKAH'];

// Calculate totals
$total_pembiayaan = 0;
$total_margin = 0;
$total_sisa_pokok = 0;
$total_sisa_margin = 0;
foreach ($summary_by_product as $item) {
    $total_pembiayaan += $item['total_pembiayaan'];
    $total_margin += $item['total_margin'];
    $total_sisa_pokok += $item['total_sisa_pokok'];
    $total_sisa_margin += $item['total_sisa_margin'];
}
?>
<div class="row mb-4">
    <div class="col-12">
        <div class="card shadow">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">Filter Laporan Pembiayaan</h6>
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
                    <div class="col-md-2">
                        <label for="jenis_pembiayaan" class="form-label">Jenis Pembiayaan</label>
                        <select class="form-control" id="jenis_pembiayaan" name="jenis_pembiayaan">
                            <option value="">Semua Jenis</option>
                            <?php foreach ($jenis_list as $jenis): ?>
                                <option value="<?= htmlspecialchars($jenis) ?>"
                                        <?= $jenis_pembiayaan == $jenis ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($jenis) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label for="produk_pembiayaan_id" class="form-label">Produk Pembiayaan</label>
                        <select class="form-control" id="produk_pembiayaan_id" name="produk_pembiayaan_id">
                            <option value="">Semua Produk</option>
                            <?php foreach ($produk_pembiayaan as $produk): ?>
                                <option value="<?= htmlspecialchars($produk['id']) ?>"
                                        <?= $produk_pembiayaan_id == $produk['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($produk['nama_produk']) ?> (<?= htmlspecialchars($produk['kode_produk']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label for="status_pembiayaan" class="form-label">Status</label>
                        <select class="form-control" id="status_pembiayaan" name="status_pembiayaan">
                            <option value="">Semua Status</option>
                            <?php foreach ($status_list as $status): ?>
                                <option value="<?= htmlspecialchars($status) ?>"
                                        <?= $status_pembiayaan == $status ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($status) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-12">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-filter"></i> Filter
                        </button>
                        <a href="laporan-pembiayaan.php" class="btn btn-secondary">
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
                                <th>Jumlah</th>
                                <th>Total Pembiayaan</th>
                                <th>Total Margin</th>
                                <th>Sisa Pokok</th>
                                <th>Sisa Margin</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($summary_by_product as $item): ?>
                                <tr>
                                    <td><?= htmlspecialchars($item['nama_produk']) ?></td>
                                    <td><?= htmlspecialchars($item['jenis_pembiayaan']) ?></td>
                                    <td><?= number_format($item['jumlah_pembiayaan']) ?></td>
                                    <td><?= formatRupiah($item['total_pembiayaan']) ?></td>
                                    <td><?= formatRupiah($item['total_margin']) ?></td>
                                    <td><?= formatRupiah($item['total_sisa_pokok']) ?></td>
                                    <td><?= formatRupiah($item['total_sisa_margin']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                            <tr class="table-active">
                                <th colspan="2">Total</th>
                                <th><?= number_format(array_sum(array_column($summary_by_product, 'jumlah_pembiayaan'))) ?></th>
                                <th><?= formatRupiah($total_pembiayaan) ?></th>
                                <th><?= formatRupiah($total_margin) ?></th>
                                <th><?= formatRupiah($total_sisa_pokok) ?></th>
                                <th><?= formatRupiah($total_sisa_margin) ?></th>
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
                <p><strong>Total Pembiayaan:</strong> <?= number_format(count($pembiayaan)) ?></p>
                <p><strong>Total Nilai:</strong> <?= formatRupiah(array_sum(array_column($pembiayaan, 'jumlah_pembiayaan'))) ?></p>
                <p><strong>Total Margin:</strong> <?= formatRupiah(array_sum(array_column($pembiayaan, 'margin'))) ?></p>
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
                <h6 class="m-0 font-weight-bold text-primary">Detail Pembiayaan</h6>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-bordered" id="dataTable">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Nomor Pembiayaan</th>
                                <th>Tanggal Cair</th>
                                <th>Nomor Anggota</th>
                                <th>Nama Anggota</th>
                                <th>Produk</th>
                                <th>Jenis</th>
                                <th>Jumlah</th>
                                <th>Margin</th>
                                <th>Total</th>
                                <th>Tenor</th>
                                <th>Angsuran</th>
                                <th>Sisa Pokok</th>
                                <th>Sisa Margin</th>
                                <th>Status</th>
                                <th>Angsuran Ke</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $no = 1;
                            foreach ($pembiayaan as $item):
                                $badge_class = '';
                                switch ($item['status_pembiayaan']) {
                                    case 'Aktif': $badge_class = 'warning'; break;
                                    case 'Lunas': $badge_class = 'success'; break;
                                    case 'Macet': $badge_class = 'danger'; break;
                                    case 'Ditagih': $badge_class = 'info'; break;
                                }
                                $angsuran_ke = $item['jumlah_angsuran'] > 0 ? $item['jumlah_angsuran'] : 0;
                            ?>
                                <tr>
                                    <td><?= $no++ ?></td>
                                    <td><?= htmlspecialchars($item['nomor_pembiayaan']) ?></td>
                                    <td><?= formatDate($item['tanggal_pencairan']) ?></td>
                                    <td><?= htmlspecialchars($item['nomor_anggota']) ?></td>
                                    <td><?= htmlspecialchars($item['nama_lengkap']) ?></td>
                                    <td><?= htmlspecialchars($item['nama_produk']) ?></td>
                                    <td><?= htmlspecialchars($item['jenis_pembiayaan']) ?></td>
                                    <td><?= formatRupiah($item['jumlah_pembiayaan']) ?></td>
                                    <td><?= formatRupiah($item['margin']) ?></td>
                                    <td><?= formatRupiah($item['total_pembiayaan']) ?></td>
                                    <td><?= number_format($item['jangka_waktu_bulan']) ?> Bulan</td>
                                    <td><?= formatRupiah($item['total_angsuran_terbayar']) ?></td>
                                    <td><?= formatRupiah($item['sisa_pokok']) ?></td>
                                    <td><?= formatRupiah($item['sisa_margin']) ?></td>
                                    <td>
                                        <span class="badge bg-<?= $badge_class ?>">
                                            <?= htmlspecialchars($item['status_pembiayaan']) ?>
                                        </span>
                                    </td>
                                    <td><?= number_format($angsuran_ke) ?></td>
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
    a.download = 'laporan-pembiayaan-<?= date('Y-m-d') ?>.xls';
    a.click();
}

$(document).ready(function() {
    $('#dataTable').DataTable({
        "language": {
            "url": "//cdn.datatables.net/plug-ins/1.13.6/i18n/id.json"
        },
        "order": [[2, "desc"]],
        "pageLength": 25
    });
});
</script>

<?php include '../templates/footer.php'; ?>