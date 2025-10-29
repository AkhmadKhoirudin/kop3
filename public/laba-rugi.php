<?php
require_once '../config/config.php';
require_once '../app/helpers.php';

// session_start();
requireLogin();

// Cek role - admin, staff, dan member bisa akses
if (!hasRole(['admin', 'staff', 'member'])) {
    header('Location: dashboard.php');
    exit;
}

$page_title = "Laba Rugi";
include '../templates/header.php';

// Get filter parameters
$tanggal_awal = isset($_GET['tanggal_awal']) ? $_GET['tanggal_awal'] : date('Y-m-01');
$tanggal_akhir = isset($_GET['tanggal_akhir']) ? $_GET['tanggal_akhir'] : date('Y-m-d');

// Get pendapatan accounts
$pendapatan_accounts = fetchAll("
    SELECT * FROM kode_akun 
    WHERE tipe_akun = 'Pendapatan' AND is_active = 1 
    ORDER BY kode_akun
");

// Get beban accounts
$beban_accounts = fetchAll("
    SELECT * FROM kode_akun 
    WHERE tipe_akun = 'Beban' AND is_active = 1 
    ORDER BY kode_akun
");

// Calculate totals
$total_pendapatan = 0;
$total_beban = 0;

foreach ($pendapatan_accounts as $account) {
    $total_pendapatan += $account['saldo_akhir'];
}

foreach ($beban_accounts as $account) {
    $total_beban += $account['saldo_akhir'];
}

$laba_rugi_kotor = $total_pendapatan - $total_beban;
$laba_rugi_bersih = $laba_rugi_kotor;
?>

<div class="row mb-4">
    <div class="col-12">
        <div class="card shadow">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">Filter Laba Rugi</h6>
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
                        <label class="form-label">&nbsp;</label>
                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-filter"></i> Tampilkan
                            </button>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">&nbsp;</label>
                        <div class="d-grid gap-2">
                            <button type="button" class="btn btn-success" onclick="exportToExcel()">
                                <i class="fas fa-file-excel"></i> Export Excel
                            </button>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">&nbsp;</label>
                        <div class="d-grid gap-2">
                            <button type="button" class="btn btn-danger" onclick="window.print()">
                                <i class="fas fa-print"></i> Cetak
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-6">
        <div class="card shadow">
            <div class="card-header py-3 bg-success text-white">
                <h6 class="m-0 font-weight-bold">PENDAPATAN</h6>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-sm">
                        <thead>
                            <tr>
                                <th>Kode Akun</th>
                                <th>Nama Akun</th>
                                <th class="text-end">Jumlah (Rp)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($pendapatan_accounts as $account): ?>
                                <tr>
                                    <td><?= htmlspecialchars($account['kode_akun']) ?></td>
                                    <td><?= htmlspecialchars($account['nama_akun']) ?></td>
                                    <td class="text-end"><?= formatRupiah($account['saldo_akhir']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot class="table-active">
                            <tr>
                                <th colspan="2">Total Pendapatan</th>
                                <th class="text-end"><?= formatRupiah($total_pendapatan) ?></th>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-6">
        <div class="card shadow">
            <div class="card-header py-3 bg-danger text-white">
                <h6 class="m-0 font-weight-bold">BEBAN</h6>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-sm">
                        <thead>
                            <tr>
                                <th>Kode Akun</th>
                                <th>Nama Akun</th>
                                <th class="text-end">Jumlah (Rp)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($beban_accounts as $account): ?>
                                <tr>
                                    <td><?= htmlspecialchars($account['kode_akun']) ?></td>
                                    <td><?= htmlspecialchars($account['nama_akun']) ?></td>
                                    <td class="text-end"><?= formatRupiah($account['saldo_akhir']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot class="table-active">
                            <tr>
                                <th colspan="2">Total Beban</th>
                                <th class="text-end"><?= formatRupiah($total_beban) ?></th>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row mt-4">
    <div class="col-12">
        <div class="card shadow">
            <div class="card-header py-3 bg-dark text-white">
                <h6 class="m-0 font-weight-bold">PERHITUNGAN LABA RUGI</h6>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <table class="table table-sm">
                            <tr>
                                <td>Total Pendapatan</td>
                                <td class="text-end"><?= formatRupiah($total_pendapatan) ?></td>
                            </tr>
                            <tr>
                                <td>Total Beban</td>
                                <td class="text-end">(<?= formatRupiah($total_beban) ?>)</td>
                            </tr>
                            <tr class="table-active">
                                <th>Laba/Rugi Bersih</th>
                                <th class="text-end">
                                    <?php if ($laba_rugi_bersih >= 0): ?>
                                        <span class="text-success"><?= formatRupiah($laba_rugi_bersih) ?></span>
                                    <?php else: ?>
                                        <span class="text-danger"><?= formatRupiah(abs($laba_rugi_bersih)) ?></span>
                                    <?php endif; ?>
                                </th>
                            </tr>
                        </table>
                    </div>
                    <div class="col-md-6">
                        <div class="alert <?= $laba_rugi_bersih >= 0 ? 'alert-success' : 'alert-danger' ?>">
                            <h5 class="alert-heading">
                                <?= $laba_rugi_bersih >= 0 ? 'LABA' : 'RUGI' ?> BERSIH
                            </h5>
                            <p class="mb-0">
                                Periode: <?= formatDate($tanggal_awal) ?> s/d <?= formatDate($tanggal_akhir) ?>
                            </p>
                            <hr>
                            <h4 class="mb-0">
                                <?= $laba_rugi_bersih >= 0 ? formatRupiah($laba_rugi_bersih) : formatRupiah(abs($laba_rugi_bersih)) ?>
                            </h4>
                        </div>
                        
                        <div class="mt-3">
                            <h6>Informasi Periode</h6>
                            <p><strong>Periode Laporan:</strong> <?= formatDate($tanggal_awal) ?> s/d <?= formatDate($tanggal_akhir) ?></p>
                            <p><strong>Total Transaksi Pendapatan:</strong> <?= number_format(count($pendapatan_accounts)) ?> akun</p>
                            <p><strong>Total Transaksi Beban:</strong> <?= number_format(count($beban_accounts)) ?> akun</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function exportToExcel() {
    const table = document.querySelector('table');
    const html = table.outerHTML;
    const url = 'data:application/vnd.ms-excel,' + escape(html);
    const a = document.createElement('a');
    a.href = url;
    a.download = 'laba-rugi-<?= date('Y-m-d') ?>.xls';
    a.click();
}
</script>

<?php include '../templates/footer.php'; ?>