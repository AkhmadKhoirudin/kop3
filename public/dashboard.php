<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../app/helpers.php';
requireLogin();

// Ambil data dashboard
try {
    $db = getDbConnection();
    
    // Statistik anggota
    $stmt = $db->query("SELECT COUNT(*) as total FROM anggota WHERE status_anggota = 'Aktif'");
    $total_anggota = $stmt->fetch()['total'];
    
    // Statistik rekening simpanan
    $stmt = $db->query("SELECT COUNT(*) as total FROM rekening_simpanan WHERE status_rekening = 'Aktif'");
    $total_rekening = $stmt->fetch()['total'];
    
    // Total saldo simpanan
    $stmt = $db->query("SELECT SUM(saldo) as total FROM rekening_simpanan WHERE status_rekening = 'Aktif'");
    $total_saldo = $stmt->fetch()['total'] ?? 0;
    
    // Statistik pembiayaan
    $stmt = $db->query("SELECT COUNT(*) as total FROM pembiayaan WHERE status_pembiayaan = 'Aktif'");
    $total_pembiayaan = $stmt->fetch()['total'];
    
    // Total pembiayaan aktif
    $stmt = $db->query("SELECT SUM(sisa_pembiayaan) as total FROM pembiayaan WHERE status_pembiayaan = 'Aktif'");
    $total_sisa_pembiayaan = $stmt->fetch()['total'] ?? 0;
    
    // Transaksi hari ini
    $stmt = $db->query("SELECT COUNT(*) as total FROM transaksi WHERE tanggal_transaksi = CURDATE()");
    $transaksi_hari_ini = $stmt->fetch()['total'];
    
    // Transaksi bulan ini
    $stmt = $db->query("SELECT COUNT(*) as total FROM transaksi WHERE MONTH(tanggal_transaksi) = MONTH(CURDATE()) AND YEAR(tanggal_transaksi) = YEAR(CURDATE())");
    $transaksi_bulan_ini = $stmt->fetch()['total'];
    
} catch (PDOException $e) {
    die("Error: " . $e->getMessage());
}

$page_title = 'Dashboard';
include __DIR__ . '/../templates/header.php';
?>

<div class="container-fluid">
    <!-- Page Heading -->
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">Dashboard</h1>
        <div class="btn-group">
            <a href="#" class="d-none d-sm-inline-block btn btn-sm btn-primary shadow-sm">
                <i class="fas fa-download fa-sm text-white-50"></i> Generate Report
            </a>
        </div>
    </div>

    <!-- Content Row -->
    <div class="row">
        <!-- Total Anggota Card -->
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-primary shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                Total Anggota Aktif
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?= number_format($total_anggota) ?></div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-users fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Total Rekening Card -->
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-success shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                                Total Rekening Simpanan
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?= number_format($total_rekening) ?></div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-wallet fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Total Saldo Card -->
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-info shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-info text-uppercase mb-1">
                                Total Saldo Simpanan
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?= formatRupiah($total_saldo) ?></div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-money-bill-wave fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Total Pembiayaan Card -->
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-warning shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">
                                Total Pembiayaan Aktif
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?= number_format($total_pembiayaan) ?></div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-hand-holding-usd fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Content Row -->
    <div class="row">
        <!-- Transaksi Statistics -->
        <div class="col-lg-6">
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Statistik Transaksi</h6>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-sm-6">
                            <div class="text-center">
                                <h4 class="font-weight-bold text-primary"><?= number_format($transaksi_hari_ini) ?></h4>
                                <p class="text-muted">Transaksi Hari Ini</p>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="text-center">
                                <h4 class="font-weight-bold text-success"><?= number_format($transaksi_bulan_ini) ?></h4>
                                <p class="text-muted">Transaksi Bulan Ini</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="col-lg-6">
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Aksi Cepat</h6>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-sm-6 mb-2">
                            <a href="transaksi-setor.php" class="btn btn-success btn-block">
                                <i class="fas fa-plus-circle"></i> Setor Tunai
                            </a>
                        </div>
                        <div class="col-sm-6 mb-2">
                            <a href="transaksi-tarik.php" class="btn btn-warning btn-block">
                                <i class="fas fa-minus-circle"></i> Tarik Tunai
                            </a>
                        </div>
                        <div class="col-sm-6 mb-2">
                            <a href="pembiayaan-tambah.php" class="btn btn-info btn-block">
                                <i class="fas fa-hand-holding-usd"></i> Pembiayaan Baru
                            </a>
                        </div>
                        <div class="col-sm-6 mb-2">
                            <a href="angsuran-bayar.php" class="btn btn-primary btn-block">
                                <i class="fas fa-money-check-alt"></i> Bayar Angsuran
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Transactions -->
    <div class="row">
        <div class="col-12">
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Transaksi Terakhir</h6>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-bordered" id="dashboardTable" width="100%" cellspacing="0">
                            <thead>
                                <tr>
                                    <th>Tanggal</th>
                                    <th>Kode Transaksi</th>
                                    <th>Jenis Transaksi</th>
                                    <th>Anggota</th>
                                    <th>Jumlah</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                try {
                                    $stmt = $db->prepare("
                                        SELECT t.*, a.nama_lengkap, a.nomor_anggota 
                                        FROM transaksi t 
                                        JOIN anggota a ON t.anggota_id = a.id 
                                        ORDER BY t.created_at DESC 
                                        LIMIT 10
                                    ");
                                    $stmt->execute();
                                    $transaksi = $stmt->fetchAll();
                                    
                                    foreach ($transaksi as $row):
                                ?>
                                <tr>
                                    <td><?= formatDate($row['tanggal_transaksi']) ?></td>
                                    <td><?= $row['kode_transaksi'] ?></td>
                                    <td><?= $row['jenis_transaksi'] ?></td>
                                    <td><?= $row['nomor_anggota'] . ' - ' . $row['nama_lengkap'] ?></td>
                                    <td><?= formatRupiah($row['jumlah']) ?></td>
                                    <td>
                                        <span class="badge bg-<?= $row['status'] === 'Sukses' ? 'success' : ($row['status'] === 'Pending' ? 'warning' : 'danger') ?>">
                                            <?= $row['status'] ?>
                                        </span>
                                    </td>
                                </tr>
                                <?php
                                    endforeach;
                                } catch (PDOException $e) {
                                    echo '<tr><td colspan="6" class="text-center text-danger">Error loading data</td></tr>';
                                }
                                ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../templates/footer.php'; ?>