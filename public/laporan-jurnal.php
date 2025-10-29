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

$page_title = "Laporan Jurnal";
include '../templates/header.php';

// Get filter parameters
$tanggal_awal = isset($_GET['tanggal_awal']) ? $_GET['tanggal_awal'] : date('Y-m-01');
$tanggal_akhir = isset($_GET['tanggal_akhir']) ? $_GET['tanggal_akhir'] : date('Y-m-d');
$status_jurnal = isset($_GET['status_jurnal']) ? $_GET['status_jurnal'] : '';
$kode_akun_id = isset($_GET['kode_akun_id']) ? $_GET['kode_akun_id'] : '';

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

if ($status_jurnal) {
    $where_conditions[] = "j.status = :status_jurnal";
    $params['status_jurnal'] = $status_jurnal;
}

$where_sql = $where_conditions ? "WHERE " . implode(" AND ", $where_conditions) : "";

// Get journal data with details
$query = "
    SELECT 
        j.*,
        u.username,
        (SELECT COUNT(*) FROM jurnal_detail jd WHERE jd.jurnal_id = j.id) as jumlah_detail
    FROM jurnal j
    LEFT JOIN users u ON j.user_id = u.id
    $where_sql
    ORDER BY j.tanggal_jurnal DESC, j.kode_jurnal DESC
";

$jurnal = fetchAll($query, $params);

// Get journal details for each journal entry
$jurnal_details = [];
foreach ($jurnal as $jurnal_item) {
    $detail_query = "
        SELECT 
            jd.*,
            ka.kode_akun,
            ka.nama_akun,
            ka.tipe_akun
        FROM jurnal_detail jd
        LEFT JOIN kode_akun ka ON jd.kode_akun_id = ka.id
        WHERE jd.jurnal_id = :jurnal_id
        ORDER BY jd.id
    ";
    $jurnal_details[$jurnal_item['id']] = fetchAll($detail_query, ['jurnal_id' => $jurnal_item['id']]);
}

// Get summary by status
$summary_query = "
    SELECT 
        status,
        COUNT(*) as jumlah_jurnal,
        SUM(total_debit) as total_debit,
        SUM(total_kredit) as total_kredit
    FROM jurnal j
    $where_sql
    GROUP BY status
    ORDER BY status
";

$summary_by_status = fetchAll($summary_query, $params);

// Get account list for dropdown
$kode_akun = fetchAll("SELECT * FROM kode_akun WHERE is_active = 1 ORDER BY kode_akun, nama_akun");

// Get status list
$status_list = ['Draft', 'Posting', 'Batal'];

// Calculate totals
$total_jurnal = count($jurnal);
$total_debit = array_sum(array_column($jurnal, 'total_debit'));
$total_kredit = array_sum(array_column($jurnal, 'total_kredit'));
?>

<div class="row mb-4">
    <div class="col-12">
        <div class="card shadow">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">Filter Laporan Jurnal</h6>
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
                        <label for="status_jurnal" class="form-label">Status Jurnal</label>
                        <select class="form-control" id="status_jurnal" name="status_jurnal">
                            <option value="">Semua Status</option>
                            <?php foreach ($status_list as $status): ?>
                                <option value="<?= htmlspecialchars($status) ?>" 
                                        <?= $status_jurnal == $status ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($status) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label for="kode_akun_id" class="form-label">Kode Akun</label>
                        <select class="form-control" id="kode_akun_id" name="kode_akun_id">
                            <option value="">Semua Akun</option>
                            <?php foreach ($kode_akun as $akun): ?>
                                <option value="<?= htmlspecialchars($akun['id']) ?>" 
                                        <?= $kode_akun_id == $akun['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($akun['kode_akun']) ?> - <?= htmlspecialchars($akun['nama_akun']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-12">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-filter"></i> Filter
                        </button>
                        <a href="laporan-jurnal.php" class="btn btn-secondary">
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
                <h6 class="m-0 font-weight-bold text-primary">Ringkasan Jurnal per Status</h6>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-sm">
                        <thead>
                            <tr>
                                <th>Status</th>
                                <th>Jumlah Jurnal</th>
                                <th>Total Debit</th>
                                <th>Total Kredit</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $total_jurnal_ringkasan = 0;
                            $total_debit_ringkasan = 0;
                            $total_kredit_ringkasan = 0;
                            foreach ($summary_by_status as $item): 
                                $total_jurnal_ringkasan += $item['jumlah_jurnal'];
                                $total_debit_ringkasan += $item['total_debit'];
                                $total_kredit_ringkasan += $item['total_kredit'];
                            ?>
                                <tr>
                                    <td><?= htmlspecialchars($item['status']) ?></td>
                                    <td><?= number_format($item['jumlah_jurnal']) ?></td>
                                    <td><?= formatRupiah($item['total_debit']) ?></td>
                                    <td><?= formatRupiah($item['total_kredit']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                            <tr class="table-active">
                                <th>Total</th>
                                <th><?= number_format($total_jurnal_ringkasan) ?></th>
                                <th><?= formatRupiah($total_debit_ringkasan) ?></th>
                                <th><?= formatRupiah($total_kredit_ringkasan) ?></th>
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
                <p><strong>Total Jurnal:</strong> <?= number_format($total_jurnal) ?></p>
                <p><strong>Total Debit:</strong> <?= formatRupiah($total_debit) ?></p>
                <p><strong>Total Kredit:</strong> <?= formatRupiah($total_kredit) ?></p>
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
                <h6 class="m-0 font-weight-bold text-primary">Detail Jurnal Umum</h6>
            </div>
            <div class="card-body">
                <?php 
                $no = 1;
                foreach ($jurnal as $jurnal_item): 
                    $badge_class = '';
                    switch ($jurnal_item['status']) {
                        case 'Posting': $badge_class = 'success'; break;
                        case 'Draft': $badge_class = 'warning'; break;
                        case 'Batal': $badge_class = 'danger'; break;
                    }
                    
                    $details = $jurnal_details[$jurnal_item['id']] ?? [];
                ?>
                    <div class="card mb-3">
                        <div class="card-header bg-light">
                            <div class="row">
                                <div class="col-md-6">
                                    <strong><?= htmlspecialchars($jurnal_item['kode_jurnal']) ?></strong> - 
                                    <?= formatDate($jurnal_item['tanggal_jurnal']) ?>
                                </div>
                                <div class="col-md-6 text-end">
                                    <span class="badge bg-<?= $badge_class ?>">
                                        <?= htmlspecialchars($jurnal_item['status']) ?>
                                    </span>
                                    <button class="btn btn-sm btn-outline-primary" onclick="toggleDetails(<?= $jurnal_item['id'] ?>)">
                                        <i class="fas fa-eye"></i> Detail
                                    </button>
                                </div>
                            </div>
                            <div class="row mt-2">
                                <div class="col-md-12">
                                    <small><strong>Keterangan:</strong> <?= htmlspecialchars($jurnal_item['keterangan']) ?></small>
                                    <?php if ($jurnal_item['referensi']): ?>
                                        <br><small><strong>Referensi:</strong> <?= htmlspecialchars($jurnal_item['referensi']) ?></small>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        <div class="card-body" id="details-<?= $jurnal_item['id'] ?>" style="display: none;">
                            <div class="table-responsive">
                                <table class="table table-sm">
                                    <thead>
                                        <tr>
                                            <th>Kode Akun</th>
                                            <th>Nama Akun</th>
                                            <th>Tipe</th>
                                            <th>Debit</th>
                                            <th>Kredit</th>
                                            <th>Keterangan</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php 
                                        $total_debit_detail = 0;
                                        $total_kredit_detail = 0;
                                        foreach ($details as $detail): 
                                            $total_debit_detail += $detail['debit'];
                                            $total_kredit_detail += $detail['kredit'];
                                        ?>
                                            <tr>
                                                <td><?= htmlspecialchars($detail['kode_akun']) ?></td>
                                                <td><?= htmlspecialchars($detail['nama_akun']) ?></td>
                                                <td><?= htmlspecialchars($detail['tipe_akun']) ?></td>
                                                <td><?= formatRupiah($detail['debit']) ?></td>
                                                <td><?= formatRupiah($detail['kredit']) ?></td>
                                                <td><?= htmlspecialchars($detail['keterangan']) ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                        <tr class="table-active">
                                            <th colspan="3">Total</th>
                                            <th><?= formatRupiah($total_debit_detail) ?></th>
                                            <th><?= formatRupiah($total_kredit_detail) ?></th>
                                            <th></th>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                            <div class="row mt-2">
                                <div class="col-md-6">
                                    <small><strong>Dibuat oleh:</strong> <?= htmlspecialchars($jurnal_item['username'] ?? 'System') ?></small>
                                </div>
                                <div class="col-md-6 text-end">
                                    <small><strong>Tanggal:</strong> <?= formatDateTime($jurnal_item['created_at']) ?></small>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>

<script>
function toggleDetails(jurnalId) {
    const detailsDiv = document.getElementById('details-' + jurnalId);
    if (detailsDiv.style.display === 'none') {
        detailsDiv.style.display = 'block';
    } else {
        detailsDiv.style.display = 'none';
    }
}

function exportToExcel() {
    // Create a simplified table for export
    let exportHtml = `
        <table>
            <thead>
                <tr>
                    <th>No</th>
                    <th>Kode Jurnal</th>
                    <th>Tanggal</th>
                    <th>Keterangan</th>
                    <th>Referensi</th>
                    <th>Total Debit</th>
                    <th>Total Kredit</th>
                    <th>Status</th>
                    <th>Dibuat Oleh</th>
                </tr>
            </thead>
            <tbody>
    `;
    
    <?php 
    $no = 1;
    foreach ($jurnal as $jurnal_item): 
    ?>
        exportHtml += `
            <tr>
                <td><?= $no++ ?></td>
                <td><?= htmlspecialchars($jurnal_item['kode_jurnal']) ?></td>
                <td><?= formatDate($jurnal_item['tanggal_jurnal']) ?></td>
                <td><?= htmlspecialchars($jurnal_item['keterangan']) ?></td>
                <td><?= htmlspecialchars($jurnal_item['referensi'] ?? '') ?></td>
                <td><?= formatRupiah($jurnal_item['total_debit']) ?></td>
                <td><?= formatRupiah($jurnal_item['total_kredit']) ?></td>
                <td><?= htmlspecialchars($jurnal_item['status']) ?></td>
                <td><?= htmlspecialchars($jurnal_item['username'] ?? 'System') ?></td>
            </tr>
        `;
    <?php endforeach; ?>
    
    exportHtml += `
            </tbody>
        </table>
    `;
    
    const url = 'data:application/vnd.ms-excel,' + escape(exportHtml);
    const a = document.createElement('a');
    a.href = url;
    a.download = 'laporan-jurnal-<?= date('Y-m-d') ?>.xls';
    a.click();
}

$(document).ready(function() {
    // No DataTable for this page as we use custom expandable cards
});
</script>

<?php include '../templates/footer.php'; ?>