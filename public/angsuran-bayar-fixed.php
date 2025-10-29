<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../app/helpers.php';

// session_start();
requireLogin();

$title = 'Bayar Angsuran (Fixed)';
require_once __DIR__ . '/../templates/header.php';

// Ambil data pembiayaan yang aktif untuk dropdown
try {
    $db = getDbConnection();
    
    // Ambil data pembiayaan aktif dengan sisa pokok > 0
    $query = "SELECT 
                p.id,
                p.nomor_pembiayaan,
                p.jumlah_pembiayaan,
                p.jangka_waktu,
                p.margin,
                p.angsuran_pokok,
                p.angsuran_margin as angsuran_bunga,
                p.total_angsuran,
                p.sisa_pokok,
                p.angsuran_ke,
                a.nomor_anggota,
                a.nama_lengkap,
                pp.kode_produk,
                pp.nama_produk
              FROM pembiayaan p
              JOIN anggota a ON p.anggota_id = a.id
              JOIN produk_pembiayaan pp ON p.produk_pembiayaan_id = pp.id
              WHERE p.status_pembiayaan = 'Aktif' AND p.sisa_pokok > 0
              ORDER BY a.nama_lengkap";
    
    $stmt = $db->prepare($query);
    $stmt->execute();
    $pembiayaan = $stmt->fetchAll();
    
} catch (PDOException $e) {
    $error = "Gagal mengambil data: " . $e->getMessage();
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validasi CSRF token
    if (!validateCsrfToken($_POST['csrf_token'])) {
        $error = 'Token keamanan tidak valid';
    } else {
        // Ambil data dari form
        $pembiayaan_id = intval($_POST['pembiayaan_id']);
        $tanggal_bayar = $_POST['tanggal_bayar'];
        $keterangan = sanitize($_POST['keterangan']);
        
        // Validasi data
        if (empty($pembiayaan_id) || empty($tanggal_bayar)) {
            $error = 'Pembiayaan dan tanggal bayar wajib diisi';
        } else {
            try {
                // Mulai transaksi database
                $db->beginTransaction();
                
                // Ambil data pembiayaan untuk validasi
                $pembiayaan_query = "SELECT p.*, a.nama_lengkap, a.nomor_anggota
                                    FROM pembiayaan p
                                    JOIN anggota a ON p.anggota_id = a.id
                                    WHERE p.id = :pembiayaan_id AND p.status_pembiayaan = 'Aktif'";
                
                $pembiayaan_stmt = $db->prepare($pembiayaan_query);
                $pembiayaan_stmt->execute(['pembiayaan_id' => $pembiayaan_id]);
                $pembiayaan_data = $pembiayaan_stmt->fetch();
                
                if (!$pembiayaan_data) {
                    throw new Exception('Pembiayaan tidak ditemukan atau tidak aktif');
                }
                
                // Ambil angsuran ke yang harus dibayar
                $angsuran_ke = $pembiayaan_data['angsuran_ke'] + 1;
                
                // Ambil nilai angsuran yang sudah ditentukan
                $jumlah_pokok = $pembiayaan_data['angsuran_pokok'];
                $jumlah_bunga = $pembiayaan_data['angsuran_bunga'];
                $total_angsuran = $pembiayaan_data['total_angsuran'];
                
                // Cek sisa pokok
                if ($pembiayaan_data['sisa_pokok'] < $jumlah_pokok) {
                    throw new Exception('Sisa pokok tidak mencukupi. Sisa: Rp ' . number_format($pembiayaan_data['sisa_pokok'], 0, ',', '.'));
                }
                
                // Generate kode transaksi
                $kode_transaksi = 'ANG-' . date('Ymd') . '-' . str_pad(mt_rand(1, 9999), 4, '0', STR_PAD_LEFT);
                
                // Insert angsuran
                $angsuran_query = "INSERT INTO angsuran (
                                    kode_transaksi, pembiayaan_id, angsuran_ke,
                                    jumlah_pokok, jumlah_bunga, total_angsuran,
                                    tanggal_bayar, keterangan, status, user_id, created_at
                                ) VALUES (
                                    :kode_transaksi, :pembiayaan_id, :angsuran_ke,
                                    :jumlah_pokok, :jumlah_bunga, :total_angsuran,
                                    :tanggal_bayar, :keterangan, :status, :user_id, NOW()
                                )";
                
                $angsuran_stmt = $db->prepare($angsuran_query);
                $angsuran_stmt->execute([
                    'kode_transaksi' => $kode_transaksi,
                    'pembiayaan_id' => $pembiayaan_id,
                    'angsuran_ke' => $angsuran_ke,
                    'jumlah_pokok' => $jumlah_pokok,
                    'jumlah_bunga' => $jumlah_bunga,
                    'total_angsuran' => $total_angsuran,
                    'tanggal_bayar' => $tanggal_bayar,
                    'keterangan' => $keterangan,
                    'status' => 'Lunas',
                    'user_id' => $_SESSION['user_id']
                ]);
                
                // Update data pembiayaan
                $sisa_pokok_baru = $pembiayaan_data['sisa_pokok'] - $jumlah_pokok;
                $status_pembiayaan = ($sisa_pokok_baru <= 0) ? 'Lunas' : 'Aktif';
                
                $update_query = "UPDATE pembiayaan
                                SET angsuran_ke = angsuran_ke + 1,
                                    sisa_pokok = :sisa_pokok,
                                    status_pembiayaan = :status_pembiayaan,
                                    updated_at = NOW()
                                WHERE id = :pembiayaan_id";
                
                $update_stmt = $db->prepare($update_query);
                $update_stmt->execute([
                    'sisa_pokok' => $sisa_pokok_baru,
                    'status_pembiayaan' => $status_pembiayaan,
                    'pembiayaan_id' => $pembiayaan_id
                ]);
                
                // Commit transaksi
                $db->commit();
                
                // Set alert sukses
                $message = "Angsuran berhasil dibayar! Kode transaksi: $kode_transaksi";
                if ($status_pembiayaan == 'Lunas') {
                    $message .= " Pembiayaan telah lunas!";
                }
                setAlert('success', $message);
                
                // Redirect ke halaman detail
                header('Location: angsuran-detail.php?id=' . $db->lastInsertId());
                exit;
                
            } catch (Exception $e) {
                // Rollback jika ada error
                $db->rollBack();
                $error = $e->getMessage();
            }
        }
    }
}
?>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card shadow-sm">
                <div class="card-header bg-success text-white">
                    <h5 class="mb-0">
                        <i class="fas fa-money-bill-wave me-2"></i>Bayar Angsuran (Fixed)
                    </h5>
                </div>
                <div class="card-body">
                    <?php showAlert(); ?>
                    <?php if (isset($error)): ?>
                        <div class="alert alert-danger"><?= $error ?></div>
                    <?php endif; ?>
                    
                    <form method="POST" id="formBayarAngsuranFixed">
                        <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="pembiayaan_id" class="form-label">Pembiayaan</label>
                                    <select class="form-control" id="pembiayaan_id" name="pembiayaan_id" required>
                                        <option value="">Pilih Pembiayaan</option>
                                        <?php foreach ($pembiayaan as $p): ?>
                                            <option value="<?= $p['id'] ?>" 
                                                    data-pokok="<?= $p['angsuran_pokok'] ?>"
                                                    data-bunga="<?= $p['angsuran_bunga'] ?>"
                                                    data-total="<?= $p['total_angsuran'] ?>"
                                                    data-angsuran-ke="<?= $p['angsuran_ke'] + 1 ?>"
                                                    data-sisa-pokok="<?= $p['sisa_pokok'] ?>">
                                                <?= $p['nomor_pembiayaan'] ?> - <?= $p['nama_lengkap'] ?>
                                                (Angsuran ke: <?= $p['angsuran_ke'] + 1 ?>, Sisa: Rp <?= number_format($p['sisa_pokok'], 0, ',', '.') ?>)
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="angsuran_ke" class="form-label">Angsuran Ke</label>
                                    <input type="number" class="form-control" id="angsuran_ke" name="angsuran_ke" 
                                           readonly required>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="jumlah_pokok" class="form-label">Angsuran Pokok</label>
                                    <div class="input-group">
                                        <span class="input-group-text">Rp</span>
                                        <input type="number" class="form-control" id="jumlah_pokok" name="jumlah_pokok" 
                                               readonly required>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="jumlah_bunga" class="form-label">Angsuran Bunga</label>
                                    <div class="input-group">
                                        <span class="input-group-text">Rp</span>
                                        <input type="number" class="form-control" id="jumlah_bunga" name="jumlah_bunga" 
                                               readonly required>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="total_angsuran" class="form-label">Total Angsuran</label>
                                    <div class="input-group">
                                        <span class="input-group-text">Rp</span>
                                        <input type="number" class="form-control" id="total_angsuran" name="total_angsuran" 
                                               readonly required>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="tanggal_bayar" class="form-label">Tanggal Bayar</label>
                                    <input type="date" class="form-control" id="tanggal_bayar" name="tanggal_bayar" 
                                           value="<?= date('Y-m-d') ?>" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="keterangan" class="form-label">Keterangan</label>
                                    <textarea class="form-control" id="keterangan" name="keterangan" rows="2" 
                                              placeholder="Masukkan keterangan (opsional)"></textarea>
                                </div>
                            </div>
                        </div>
                        
                        <div class="alert alert-info">
                            <h6 class="alert-heading">
                                <i class="fas fa-info-circle"></i> Informasi Angsuran
                            </h6>
                            <p>Angsuran akan otomatis menggunakan nilai yang sudah ditentukan dari pembiayaan.</p>
                            <p>Pastikan pembiayaan yang dipilih sudah benar.</p>
                        </div>
                        
                        <div class="d-flex justify-content-end">
                            <a href="angsuran-list.php" class="btn btn-secondary me-2">
                                <i class="fas fa-arrow-left"></i> Batal
                            </a>
                            <button type="submit" class="btn btn-success">
                                <i class="fas fa-save"></i> Bayar Angsuran
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.getElementById('pembiayaan_id').addEventListener('change', function() {
    const selectedOption = this.options[this.selectedIndex];
    const pokok = parseFloat(selectedOption.getAttribute('data-pokok')) || 0;
    const bunga = parseFloat(selectedOption.getAttribute('data-bunga')) || 0;
    const total = parseFloat(selectedOption.getAttribute('data-total')) || 0;
    const angsuranKe = parseInt(selectedOption.getAttribute('data-angsuran-ke')) || 0;
    
    // Update form fields
    document.getElementById('angsuran_ke').value = angsuranKe;
    document.getElementById('jumlah_pokok').value = pokok;
    document.getElementById('jumlah_bunga').value = bunga;
    document.getElementById('total_angsuran').value = total;
});
</script>

<?php require_once __DIR__ . '/../templates/footer.php'; ?>