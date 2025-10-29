<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../app/helpers.php';

// session_start();
requireLogin();

// Ambil ID rekening dari parameter
$rekening_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($rekening_id <= 0) {
    setAlert('danger', 'ID rekening tidak valid');
    header('Location: simpanan-list.php');
    exit;
}

try {
    $db = getDbConnection();
    
    // Query untuk mengambil detail rekening
    $query = "SELECT 
                rs.*,
                a.nomor_anggota,
                a.nama_lengkap,
                ps.kode_produk,
                ps.nama_produk
              FROM rekening_simpanan rs
              JOIN anggota a ON rs.anggota_id = a.id
              JOIN produk_simpanan ps ON rs.produk_simpanan_id = ps.id
              WHERE rs.id = :rekening_id";
    
    $stmt = $db->prepare($query);
    $stmt->execute(['rekening_id' => $rekening_id]);
    $rekening = $stmt->fetch();
    
    if (!$rekening) {
        setAlert('danger', 'Rekening tidak ditemukan');
        header('Location: simpanan-list.php');
        exit;
    }
    
    if ($rekening['status_rekening'] != 'Aktif') {
        setAlert('danger', 'Rekening sudah tidak aktif');
        header('Location: simpanan-detail.php?id=' . $rekening_id);
        exit;
    }
    
} catch (PDOException $e) {
    setAlert('danger', 'Gagal mengambil data rekening: ' . $e->getMessage());
    header('Location: simpanan-list.php');
    exit;
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validasi CSRF token
    if (!validateCsrfToken($_POST['csrf_token'])) {
        $error = 'Token keamanan tidak valid';
    } else {
        // Ambil data dari form
        $tanggal_tutup = $_POST['tanggal_tutup'];
        $alasan = sanitize($_POST['alasan']);
        
        // Validasi data
        if (empty($tanggal_tutup)) {
            $error = 'Tanggal penutupan wajib diisi';
        } else {
            try {
                // Mulai transaksi database
                $db->beginTransaction();
                
                // Cek saldo rekening
                if ($rekening['saldo'] > 0) {
                    throw new Exception('Rekening masih memiliki saldo. Lakukan penarikan terlebih dahulu.');
                }
                
                // Update status rekening menjadi tutup
                $update_query = "UPDATE rekening_simpanan
                                SET status_rekening = 'Tutup',
                                    tanggal_tutup = :tanggal_tutup,
                                    keterangan = CONCAT(keterangan, '\n[Penutupan] ', :alasan),
                                    updated_at = NOW()
                                WHERE id = :rekening_id";
                
                $update_stmt = $db->prepare($update_query);
                $update_stmt->execute([
                    'tanggal_tutup' => $tanggal_tutup,
                    'alasan' => $alasan,
                    'rekening_id' => $rekening_id
                ]);
                
                // Commit transaksi
                $db->commit();
                
                // Set alert sukses
                setAlert('success', 'Rekening berhasil ditutup');
                
                // Redirect ke halaman detail
                header('Location: simpanan-detail.php?id=' . $rekening_id);
                exit;
                
            } catch (Exception $e) {
                // Rollback jika ada error
                $db->rollBack();
                $error = $e->getMessage();
            }
        }
    }
}

$title = 'Tutup Rekening Simpanan';
require_once __DIR__ . '/../templates/header.php';
?>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card shadow-sm">
                <div class="card-header bg-danger text-white">
                    <h5 class="mb-0">
                        <i class="fas fa-times-circle me-2"></i>Tutup Rekening Simpanan
                    </h5>
                </div>
                <div class="card-body">
                    <?php showAlert(); ?>
                    <?php if (isset($error)): ?>
                        <div class="alert alert-danger"><?= $error ?></div>
                    <?php endif; ?>
                    
                    <div class="alert alert-warning">
                        <h6 class="alert-heading">
                            <i class="fas fa-exclamation-triangle"></i> Peringatan Penutupan Rekening
                        </h6>
                        <p>Anda akan menutup rekening simpanan berikut:</p>
                    </div>
                    
                    <div class="row mb-4">
                        <div class="col-md-6">
                            <table class="table table-borderless">
                                <tr>
                                    <td width="40%"><strong>Nomor Rekening</strong></td>
                                    <td><?= htmlspecialchars($rekening['nomor_rekening']) ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Anggota</strong></td>
                                    <td><?= htmlspecialchars($rekening['nomor_anggota'] . ' - ' . $rekening['nama_lengkap']) ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Produk</strong></td>
                                    <td><?= htmlspecialchars($rekening['kode_produk'] . ' - ' . $rekening['nama_produk']) ?></td>
                                </tr>
                            </table>
                        </div>
                        <div class="col-md-6">
                            <table class="table table-borderless">
                                <tr>
                                    <td width="40%"><strong>Saldo Saat Ini</strong></td>
                                    <td><strong>Rp <?= number_format($rekening['saldo'], 0, ',', '.') ?></strong></td>
                                </tr>
                                <tr>
                                    <td><strong>Tanggal Buka</strong></td>
                                    <td><?= date('d/m/Y', strtotime($rekening['tanggal_buka'])) ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Status</strong></td>
                                    <td><span class="badge bg-success"><?= $rekening['status_rekening'] ?></span></td>
                                </tr>
                            </table>
                        </div>
                    </div>
                    
                    <?php if ($rekening['saldo'] > 0): ?>
                        <div class="alert alert-danger">
                            <h6 class="alert-heading">
                                <i class="fas fa-times-circle"></i> Tidak Dapat Menutup Rekening
                            </h6>
                            <p>Rekening ini masih memiliki saldo sebesar <strong>Rp <?= number_format($rekening['saldo'], 0, ',', '.') ?></strong>.</p>
                            <p>Silakan lakukan penarikan terlebih dahulu sebelum menutup rekening.</p>
                            <div class="mt-3">
                                <a href="transaksi-tarik.php?rekening_id=<?= $rekening['id'] ?>" class="btn btn-warning">
                                    <i class="fas fa-minus"></i> Tarik Saldo
                                </a>
                            </div>
                        </div>
                    <?php else: ?>
                        <form method="POST">
                            <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="tanggal_tutup" class="form-label">Tanggal Penutupan</label>
                                        <input type="date" class="form-control" id="tanggal_tutup" name="tanggal_tutup" 
                                               value="<?= date('Y-m-d') ?>" required>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="alasan" class="form-label">Alasan Penutupan</label>
                                        <textarea class="form-control" id="alasan" name="alasan" rows="2" 
                                                  placeholder="Masukkan alasan penutupan (opsional)"></textarea>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="alert alert-warning">
                                <h6 class="alert-heading">Konfirmasi Penutupan</h6>
                                <p>Rekening yang sudah ditutup tidak dapat dibuka kembali.</p>
                                <p>Semua data transaksi akan tetap tersimpan sebagai arsip.</p>
                            </div>
                            
                            <div class="d-flex justify-content-between">
                                <a href="simpanan-detail.php?id=<?= $rekening['id'] ?>" class="btn btn-secondary">
                                    <i class="fas fa-arrow-left"></i> Batal
                                </a>
                                <button type="submit" class="btn btn-danger">
                                    <i class="fas fa-times"></i> Ya, Tutup Rekening
                                </button>
                            </div>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../templates/footer.php'; ?>