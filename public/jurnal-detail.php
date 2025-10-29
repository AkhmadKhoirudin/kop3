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

// Get ID from URL
$id = isset($_GET['id']) ? $_GET['id'] : 0;

// Get jurnal data
$jurnal = fetchSingle("
    SELECT 
        j.*,
        u.username,
        u.nama_lengkap
    FROM jurnal j
    LEFT JOIN users u ON j.user_id = u.id
    WHERE j.id = ?
", [$id]);

if (!$jurnal) {
    $_SESSION['error'] = "Jurnal tidak ditemukan!";
    header('Location: jurnal-list.php');
    exit;
}

// Get jurnal detail
$details = fetchAll("
    SELECT 
        jd.*,
        ka.kode_akun,
        ka.nama_akun,
        ka.tipe_akun
    FROM jurnal_detail jd
    LEFT JOIN kode_akun ka ON jd.kode_akun_id = ka.id
    WHERE jd.jurnal_id = ?
    ORDER BY jd.id ASC
", [$id]);

$page_title = "Detail Jurnal: " . $jurnal['kode_jurnal'];
include '../templates/header.php';
?>

<div class="row mb-4">
    <div class="col-md-8">
        <div class="card shadow">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">Detail Jurnal: <?= htmlspecialchars($jurnal['kode_jurnal']) ?></h6>
            </div>
            <div class="card-body">
                <div class="row mb-3">
                    <div class="col-md-6">
                        <p><strong>Tanggal Jurnal:</strong> <?= formatDate($jurnal['tanggal_jurnal']) ?></p>
                        <p><strong>Keterangan:</strong> <?= htmlspecialchars($jurnal['keterangan']) ?></p>
                        <p><strong>Referensi:</strong> <?= htmlspecialchars($jurnal['referensi'] ?? '-') ?></p>
                    </div>
                    <div class="col-md-6">
                        <p><strong>Status:</strong> 
                            <span class="badge bg-<?= $jurnal['status'] == 'Posting' ? 'success' : ($jurnal['status'] == 'Draft' ? 'secondary' : 'danger') ?>">
                                <?= htmlspecialchars($jurnal['status']) ?>
                            </span>
                        </p>
                        <p><strong>User:</strong> <?= htmlspecialchars($jurnal['nama_lengkap'] ?? $jurnal['username']) ?></p>
                        <p><strong>Dibuat:</strong> <?= formatDateTime($jurnal['created_at']) ?></p>
                    </div>
                </div>
                
                <h6 class="mt-4 mb-3">Detail Transaksi</h6>
                
                <div class="table-responsive">
                    <table class="table table-bordered">
                        <thead class="table-light">
                            <tr>
                                <th>No</th>
                                <th>Kode Akun</th>
                                <th>Nama Akun</th>
                                <th>Tipe Akun</th>
                                <th>Keterangan</th>
                                <th>Debit (Rp)</th>
                                <th>Kredit (Rp)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $no = 1;
                            $total_debit = 0;
                            $total_kredit = 0;
                            foreach ($details as $detail): 
                                $total_debit += $detail['debit'];
                                $total_kredit += $detail['kredit'];
                                
                                $badge_class = '';
                                switch ($detail['tipe_akun']) {
                                    case 'Asset': $badge_class = 'primary'; break;
                                    case 'Liabilitas': $badge_class = 'warning'; break;
                                    case 'Ekuitas': $badge_class = 'info'; break;
                                    case 'Pendapatan': $badge_class = 'success'; break;
                                    case 'Beban': $badge_class = 'danger'; break;
                                }
                            ?>
                                <tr>
                                    <td><?= $no++ ?></td>
                                    <td><strong><?= htmlspecialchars($detail['kode_akun']) ?></strong></td>
                                    <td><?= htmlspecialchars($detail['nama_akun']) ?></td>
                                    <td>
                                        <span class="badge bg-<?= $badge_class ?>">
                                            <?= htmlspecialchars($detail['tipe_akun']) ?>
                                        </span>
                                    </td>
                                    <td><?= htmlspecialchars($detail['keterangan'] ?? '-') ?></td>
                                    <td class="text-end"><?= formatRupiah($detail['debit']) ?></td>
                                    <td class="text-end"><?= formatRupiah($detail['kredit']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot class="table-active">
                            <tr>
                                <th colspan="5" class="text-end">Total:</th>
                                <th class="text-end"><?= formatRupiah($total_debit) ?></th>
                                <th class="text-end"><?= formatRupiah($total_kredit) ?></th>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-4">
        <div class="card shadow">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">Ringkasan Jurnal</h6>
            </div>
            <div class="card-body">
                <p><strong>Total Debit:</strong> <?= formatRupiah($jurnal['total_debit']) ?></p>
                <p><strong>Total Kredit:</strong> <?= formatRupiah($jurnal['total_kredit']) ?></p>
                <p><strong>Balance:</strong> <?= formatRupiah($jurnal['total_debit'] - $jurnal['total_kredit']) ?></p>
                <hr>
                <p><strong>Jumlah Detail:</strong> <?= number_format(count($details)) ?> transaksi</p>
                <p><strong>Diupdate:</strong> <?= formatDateTime($jurnal['updated_at']) ?></p>
            </div>
        </div>
        
        <div class="card shadow mt-4">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">Aksi</h6>
            </div>
            <div class="card-body">
                <div class="d-grid gap-2">
                    <a href="jurnal-list.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Kembali ke Daftar
                    </a>
                    <?php if ($jurnal['status'] == 'Draft'): ?>
                        <a href="jurnal-edit.php?id=<?= $jurnal['id'] ?>" class="btn btn-warning">
                            <i class="fas fa-edit"></i> Edit Jurnal
                        </a>
                        <a href="jurnal-posting.php?id=<?= $jurnal['id'] ?>" class="btn btn-success" 
                           onclick="return confirm('Posting jurnal ini?')">
                            <i class="fas fa-check"></i> Posting Jurnal
                        </a>
                        <a href="jurnal-hapus.php?id=<?= $jurnal['id'] ?>" class="btn btn-danger" 
                           onclick="return confirm('Hapus jurnal ini?')">
                            <i class="fas fa-trash"></i> Hapus Jurnal
                        </a>
                    <?php endif; ?>
                    <button type="button" class="btn btn-info" onclick="window.print()">
                        <i class="fas fa-print"></i> Cetak
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../templates/footer.php'; ?>