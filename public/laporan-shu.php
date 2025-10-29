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

$page_title = "Laporan SHU (Sisa Hasil Usaha)";
include '../templates/header.php';

// Get filter parameters
$tahun = isset($_GET['tahun']) ? $_GET['tahun'] : date('Y');
$bulan = isset($_GET['bulan']) ? $_GET['bulan'] : date('m');
$periode = isset($_GET['periode']) ? $_GET['periode'] : 'bulanan';

// Build date range based on period
if ($periode == 'tahunan') {
    $tanggal_awal = $tahun . '-01-01';
    $tanggal_akhir = $tahun . '-12-31';
} else {
    $tanggal_awal = date('Y-m-01', strtotime($tahun . '-' . $bulan . '-01'));
    $tanggal_akhir = date('Y-m-t', strtotime($tahun . '-' . $bulan . '-01'));
}

// Get income statement data (Pendapatan)
$pendapatan_query = "
    SELECT 
        ka.kode_akun,
        ka.nama_akun,
        ka.tipe_akun,
        SUM(jd.kredit) - SUM(jd.debit) as saldo
    FROM jurnal_detail jd
    JOIN jurnal j ON jd.jurnal_id = j.id
    JOIN kode_akun ka ON jd.kode_akun_id = ka.id
    WHERE j.tanggal_jurnal BETWEEN :tanggal_awal AND :tanggal_akhir
    AND j.status = 'Posting'
    AND ka.tipe_akun = 'Pendapatan'
    GROUP BY ka.id, ka.kode_akun, ka.nama_akun, ka.tipe_akun
    ORDER BY ka.kode_akun
";

$pendapatan = fetchAll($pendapatan_query, [
    'tanggal_awal' => $tanggal_awal,
    'tanggal_akhir' => $tanggal_akhir
]);

// Get expense data (Beban)
$beban_query = "
    SELECT 
        ka.kode_akun,
        ka.nama_akun,
        ka.tipe_akun,
        SUM(jd.debit) - SUM(jd.kredit) as saldo
    FROM jurnal_detail jd
    JOIN jurnal j ON jd.jurnal_id = j.id
    JOIN kode_akun ka ON jd.kode_akun_id = ka.id
    WHERE j.tanggal_jurnal BETWEEN :tanggal_awal AND :tanggal_akhir
    AND j.status = 'Posting'
    AND ka.tipe_akun = 'Beban'
    GROUP BY ka.id, ka.kode_akun, ka.nama_akun, ka.tipe_akun
    ORDER BY ka.kode_akun
";

$beban = fetchAll($beban_query, [
    'tanggal_awal' => $tanggal_awal,
    'tanggal_akhir' => $tanggal_akhir
]);

// Get other income (Pendapatan Lainnya)
$pendapatan_lain_query = "
    SELECT 
        ka.kode_akun,
        ka.nama_akun,
        ka.tipe_akun,
        SUM(jd.kredit) - SUM(jd.debit) as saldo
    FROM jurnal_detail jd
    JOIN jurnal j ON jd.jurnal_id = j.id
    JOIN kode_akun ka ON jd.kode_akun_id = ka.id
    WHERE j.tanggal_jurnal BETWEEN :tanggal_awal AND :tanggal_akhir
    AND j.status = 'Posting'
    AND ka.tipe_akun IN ('Pendapatan', 'Ekuitas')
    AND ka.nama_akun LIKE '%lain%'
    GROUP BY ka.id, ka.kode_akun, ka.nama_akun, ka.tipe_akun
    ORDER BY ka.kode_akun
";

$pendapatan_lain = fetchAll($pendapatan_lain_query, [
    'tanggal_awal' => $tanggal_awal,
    'tanggal_akhir' => $tanggal_akhir
]);

// Calculate totals
$total_pendapatan = array_sum(array_column($pendapatan, 'saldo'));
$total_beban = array_sum(array_column($beban, 'saldo'));
$total_pendapatan_lain = array_sum(array_column($pendapatan_lain, 'saldo'));
$shu_sebelum_pajak = $total_pendapatan - $total_beban + $total_pendapatan_lain;

// Calculate tax (if applicable)
$pajak = 0;
if ($shu_sebelum_pajak > 0) {
    $pajak = $shu_sebelum_pajak * (TAX_PERCENTAGE / 100);
}

$shu_setelah_pajak = $shu_sebelum_pajak - $pajak;

// Get member data for SHU distribution calculation
$anggota_aktif = fetchAll("
    SELECT COUNT(*) as total 
    FROM anggota 
    WHERE status_anggota = 'Aktif'
")[0]['total'];

// Get total savings and financing for ratio calculation
$total_simpanan = fetchAll("
    SELECT SUM(saldo) as total 
    FROM rekening_simpanan 
    WHERE status_rekening = 'Aktif'
")[0]['total'];

$total_pembiayaan = fetchAll("
    SELECT SUM(sisa_pembiayaan) as total 
    FROM pembiayaan 
    WHERE status_pembiayaan = 'Aktif'
")[0]['total'];

// SHU distribution components
$shu_jasa_simpanan = $shu_setelah_pajak * 0.25; // 25% for savings services
$shu_jasa_pembiayaan = $shu_setelah_pajak * 0.25; // 25% for financing services
$shu_cadangan = $shu_setelah_pajak * 0.20; // 20% for reserves
$shu_pengurus = $shu_setelah_pajak * 0.15; // 15% for management
$shu_pengawas = $shu_setelah_pajak * 0.10; // 10% for supervisors
$shu_sosial = $shu_setelah_pajak * 0.05; // 5% for social activities

// Get month list for dropdown
$bulan_list = [
    '01' => 'Januari', '02' => 'Februari', '03' => 'Maret', '04' => 'April',
    '05' => 'Mei', '06' => 'Juni', '07' => 'Juli', '08' => 'Agustus',
    '09' => 'September', '10' => 'Oktober', '11' => 'November', '12' => 'Desember'
];

// Get year range
$tahun_awal = 2020;
$tahun_akhir = date('Y');
?>

<div class="row mb-4">
    <div class="col-12">
        <div class="card shadow">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">Filter Laporan SHU</h6>
            </div>
            <div class="card-body">
                <form method="GET" class="row g-3">
                    <div class="col-md-3">
                        <label for="periode" class="form-label">Periode</label>
                        <select class="form-control" id="periode" name="periode" onchange="togglePeriodeFields()">
                            <option value="bulanan" <?= $periode == 'bulanan' ? 'selected' : '' ?>>Bulanan</option>
                            <option value="tahunan" <?= $periode == 'tahunan' ? 'selected' : '' ?>>Tahunan</option>
                        </select>
                    </div>
                    <div class="col-md-3" id="bulan-field" style="<?= $periode == 'tahunan' ? 'display: none;' : '' ?>">
                        <label for="bulan" class="form-label">Bulan</label>
                        <select class="form-control" id="bulan" name="bulan">
                            <?php foreach ($bulan_list as $kode => $nama): ?>
                                <option value="<?= htmlspecialchars($kode) ?>" 
                                        <?= $bulan == $kode ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($nama) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label for="tahun" class="form-label">Tahun</label>
                        <select class="form-control" id="tahun" name="tahun">
                            <?php for ($t = $tahun_awal; $t <= $tahun_akhir; $t++): ?>
                                <option value="<?= htmlspecialchars($t) ?>" 
                                        <?= $tahun == $t ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($t) ?>
                                </option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">&nbsp;</label>
                        <div class="btn-group w-100" role="group">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-filter"></i> Filter
                            </button>
                            <a href="laporan-shu.php" class="btn btn-secondary">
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
                <h6 class="m-0 font-weight-bold text-primary">Laporan Laba Rugi</h6>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-sm">
                        <thead>
                            <tr>
                                <th>Kode Akun</th>
                                <th>Nama Akun</th>
                                <th>Nilai</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr class="table-info">
                                <th colspan="3">PENDAPATAN</th>
                            </tr>
                            <?php foreach ($pendapatan as $item): ?>
                                <tr>
                                    <td><?= htmlspecialchars($item['kode_akun']) ?></td>
                                    <td><?= htmlspecialchars($item['nama_akun']) ?></td>
                                    <td><?= formatRupiah($item['saldo']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                            <tr class="table-active">
                                <th colspan="2">Total Pendapatan</th>
                                <th><?= formatRupiah($total_pendapatan) ?></th>
                            </tr>
                            
                            <tr class="table-info">
                                <th colspan="3">BEBAN</th>
                            </tr>
                            <?php foreach ($beban as $item): ?>
                                <tr>
                                    <td><?= htmlspecialchars($item['kode_akun']) ?></td>
                                    <td><?= htmlspecialchars($item['nama_akun']) ?></td>
                                    <td><?= formatRupiah($item['saldo']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                            <tr class="table-active">
                                <th colspan="2">Total Beban</th>
                                <th><?= formatRupiah($total_beban) ?></th>
                            </tr>
                            
                            <?php if ($total_pendapatan_lain > 0): ?>
                            <tr class="table-info">
                                <th colspan="3">PENDAPATAN LAINNYA</th>
                            </tr>
                            <?php foreach ($pendapatan_lain as $item): ?>
                                <tr>
                                    <td><?= htmlspecialchars($item['kode_akun']) ?></td>
                                    <td><?= htmlspecialchars($item['nama_akun']) ?></td>
                                    <td><?= formatRupiah($item['saldo']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                            <tr class="table-active">
                                <th colspan="2">Total Pendapatan Lainnya</th>
                                <th><?= formatRupiah($total_pendapatan_lain) ?></th>
                            </tr>
                            <?php endif; ?>
                            
                            <tr class="table-success">
                                <th colspan="2">SHU SEBELUM PAJAK</th>
                                <th><?= formatRupiah($shu_sebelum_pajak) ?></th>
                            </tr>
                            
                            <?php if ($pajak > 0): ?>
                            <tr>
                                <td colspan="2">Pajak (<?= TAX_PERCENTAGE ?>%)</td>
                                <td><?= formatRupiah($pajak) ?></td>
                            </tr>
                            <tr class="table-success">
                                <th colspan="2">SHU SETELAH PAJAK</th>
                                <th><?= formatRupiah($shu_setelah_pajak) ?></th>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card shadow">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">Informasi SHU</h6>
            </div>
            <div class="card-body">
                <p><strong>Periode:</strong> <?= $bulan_list[$bulan] ?> <?= htmlspecialchars($tahun) ?></p>
                <p><strong>Total Anggota Aktif:</strong> <?= number_format($anggota_aktif) ?></p>
                <p><strong>Total Simpanan:</strong> <?= formatRupiah($total_simpanan) ?></p>
                <p><strong>Total Pembiayaan:</strong> <?= formatRupiah($total_pembiayaan) ?></p>
                <p><strong>SHU Sebelum Pajak:</strong> <?= formatRupiah($shu_sebelum_pajak) ?></p>
                <?php if ($pajak > 0): ?>
                <p><strong>Pajak:</strong> <?= formatRupiah($pajak) ?></p>
                <p><strong>SHU Setelah Pajak:</strong> <?= formatRupiah($shu_setelah_pajak) ?></p>
                <?php endif; ?>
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
                <h6 class="m-0 font-weight-bold text-primary">Alokasi SHU</h6>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-bordered">
                        <thead>
                            <tr>
                                <th>Komponen Alokasi</th>
                                <th>Persentase</th>
                                <th>Nilai</th>
                                <th>Keterangan</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td>Jasa Simpanan</td>
                                <td>25%</td>
                                <td><?= formatRupiah($shu_jasa_simpanan) ?></td>
                                <td>Dibagikan kepada anggota berdasarkan saldo simpanan</td>
                            </tr>
                            <tr>
                                <td>Jasa Pembiayaan</td>
                                <td>25%</td>
                                <td><?= formatRupiah($shu_jasa_pembiayaan) ?></td>
                                <td>Dibagikan kepada anggota berdasarkan pembiayaan yang digunakan</td>
                            </tr>
                            <tr>
                                <td>Cadangan</td>
                                <td>20%</td>
                                <td><?= formatRupiah($shu_cadangan) ?></td>
                                <td>Ditahan sebagai cadangan koperasi</td>
                            </tr>
                            <tr>
                                <td>Pengurus</td>
                                <td>15%</td>
                                <td><?= formatRupiah($shu_pengurus) ?></td>
                                <td>Dibagikan kepada pengurus koperasi</td>
                            </tr>
                            <tr>
                                <td>Pengawas</td>
                                <td>10%</td>
                                <td><?= formatRupiah($shu_pengawas) ?></td>
                                <td>Dibagikan kepada pengawas koperasi</td>
                            </tr>
                            <tr>
                                <td>Kegiatan Sosial</td>
                                <td>5%</td>
                                <td><?= formatRupiah($shu_sosial) ?></td>
                                <td>Untuk kegiatan sosial dan kemasyarakatan</td>
                            </tr>
                            <tr class="table-active">
                                <th>Total Alokasi</th>
                                <th>100%</th>
                                <th><?= formatRupiah($shu_setelah_pajak) ?></th>
                                <th></th>
                            </tr>
                        </tbody>
                    </table>
                </div>
                
                <?php if ($anggota_aktif > 0 && $shu_setelah_pajak > 0): ?>
                <div class="mt-4">
                    <h6>Estimasi SHU per Anggota:</h6>
                    <div class="row">
                        <div class="col-md-6">
                            <p><strong>Rata-rata SHU per Anggota:</strong> <?= formatRupiah($shu_setelah_pajak / $anggota_aktif) ?></p>
                        </div>
                        <div class="col-md-6">
                            <p><strong>SHU Jasa Simpanan per 1 Juta:</strong> <?= formatRupiah($shu_jasa_simpanan / ($total_simpanan / 1000000)) ?></p>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
function togglePeriodeFields() {
    const periode = document.getElementById('periode').value;
    const bulanField = document.getElementById('bulan-field');
    
    if (periode === 'tahunan') {
        bulanField.style.display = 'none';
    } else {
        bulanField.style.display = 'block';
    }
}

function exportToExcel() {
    let exportHtml = `
        <table>
            <thead>
                <tr>
                    <th>Komponen Alokasi</th>
                    <th>Persentase</th>
                    <th>Nilai</th>
                    <th>Keterangan</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>Jasa Simpanan</td>
                    <td>25%</td>
                    <td><?= formatRupiah($shu_jasa_simpanan) ?></td>
                    <td>Dibagikan kepada anggota berdasarkan saldo simpanan</td>
                </tr>
                <tr>
                    <td>Jasa Pembiayaan</td>
                    <td>25%</td>
                    <td><?= formatRupiah($shu_jasa_pembiayaan) ?></td>
                    <td>Dibagikan kepada anggota berdasarkan pembiayaan yang digunakan</td>
                </tr>
                <tr>
                    <td>Cadangan</td>
                    <td>20%</td>
                    <td><?= formatRupiah($shu_cadangan) ?></td>
                    <td>Ditahan sebagai cadangan koperasi</td>
                </tr>
                <tr>
                    <td>Pengurus</td>
                    <td>15%</td>
                    <td><?= formatRupiah($shu_pengurus) ?></td>
                    <td>Dibagikan kepada pengurus koperasi</td>
                </tr>
                <tr>
                    <td>Pengawas</td>
                    <td>10%</td>
                    <td><?= formatRupiah($shu_pengawas) ?></td>
                    <td>Dibagikan kepada pengawas koperasi</td>
                </tr>
                <tr>
                    <td>Kegiatan Sosial</td>
                    <td>5%</td>
                    <td><?= formatRupiah($shu_sosial) ?></td>
                    <td>Untuk kegiatan sosial dan kemasyarakatan</td>
                </tr>
                <tr>
                    <th>Total Alokasi</th>
                    <th>100%</th>
                    <th><?= formatRupiah($shu_setelah_pajak) ?></th>
                    <th></th>
                </tr>
            </tbody>
        </table>
    `;
    
    const url = 'data:application/vnd.ms-excel,' + escape(exportHtml);
    const a = document.createElement('a');
    a.href = url;
    a.download = 'laporan-shu-<?= date('Y-m-d') ?>.xls';
    a.click();
}

function exportToPDF() {
    window.print();
}

$(document).ready(function() {
    // No DataTable for this page
});
</script>

<?php include '../templates/footer.php'; ?>