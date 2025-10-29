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

$page_title = "Neraca";
include '../templates/header.php';

// Get filter parameters
$tanggal = isset($_GET['tanggal']) ? $_GET['tanggal'] : date('Y-m-d');

// Get all active accounts grouped by type
$asset_accounts = fetchAll("
    SELECT * FROM kode_akun 
    WHERE tipe_akun = 'Asset' AND is_active = 1 
    ORDER BY kode_akun
");

$liability_accounts = fetchAll("
    SELECT * FROM kode_akun 
    WHERE tipe_akun = 'Liabilitas' AND is_active = 1 
    ORDER BY kode_akun
");

$equity_accounts = fetchAll("
    SELECT * FROM kode_akun 
    WHERE tipe_akun = 'Ekuitas' AND is_active = 1 
    ORDER BY kode_akun
");

// Calculate totals
$total_asset = 0;
$total_liability = 0;
$total_equity = 0;

foreach ($asset_accounts as $account) {
    $total_asset += $account['saldo_akhir'];
}

foreach ($liability_accounts as $account) {
    $total_liability += $account['saldo_akhir'];
}

foreach ($equity_accounts as $account) {
    $total_equity += $account['saldo_akhir'];
}

$total_liability_equity = $total_liability + $total_equity;
$selisih = $total_asset - $total_liability_equity;
?>

<div class="row mb-4">
    <div class="col-12">
        <div class="card shadow">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">Filter Neraca</h6>
            </div>
            <div class="card-body">
                <form method="GET" class="row g-3">
                    <div class="col-md-4">
                        <label for="tanggal" class="form-label">Tanggal Neraca</label>
                        <input type="date" class="form-control" id="tanggal" name="tanggal" 
                               value="<?= htmlspecialchars($tanggal) ?>">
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
            <div class="card-header py-3 bg-primary text-white">
                <h6 class="m-0 font-weight-bold">AKTIVA (ASSET)</h6>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-sm">
                        <thead>
                            <tr>
                                <th>Kode Akun</th>
                                <th>Nama Akun</th>
                                <th class="text-end">Saldo (Rp)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($asset_accounts as $account): ?>
                                <tr>
                                    <td><?= htmlspecialchars($account['kode_akun']) ?></td>
                                    <td><?= htmlspecialchars($account['nama_akun']) ?></td>
                                    <td class="text-end"><?= formatRupiah($account['saldo_akhir']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot class="table-active">
                            <tr>
                                <th colspan="2">Total Aktiva</th>
                                <th class="text-end"><?= formatRupiah($total_asset) ?></th>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-6">
        <div class="card shadow">
            <div class="card-header py-3 bg-warning text-dark">
                <h6 class="m-0 font-weight-bold">KEWAJIBAN (LIABILITAS)</h6>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-sm">
                        <thead>
                            <tr>
                                <th>Kode Akun</th>
                                <th>Nama Akun</th>
                                <th class="text-end">Saldo (Rp)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($liability_accounts as $account): ?>
                                <tr>
                                    <td><?= htmlspecialchars($account['kode_akun']) ?></td>
                                    <td><?= htmlspecialchars($account['nama_akun']) ?></td>
                                    <td class="text-end"><?= formatRupiah($account['saldo_akhir']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot class="table-active">
                            <tr>
                                <th colspan="2">Total Kewajiban</th>
                                <th class="text-end"><?= formatRupiah($total_liability) ?></th>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
        
        <div class="card shadow mt-3">
            <div class="card-header py-3 bg-info text-white">
                <h6 class="m-0 font-weight-bold">MODAL (EKUITAS)</h6>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-sm">
                        <thead>
                            <tr>
                                <th>Kode Akun</th>
                                <th>Nama Akun</th>
                                <th class="text-end">Saldo (Rp)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($equity_accounts as $account): ?>
                                <tr>
                                    <td><?= htmlspecialchars($account['kode_akun']) ?></td>
                                    <td><?= htmlspecialchars($account['nama_akun']) ?></td>
                                    <td class="text-end"><?= formatRupiah($account['saldo_akhir']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot class="table-active">
                            <tr>
                                <th colspan="2">Total Modal</th>
                                <th class="text-end"><?= formatRupiah($total_equity) ?></th>
                            </tr>
                            <tr>
                                <th colspan="2">Total Kewajiban + Modal</th>
                                <th class="text-end"><?= formatRupiah($total_liability_equity) ?></th>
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
                <h6 class="m-0 font-weight-bold">RINGKASAN NERACA</h6>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <h5>AKTIVA</h5>
                        <hr>
                        <table class="table table-sm">
                            <tr>
                                <td>Total Aktiva</td>
                                <td class="text-end"><strong><?= formatRupiah($total_asset) ?></strong></td>
                            </tr>
                        </table>
                    </div>
                    <div class="col-md-6">
                        <h5>PASIVA</h5>
                        <hr>
                        <table class="table table-sm">
                            <tr>
                                <td>Total Kewajiban</td>
                                <td class="text-end"><?= formatRupiah($total_liability) ?></td>
                            </tr>
                            <tr>
                                <td>Total Modal</td>
                                <td class="text-end"><?= formatRupiah($total_equity) ?></td>
                            </tr>
                            <tr class="table-active">
                                <td><strong>Total Kewajiban + Modal</strong></td>
                                <td class="text-end"><strong><?= formatRupiah($total_liability_equity) ?></strong></td>
                            </tr>
                        </table>
                    </div>
                </div>
                
                <?php if (abs($selisih) > 0.01): ?>
                <div class="alert alert-warning mt-3">
                    <strong>Perhatian:</strong> Neraca tidak balance! Selisih: <?= formatRupiah(abs($selisih)) ?>
                </div>
                <?php else: ?>
                <div class="alert alert-success mt-3">
                    <strong>✓ Neraca Balance:</strong> Aktiva = Kewajiban + Modal
                </div>
                <?php endif; ?>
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
    a.download = 'neraca-<?= date('Y-m-d') ?>.xls';
    a.click();
}
</script>

<?php include '../templates/footer.php'; ?>