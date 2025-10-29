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

$page_title = "Laporan Anggota";
include '../templates/header.php';

// Get filter parameters
$tanggal_awal = isset($_GET['tanggal_awal']) ? $_GET['tanggal_awal'] : date('Y-01-01');
$tanggal_akhir = isset($_GET['tanggal_akhir']) ? $_GET['tanggal_akhir'] : date('Y-m-d');
$status_anggota = isset($_GET['status_anggota']) ? $_GET['status_anggota'] : '';
$jenis_kelamin = isset($_GET['jenis_kelamin']) ? $_GET['jenis_kelamin'] : '';

// Build query conditions
$where_conditions = [];
$params = [];

if ($tanggal_awal) {
    $where_conditions[] = "a.tanggal_masuk >= :tanggal_awal";
    $params['tanggal_awal'] = $tanggal_awal;
}

if ($tanggal_akhir) {
    $where_conditions[] = "a.tanggal_masuk <= :tanggal_akhir";
    $params['tanggal_akhir'] = $tanggal_akhir;
}

if ($status_anggota) {
    $where_conditions[] = "a.status_anggota = :status_anggota";
    $params['status_anggota'] = $status_anggota;
}

if ($jenis_kelamin) {
    $where_conditions[] = "a.jenis_kelamin = :jenis_kelamin";
    $params['jenis_kelamin'] = $jenis_kelamin;
}

$where_sql = $where_conditions ? "WHERE " . implode(" AND ", $where_conditions) : "";

// Get member data
$query = "
    SELECT 
        a.*,
        COUNT(rs.id) as jumlah_rekening,
        SUM(rs.saldo) as total_simpanan,
        COUNT(p.id) as jumlah_pembiayaan,
        SUM(CASE WHEN p.status_pembiayaan = 'Aktif' THEN p.sisa_pembiayaan ELSE 0 END) as total_hutang,
        u.username as created_by
    FROM anggota a
    LEFT JOIN rekening_simpanan rs ON a.id = rs.anggota_id AND rs.status_rekening = 'Aktif'
    LEFT JOIN pembiayaan p ON a.id = p.anggota_id
    LEFT JOIN users u ON a.user_id = u.id
    $where_sql
    GROUP BY a.id
    ORDER BY a.tanggal_masuk DESC, a.nama_lengkap ASC
";

$anggota = fetchAll($query, $params);

// Get summary statistics
$summary_query = "
    SELECT 
        status_anggota,
        jenis_kelamin,
        status_perkawinan,
        COUNT(*) as jumlah,
        AVG(TIMESTAMPDIFF(YEAR, tanggal_lahir, CURDATE())) as rata_rata_usia,
        AVG(jumlah_anak) as rata_rata_anak
    FROM anggota a
    $where_sql
    GROUP BY status_anggota, jenis_kelamin, status_perkawinan
    ORDER BY status_anggota, jenis_kelamin, status_perkawinan
";

$summary = fetchAll($summary_query, $params);

// Get status and gender lists
$status_list = ['Aktif', 'Tidak Aktif', 'Keluar'];
$jenis_kelamin_list = ['L' => 'Laki-laki', 'P' => 'Perempuan'];
$status_perkawinan_list = ['Belum Menikah', 'Menikah', 'Janda', 'Duda'];

// Calculate totals
$total_anggota = count($anggota);
$total_simpanan = array_sum(array_column($anggota, 'total_simpanan'));
$total_hutang = array_sum(array_column($anggota, 'total_hutang'));
?>

<div class="row mb-4">
    <div class="col-12">
        <div class="card shadow">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">Filter Laporan Anggota</h6>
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
                        <label for="status_anggota" class="form-label">Status Anggota</label>
                        <select class="form-control" id="status_anggota" name="status_anggota">
                            <option value="">Semua Status</option>
                            <?php foreach ($status_list as $status): ?>
                                <option value="<?= htmlspecialchars($status) ?>" 
                                        <?= $status_anggota == $status ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($status) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label for="jenis_kelamin" class="form-label">Jenis Kelamin</label>
                        <select class="form-control" id="jenis_kelamin" name="jenis_kelamin">
                            <option value="">Semua</option>
                            <?php foreach ($jenis_kelamin_list as $kode => $label): ?>
                                <option value="<?= htmlspecialchars($kode) ?>" 
                                        <?= $jenis_kelamin == $kode ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($label) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label for="export_format" class="form-label">Export Format</label>
                        <div class="btn-group w-100" role="group">
                            <button type="submit" class="btn btn-primary btn-sm">
                                <i class="fas fa-filter"></i> Filter
                            </button>
                            <a href="laporan-anggota.php" class="btn btn-secondary btn-sm">
                                <i class="fas fa-redo"></i> Reset
                            </a>
                        </div>
                    </div>
                    <div class="col-md-12">
                        <button type="button" class="btn btn-success" onclick="exportToExcel()">
                            <i class="fas fa-file-excel"></i> Export Excel
                        </button>
                        <button type="button" class="btn btn-danger" onclick="window.print()">
                            <i class="fas fa-print"></i> Cetak
                        </button>
                        <button type="button" class="btn btn-info" onclick="exportToPDF()">
                            <i class="fas fa-file-pdf"></i> Export PDF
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
                <h6 class="m-0 font-weight-bold text-primary">Ringkasan Demografi Anggota</h6>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-sm">
                        <thead>
                            <tr>
                                <th>Status</th>
                                <th>Jenis Kelamin</th>
                                <th>Status Nikah</th>
                                <th>Jumlah</th>
                                <th>Rata-rata Usia</th>
                                <th>Rata-rata Anak</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $total_dalam_ringkasan = 0;
                            foreach ($summary as $item): 
                                $total_dalam_ringkasan += $item['jumlah'];
                            ?>
                                <tr>
                                    <td><?= htmlspecialchars($item['status_anggota']) ?></td>
                                    <td><?= htmlspecialchars($jenis_kelamin_list[$item['jenis_kelamin']] ?? $item['jenis_kelamin']) ?></td>
                                    <td><?= htmlspecialchars($item['status_perkawinan']) ?></td>
                                    <td><?= number_format($item['jumlah']) ?></td>
                                    <td><?= number_format($item['rata_rata_usia'], 1) ?> Tahun</td>
                                    <td><?= number_format($item['rata_rata_anak'], 1) ?></td>
                                </tr>
                            <?php endforeach; ?>
                            <tr class="table-active">
                                <th colspan="3">Total Anggota</th>
                                <th><?= number_format($total_dalam_ringkasan) ?></th>
                                <th colspan="2"></th>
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
                <p><strong>Total Anggota:</strong> <?= number_format($total_anggota) ?></p>
                <p><strong>Total Simpanan:</strong> <?= formatRupiah($total_simpanan) ?></p>
                <p><strong>Total Hutang:</strong> <?= formatRupiah($total_hutang) ?></p>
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
                <h6 class="m-0 font-weight-bold text-primary">Detail Anggota</h6>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-bordered" id="dataTable">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Nomor Anggota</th>
                                <th>Nama Lengkap</th>
                                <th>NIK</th>
                                <th>Jenis Kelamin</th>
                                <th>Tanggal Lahir</th>
                                <th>Usia</th>
                                <th>Status Nikah</th>
                                <th>Alamat</th>
                                <th>Telepon</th>
                                <th>Email</th>
                                <th>Pekerjaan</th>
                                <th>Tanggal Masuk</th>
                                <th>Status</th>
                                <th>Rekening</th>
                                <th>Total Simpanan</th>
                                <th>Total Hutang</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $no = 1;
                            foreach ($anggota as $item): 
                                $badge_class = '';
                                switch ($item['status_anggota']) {
                                    case 'Aktif': $badge_class = 'success'; break;
                                    case 'Tidak Aktif': $badge_class = 'warning'; break;
                                    case 'Keluar': $badge_class = 'danger'; break;
                                }
                                $usia = date_diff(date_create($item['tanggal_lahir']), date_create('today'))->y;
                            ?>
                                <tr>
                                    <td><?= $no++ ?></td>
                                    <td><?= htmlspecialchars($item['nomor_anggota']) ?></td>
                                    <td><?= htmlspecialchars($item['nama_lengkap']) ?></td>
                                    <td><?= htmlspecialchars($item['nik']) ?></td>
                                    <td><?= htmlspecialchars($jenis_kelamin_list[$item['jenis_kelamin']] ?? $item['jenis_kelamin']) ?></td>
                                    <td><?= formatDate($item['tanggal_lahir']) ?></td>
                                    <td><?= number_format($usia) ?> Thn</td>
                                    <td><?= htmlspecialchars($item['status_perkawinan']) ?></td>
                                    <td><?= htmlspecialchars($item['alamat']) ?></td>
                                    <td><?= htmlspecialchars($item['telepon']) ?></td>
                                    <td><?= htmlspecialchars($item['email']) ?></td>
                                    <td><?= htmlspecialchars($item['pekerjaan']) ?></td>
                                    <td><?= formatDate($item['tanggal_masuk']) ?></td>
                                    <td>
                                        <span class="badge bg-<?= $badge_class ?>">
                                            <?= htmlspecialchars($item['status_anggota']) ?>
                                        </span>
                                    </td>
                                    <td><?= number_format($item['jumlah_rekening']) ?></td>
                                    <td><?= formatRupiah($item['total_simpanan']) ?></td>
                                    <td><?= formatRupiah($item['total_hutang']) ?></td>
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
    a.download = 'laporan-anggota-<?= date('Y-m-d') ?>.xls';
    a.click();
}

function exportToPDF() {
    // Simple PDF export using window.print() with custom styling
    const printWindow = window.open('', '_blank');
    printWindow.document.write(`
        <html>
        <head>
            <title>Laporan Anggota - <?= date('Y-m-d') ?></title>
            <style>
                body { font-family: Arial, sans-serif; }
                table { width: 100%; border-collapse: collapse; }
                th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
                th { background-color: #f2f2f2; }
                .header { text-align: center; margin-bottom: 20px; }
            </style>
        </head>
        <body>
            <div class="header">
                <h2>LAPORAN ANGGOTA</h2>
                <p>KSPPS Perambabulan Makmur Abadi</p>
                <p>Periode: <?= formatDate($tanggal_awal) ?> s/d <?= formatDate($tanggal_akhir) ?></p>
                <p>Tanggal Cetak: <?= formatDateTime(date('Y-m-d H:i:s')) ?></p>
            </div>
            ${document.getElementById('dataTable').outerHTML}
        </body>
        </html>
    `);
    printWindow.document.close();
    printWindow.print();
}

$(document).ready(function() {
    $('#dataTable').DataTable({
        "language": {
            "url": "//cdn.datatables.net/plug-ins/1.13.6/i18n/id.json"
        },
        "order": [[12, "desc"]],
        "pageLength": 25
    });
});
</script>

<?php include '../templates/footer.php'; ?>