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

$page_title = "Buku Besar";
include '../templates/header.php';

// Get filter parameters
$kode_akun_id = isset($_GET['kode_akun_id']) ? $_GET['kode_akun_id'] : '';
$tanggal_awal = isset($_GET['tanggal_awal']) ? $_GET['tanggal_awal'] : date('Y-m-01');
$tanggal_akhir = isset($_GET['tanggal_akhir']) ? $_GET['tanggal_akhir'] : date('Y-m-d');

// Get kode akun list
$kode_akun_list = fetchAll("SELECT * FROM kode_akun WHERE is_active = 1 AND level = 3 ORDER BY kode_akun");

// Get selected akun info
$selected_akun = null;
if ($kode_akun_id) {
    $selected_akun = fetchSingle("SELECT * FROM kode_akun WHERE id = ?", [$kode_akun_id]);
}

// Get buku besar data
$buku_besar = [];
$saldo_awal = 0;
$saldo_akhir = 0;

if ($kode_akun_id) {
    // Get saldo awal sebelum periode
    $saldo_awal_data = fetchSingle("
        SELECT saldo_akhir 
        FROM kode_akun 
        WHERE id = ?
    ", [$kode_akun_id]);
    
    if ($saldo_awal_data) {
        $saldo_awal = $saldo_awal_data['saldo_akhir'];
        
        // Get transaksi dalam periode
        $query = "
            SELECT 
                jd.id,
                j.kode_jurnal,
                j.tanggal_jurnal,
                jd.keterangan,
                jd.debit,
                jd.kredit,
                j.referensi,
                j.status
            FROM jurnal_detail jd
            INNER JOIN jurnal j ON jd.jurnal_id = j.id
            WHERE jd.kode_akun_id = ? 
            AND j.tanggal_jurnal >= ? 
            AND j.tanggal_jurnal <= ?
            AND j.status = 'Posting'
            ORDER BY j.tanggal_jurnal ASC, j.kode_jurnal ASC
        ";
        
        $buku_besar = fetchAll($query, [$kode_akun_id, $tanggal_awal, $tanggal_akhir]);
        
        // Calculate running balance
        $saldo_berjalan = $saldo_awal;
        foreach ($buku_besar as &$item) {
            if ($selected_akun['saldo_normal'] == 'Debit') {
                $saldo_berjalan += $item['debit'];
                $saldo_berjalan -= $item['kredit'];
            } else {
                $saldo_berjalan += $item['kredit'];
                $saldo_berjalan -= $item['debit'];
            }
            $item['saldo_berjalan'] = $saldo_berjalan;
        }
        
        $saldo_akhir = $saldo_berjalan;
    }
}
?>

<div class="row mb-4">
    <div class="col-12">
        <div class="card shadow">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">Filter Buku Besar</h6>
            </div>
            <div class="card-body">
                <form method="GET" class="row g-3">
                    <div class="col-md-4">
                        <label for="kode_akun_id" class="form-label">Kode Akun</label>
                        <select class="form-control" id="kode_akun_id" name="kode_akun_id" required>
                            <option value="">Pilih Akun</option>
                            <?php foreach ($kode_akun_list as $akun): ?>
                                <option value="<?= htmlspecialchars($akun['id']) ?>" 
                                        <?= $kode_akun_id == $akun['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($akun['kode_akun']) ?> - <?= htmlspecialchars($akun['nama_akun']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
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
                </form>
            </div>
        </div>
    </div>
</div>

<?php if ($selected_akun): ?>
<div class="row mb-4">
    <div class="col-md-8">
        <div class="card shadow">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">Buku Besar: <?= htmlspecialchars($selected_akun['kode_akun']) ?> - <?= htmlspecialchars($selected_akun['nama_akun']) ?></h6>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-bordered" id="dataTable">
                        <thead>
                            <tr>
                                <th>Tanggal</th>
                                <th>Kode Jurnal</th>
                                <th>Keterangan</th>
                                <th>Referensi</th>
                                <th>Debit (Rp)</th>
                                <th>Kredit (Rp)</th>
                                <th>Saldo (Rp)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr class="table-info">
                                <td colspan="4"><strong>Saldo Awal</strong></td>
                                <td colspan="2"></td>
                                <td class="text-end"><strong><?= formatRupiah($saldo_awal) ?></strong></td>
                            </tr>
                            <?php foreach ($buku_besar as $item): ?>
                                <tr>
                                    <td><?= formatDate($item['tanggal_jurnal']) ?></td>
                                    <td>
                                        <a href="jurnal-detail.php?id=<?= $item['id'] ?>" class="text-decoration-none">
                                            <?= htmlspecialchars($item['kode_jurnal']) ?>
                                        </a>
                                    </td>
                                    <td><?= htmlspecialchars($item['keterangan'] ?? '-') ?></td>
                                    <td><?= htmlspecialchars($item['referensi'] ?? '-') ?></td>
                                    <td class="text-end"><?= formatRupiah($item['debit']) ?></td>
                                    <td class="text-end"><?= formatRupiah($item['kredit']) ?></td>
                                    <td class="text-end">
                                        <strong><?= formatRupiah($item['saldo_berjalan']) ?></strong>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            <tr class="table-success">
                                <td colspan="4"><strong>Saldo Akhir</strong></td>
                                <td colspan="2"></td>
                                <td class="text-end"><strong><?= formatRupiah($saldo_akhir) ?></strong></td>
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
                <h6 class="m-0 font-weight-bold text-primary">Ringkasan Akun</h6>
            </div>
            <div class="card-body">
                <p><strong>Kode Akun:</strong> <?= htmlspecialchars($selected_akun['kode_akun']) ?></p>
                <p><strong>Nama Akun:</strong> <?= htmlspecialchars($selected_akun['nama_akun']) ?></p>
                <p><strong>Tipe Akun:</strong> <?= htmlspecialchars($selected_akun['tipe_akun']) ?></p>
                <p><strong>Saldo Normal:</strong> <?= htmlspecialchars($selected_akun['saldo_normal']) ?></p>
                <p><strong>Kategori:</strong> <?= htmlspecialchars($selected_akun['kategori_akun'] ?? '-') ?></p>
                <hr>
                <p><strong>Periode:</strong> <?= formatDate($tanggal_awal) ?> s/d <?= formatDate($tanggal_akhir) ?></p>
                <p><strong>Saldo Awal:</strong> <?= formatRupiah($saldo_awal) ?></p>
                <p><strong>Saldo Akhir:</strong> <?= formatRupiah($saldo_akhir) ?></p>
                <p><strong>Mutasi:</strong> <?= formatRupiah(abs($saldo_akhir - $saldo_awal)) ?></p>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<script src="../app/datatable-helper.js"></script>
<script>
// Inisialisasi DataTable dengan helper
safeInitDataTable('#dataTable', {
    "language": {
        "url": "//cdn.datatables.net/plug-ins/1.13.6/i18n/id.json"
    },
    "order": [[0, "asc"]],
    "pageLength": 50,
    "searching": false,
    "lengthChange": false
});
</script>

<?php include '../templates/footer.php'; ?>