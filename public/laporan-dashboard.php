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

$page_title = "Dashboard Laporan";
include __DIR__ . '/../templates/header.php';

// Get current date for default filters
$tanggal_hari_ini = date('Y-m-d');
$tanggal_awal_bulan = date('Y-m-01');
$tanggal_akhir_bulan = date('Y-m-t');

// Get summary statistics for dashboard
$stats = [];

// Transaction statistics
$transaksi_stats = fetchSingle("
    SELECT 
        COUNT(*) as total_transaksi,
        SUM(jumlah) as total_nominal,
        COUNT(CASE WHEN status = 'Sukses' THEN 1 END) as transaksi_sukses,
        COUNT(CASE WHEN tanggal_transaksi = CURDATE() THEN 1 END) as transaksi_hari_ini
    FROM transaksi 
    WHERE tanggal_transaksi BETWEEN :awal AND :akhir
", ['awal' => $tanggal_awal_bulan, 'akhir' => $tanggal_akhir_bulan]);

$stats['transaksi'] = $transaksi_stats;

// Savings statistics
$simpanan_stats = fetchSingle("
    SELECT 
        COUNT(*) as total_rekening,
        SUM(saldo) as total_saldo,
        COUNT(CASE WHEN status_rekening = 'Aktif' THEN 1 END) as rekening_aktif,
        COUNT(CASE WHEN tanggal_buka >= DATE_SUB(CURDATE(), INTERVAL 30 DAY) THEN 1 END) as rekening_baru
    FROM rekening_simpanan
");

$stats['simpanan'] = $simpanan_stats;

// Financing statistics
$pembiayaan_stats = fetchSingle("
    SELECT 
        COUNT(*) as total_pembiayaan,
        SUM(jumlah_pembiayaan) as total_nilai,
        SUM(sisa_pembiayaan) as total_sisa,
        COUNT(CASE WHEN status_pembiayaan = 'Aktif' THEN 1 END) as pembiayaan_aktif,
        COUNT(CASE WHEN tanggal_pencairan >= DATE_SUB(CURDATE(), INTERVAL 30 DAY) THEN 1 END) as pembiayaan_baru
    FROM pembiayaan
");

$stats['pembiayaan'] = $pembiayaan_stats;

// Member statistics
$anggota_stats = fetchSingle("
    SELECT 
        COUNT(*) as total_anggota,
        COUNT(CASE WHEN status_anggota = 'Aktif' THEN 1 END) as anggota_aktif,
        COUNT(CASE WHEN tanggal_masuk >= DATE_SUB(CURDATE(), INTERVAL 30 DAY) THEN 1 END) as anggota_baru,
        COUNT(CASE WHEN jenis_kelamin = 'L' THEN 1 END) as laki_laki,
        COUNT(CASE WHEN jenis_kelamin = 'P' THEN 1 END) as perempuan
    FROM anggota
");

$stats['anggota'] = $anggota_stats;

// Monthly transaction trend
$tren_transaksi = fetchAll("
    SELECT 
        DATE_FORMAT(tanggal_transaksi, '%Y-%m') as bulan,
        COUNT(*) as jumlah_transaksi,
        SUM(jumlah) as total_nominal,
        COUNT(CASE WHEN jenis_transaksi = 'Setor Tunai' THEN 1 END) as setoran,
        COUNT(CASE WHEN jenis_transaksi = 'Tarik Tunai' THEN 1 END) as penarikan
    FROM transaksi 
    WHERE tanggal_transaksi >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
    AND status = 'Sukses'
    GROUP BY DATE_FORMAT(tanggal_transaksi, '%Y-%m')
    ORDER BY bulan DESC
    LIMIT 6
");

// Product performance
$produk_simpanan = fetchAll("
    SELECT 
        ps.nama_produk,
        COUNT(rs.id) as jumlah_rekening,
        SUM(rs.saldo) as total_saldo
    FROM produk_simpanan ps
    LEFT JOIN rekening_simpanan rs ON ps.id = rs.produk_simpanan_id AND rs.status_rekening = 'Aktif'
    WHERE ps.is_active = 1
    GROUP BY ps.id, ps.nama_produk
    ORDER BY total_saldo DESC
");

$produk_pembiayaan = fetchAll("
    SELECT 
        pp.nama_produk,
        COUNT(p.id) as jumlah_pembiayaan,
        SUM(p.jumlah_pembiayaan) as total_pembiayaan,
        SUM(p.sisa_pembiayaan) as total_sisa
    FROM produk_pembiayaan pp
    LEFT JOIN pembiayaan p ON pp.id = p.produk_pembiayaan_id
    WHERE pp.is_active = 1
    GROUP BY pp.id, pp.nama_produk
    ORDER BY total_pembiayaan DESC
");

// Recent activities
$aktivitas_terbaru = fetchAll("
    SELECT 
        'Transaksi' as jenis,
        t.kode_transaksi as kode,
        t.tanggal_transaksi as tanggal,
        t.jenis_transaksi as keterangan,
        t.jumlah as nilai,
        a.nama_lengkap
    FROM transaksi t
    JOIN anggota a ON t.anggota_id = a.id
    WHERE t.status = 'Sukses'
    ORDER BY t.created_at DESC
    LIMIT 10
");

?>

<div class="row mb-4">
    <div class="col-12">
        <div class="card shadow">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">Dashboard Laporan Koperasi</h6>
            </div>
            <div class="card-body">
                <p class="text-muted">Ringkasan kinerja koperasi periode <?= formatDate($tanggal_awal_bulan) ?> s/d <?= formatDate($tanggal_akhir_bulan) ?></p>
            </div>
        </div>
    </div>
</div>

<!-- Statistics Cards -->
<div class="row mb-4">
    <div class="col-xl-3 col-md-6 mb-4">
        <div class="card border-left-primary shadow h-100 py-2">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                            Total Transaksi Bulan Ini
                        </div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800">
                            <?= number_format($stats['transaksi']['total_transaksi'] ?? 0) ?>
                        </div>
                        <div class="text-xs text-muted">
                            Rp <?= formatRupiah($stats['transaksi']['total_nominal'] ?? 0) ?>
                        </div>
                    </div>
                    <div class="col-auto">
                        <i class="fas fa-exchange-alt fa-2x text-gray-300"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-md-6 mb-4">
        <div class="card border-left-success shadow h-100 py-2">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                            Total Simpanan
                        </div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800">
                            Rp <?= formatRupiah($stats['simpanan']['total_saldo'] ?? 0) ?>
                        </div>
                        <div class="text-xs text-muted">
                            <?= number_format($stats['simpanan']['total_rekening'] ?? 0) ?> Rekening
                        </div>
                    </div>
                    <div class="col-auto">
                        <i class="fas fa-piggy-bank fa-2x text-gray-300"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-md-6 mb-4">
        <div class="card border-left-info shadow h-100 py-2">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-info text-uppercase mb-1">
                            Total Pembiayaan
                        </div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800">
                            Rp <?= formatRupiah($stats['pembiayaan']['total_nilai'] ?? 0) ?>
                        </div>
                        <div class="text-xs text-muted">
                            <?= number_format($stats['pembiayaan']['total_pembiayaan'] ?? 0) ?> Akun
                        </div>
                    </div>
                    <div class="col-auto">
                        <i class="fas fa-hand-holding-usd fa-2x text-gray-300"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-md-6 mb-4">
        <div class="card border-left-warning shadow h-100 py-2">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">
                            Total Anggota
                        </div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800">
                            <?= number_format($stats['anggota']['total_anggota'] ?? 0) ?>
                        </div>
                        <div class="text-xs text-muted">
                            <?= number_format($stats['anggota']['anggota_aktif'] ?? 0) ?> Aktif
                        </div>
                    </div>
                    <div class="col-auto">
                        <i class="fas fa-users fa-2x text-gray-300"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Quick Access to Reports -->
<div class="row mb-4">
    <div class="col-12">
        <div class="card shadow">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">Akses Cepat Laporan</h6>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-4 mb-3">
                        <div class="list-group">
                            <a href="laporan-transaksi.php" class="list-group-item list-group-item-action">
                                <i class="fas fa-exchange-alt text-primary"></i> Laporan Transaksi
                                <small class="text-muted">Detail semua transaksi koperasi</small>
                            </a>
                            <a href="laporan-simpanan.php" class="list-group-item list-group-item-action">
                                <i class="fas fa-piggy-bank text-success"></i> Laporan Simpanan
                                <small class="text-muted">Rekap data simpanan anggota</small>
                            </a>
                            <a href="laporan-pembiayaan.php" class="list-group-item list-group-item-action">
                                <i class="fas fa-hand-holding-usd text-info"></i> Laporan Pembiayaan
                                <small class="text-muted">Data pembiayaan dan angsuran</small>
                            </a>
                        </div>
                    </div>
                    <div class="col-md-4 mb-3">
                        <div class="list-group">
                            <a href="laporan-anggota.php" class="list-group-item list-group-item-action">
                                <i class="fas fa-users text-warning"></i> Laporan Anggota
                                <small class="text-muted">Data demografi anggota</small>
                            </a>
                            <a href="laporan-jurnal.php" class="list-group-item list-group-item-action">
                                <i class="fas fa-book text-secondary"></i> Laporan Jurnal
                                <small class="text-muted">Buku besar dan jurnal umum</small>
                            </a>
                            <a href="laporan-shu.php" class="list-group-item list-group-item-action">
                                <i class="fas fa-chart-line text-dark"></i> Laporan SHU
                                <small class="text-muted">Sisa hasil usaha koperasi</small>
                            </a>
                        </div>
                    </div>
                    <div class="col-md-4 mb-3">
                        <div class="card bg-light">
                            <div class="card-body">
                                <h6 class="card-title">Filter Cepat</h6>
                                <form method="GET" action="laporan-transaksi.php">
                                    <div class="mb-2">
                                        <label class="form-label small">Hari Ini</label>
                                        <a href="laporan-transaksi.php?tanggal_awal=<?= $tanggal_hari_ini ?>&tanggal_akhir=<?= $tanggal_hari_ini ?>" 
                                           class="btn btn-sm btn-outline-primary w-100">Transaksi Hari Ini</a>
                                    </div>
                                    <div class="mb-2">
                                        <label class="form-label small">Bulan Ini</label>
                                        <a href="laporan-transaksi.php?tanggal_awal=<?= $tanggal_awal_bulan ?>&tanggal_akhir=<?= $tanggal_akhir_bulan ?>" 
                                           class="btn btn-sm btn-outline-success w-100">Transaksi Bulan Ini</a>
                                    </div>
                                    <div class="mb-2">
                                        <label class="form-label small">Anggota Baru</label>
                                        <a href="laporan-anggota.php?tanggal_awal=<?= date('Y-m-01', strtotime('-30 days')) ?>&tanggal_akhir=<?= $tanggal_hari_ini ?>" 
                                           class="btn btn-sm btn-outline-warning w-100">30 Hari Terakhir</a>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Charts and Trends -->
<div class="row mb-4">
    <div class="col-md-8">
        <div class="card shadow">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">Tren Transaksi 6 Bulan Terakhir</h6>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-sm">
                        <thead>
                            <tr>
                                <th>Bulan</th>
                                <th>Jumlah Transaksi</th>
                                <th>Total Nominal</th>
                                <th>Setoran</th>
                                <th>Penarikan</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($tren_transaksi as $tren): ?>
                                <tr>
                                    <td><?= formatDate($tren['bulan'] . '-01', 'F Y') ?></td>
                                    <td><?= number_format($tren['jumlah_transaksi']) ?></td>
                                    <td><?= formatRupiah($tren['total_nominal']) ?></td>
                                    <td><?= number_format($tren['setoran']) ?></td>
                                    <td><?= number_format($tren['penarikan']) ?></td>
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
                <h6 class="m-0 font-weight-bold text-primary">Performa Produk</h6>
            </div>
            <div class="card-body">
                <h6 class="text-success">Simpanan</h6>
                <div class="table-responsive">
                    <table class="table table-sm">
                        <thead>
                            <tr>
                                <th>Produk</th>
                                <th>Rekening</th>
                                <th>Saldo</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($produk_simpanan as $produk): ?>
                                <tr>
                                    <td><?= htmlspecialchars($produk['nama_produk']) ?></td>
                                    <td><?= number_format($produk['jumlah_rekening']) ?></td>
                                    <td><?= formatRupiah($produk['total_saldo']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                
                <h6 class="text-info mt-3">Pembiayaan</h6>
                <div class="table-responsive">
                    <table class="table table-sm">
                        <thead>
                            <tr>
                                <th>Produk</th>
                                <th>Jumlah</th>
                                <th>Nilai</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($produk_pembiayaan as $produk): ?>
                                <tr>
                                    <td><?= htmlspecialchars($produk['nama_produk']) ?></td>
                                    <td><?= number_format($produk['jumlah_pembiayaan']) ?></td>
                                    <td><?= formatRupiah($produk['total_pembiayaan']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Recent Activities -->
<div class="row mb-4">
    <div class="col-12">
        <div class="card shadow">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">Aktivitas Terbaru</h6>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-sm">
                        <thead>
                            <tr>
                                <th>Tanggal</th>
                                <th>Jenis</th>
                                <th>Kode</th>
                                <th>Anggota</th>
                                <th>Keterangan</th>
                                <th>Nilai</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($aktivitas_terbaru as $aktivitas): ?>
                                <tr>
                                    <td><?= formatDate($aktivitas['tanggal']) ?></td>
                                    <td><?= htmlspecialchars($aktivitas['jenis']) ?></td>
                                    <td><?= htmlspecialchars($aktivitas['kode']) ?></td>
                                    <td><?= htmlspecialchars($aktivitas['nama_lengkap']) ?></td>
                                    <td><?= htmlspecialchars($aktivitas['keterangan']) ?></td>
                                    <td><?= formatRupiah($aktivitas['nilai']) ?></td>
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
$(document).ready(function() {
    // Add any dashboard-specific JavaScript here
    console.log('Dashboard loaded successfully');
});
</script>

<?php include __DIR__ . '/../templates/footer.php'; ?>