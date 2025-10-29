<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../app/helpers.php';

requireLogin();

$title = 'Rekening Simpanan Baru';
require_once __DIR__ . '/../templates/header.php';

// Ambil data anggota dan produk simpanan untuk dropdown
try {
    $db = getDbConnection();
    
    // Ambil data anggota yang belum memiliki rekening atau masih aktif
    $stmt = $db->query("SELECT id, nomor_anggota, nama_lengkap FROM anggota WHERE status_anggota = 'Aktif' ORDER BY nama_lengkap");
    $anggota = $stmt->fetchAll();
    
    // Ambil data produk simpanan yang aktif
    $stmt = $db->query("SELECT id, kode_produk, nama_produk, bunga_pertahun, minimal_setoran FROM produk_simpanan WHERE is_active = 1 ORDER BY nama_produk");
    $produk = $stmt->fetchAll();
    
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
        $anggota_id = intval($_POST['anggota_id']);
        $produk_simpanan_id = intval($_POST['produk_simpanan_id']);
        $setoran_awal = floatval($_POST['setoran_awal']);
        $tanggal_buka = $_POST['tanggal_buka'];
        $keterangan = sanitize($_POST['keterangan']);
        
        // Validasi data
        if (empty($anggota_id) || empty($produk_simpanan_id) || empty($tanggal_buka)) {
            $error = 'Semua field wajib diisi';
        } elseif ($setoran_awal < 0) {
            $error = 'Setoran awal tidak boleh negatif';
        } else {
            try {
                // Mulai transaksi database
                $db->beginTransaction();
                
                // Cek apakah anggota sudah memiliki rekening dengan produk yang sama yang masih aktif
                $cek_query = "SELECT COUNT(*) as jumlah 
                             FROM rekening_simpanan 
                             WHERE anggota_id = :anggota_id 
                             AND produk_simpanan_id = :produk_id 
                             AND status_rekening = 'Aktif'";
                
                $cek_stmt = $db->prepare($cek_query);
                $cek_stmt->execute([
                    'anggota_id' => $anggota_id,
                    'produk_id' => $produk_simpanan_id
                ]);
                $cek = $cek_stmt->fetch();
                
                if ($cek['jumlah'] > 0) {
                    throw new Exception('Anggota sudah memiliki rekening dengan produk ini yang masih aktif');
                }
                
                // Ambil data produk untuk validasi minimal setoran
                $produk_query = "SELECT * FROM produk_simpanan WHERE id = :produk_id";
                $produk_stmt = $db->prepare($produk_query);
                $produk_stmt->execute(['produk_id' => $produk_simpanan_id]);
                $produk_data = $produk_stmt->fetch();
                
                if (!$produk_data) {
                    throw new Exception('Produk simpanan tidak ditemukan');
                }
                
                // Validasi minimal setoran
                if ($setoran_awal < $produk_data['minimal_setoran']) {
                    throw new Exception('Setoran awal minimal Rp ' . number_format($produk_data['minimal_setoran'], 0, ',', '.'));
                }
                
                // Generate nomor rekening
                $kode_produk = $produk_data['kode_produk'];
                $tahun = date('Y');
                $bulan = date('m');
                
                // Cek nomor urut terakhir untuk produk ini
                $last_query = "SELECT MAX(CAST(SUBSTRING(nomor_rekening, -4) AS UNSIGNED)) as last_number 
                              FROM rekening_simpanan 
                              WHERE nomor_rekening LIKE :pattern";
                
                $last_stmt = $db->prepare($last_query);
                $last_stmt->execute(['pattern' => $kode_produk . $tahun . $bulan . '%']);
                $last_data = $last_stmt->fetch();
                $last_number = $last_data['last_number'] ? $last_data['last_number'] : 0;
                $new_number = $last_number + 1;
                
                $nomor_rekening = $kode_produk . $tahun . $bulan . str_pad($new_number, 4, '0', STR_PAD_LEFT);
                
                // Insert rekening simpanan
                $rekening_query = "INSERT INTO rekening_simpanan (
                                    nomor_rekening, anggota_id, produk_simpanan_id,
                                    saldo, tanggal_buka, status_rekening, keterangan, user_id, created_at
                                ) VALUES (
                                    :nomor_rekening, :anggota_id, :produk_simpanan_id,
                                    :saldo, :tanggal_buka, :status_rekening, :keterangan, :user_id, NOW()
                                )";
                
                $rekening_stmt = $db->prepare($rekening_query);
                $rekening_stmt->execute([
                    'nomor_rekening' => $nomor_rekening,
                    'anggota_id' => $anggota_id,
                    'produk_simpanan_id' => $produk_simpanan_id,
                    'saldo' => $setoran_awal,
                    'tanggal_buka' => $tanggal_buka,
                    'status_rekening' => 'Aktif',
                    'keterangan' => $keterangan,
                    'user_id' => $_SESSION['user_id']
                ]);
                
                $rekening_id = $db->lastInsertId();
                
                // Jika ada setoran awal, buat transaksi setoran
                if ($setoran_awal > 0) {
                    // Generate kode transaksi
                    $kode_transaksi = 'STR-' . date('Ymd') . '-' . str_pad(mt_rand(1, 9999), 4, '0', STR_PAD_LEFT);
                    
                    // Insert transaksi setoran awal
                    $transaksi_query = "INSERT INTO transaksi (
                                        kode_transaksi, anggota_id, rekening_simpanan_id,
                                        jenis_transaksi, jumlah, saldo_sebelum, saldo_sesudah,
                                        tanggal_transaksi, keterangan, status, user_id, created_at
                                    ) VALUES (
                                        :kode_transaksi, :anggota_id, :rekening_simpanan_id,
                                        :jenis_transaksi, :jumlah, :saldo_sebelum, :saldo_sesudah,
                                        :tanggal_transaksi, :keterangan, :status, :user_id, NOW()
                                    )";
                    
                    $transaksi_stmt = $db->prepare($transaksi_query);
                    $transaksi_stmt->execute([
                        'kode_transaksi' => $kode_transaksi,
                        'anggota_id' => $anggota_id,
                        'rekening_simpanan_id' => $rekening_id,
                        'jenis_transaksi' => 'Setor Awal',
                        'jumlah' => $setoran_awal,
                        'saldo_sebelum' => 0,
                        'saldo_sesudah' => $setoran_awal,
                        'tanggal_transaksi' => $tanggal_buka,
                        'keterangan' => 'Setoran awal pembukaan rekening',
                        'status' => 'Sukses',
                        'user_id' => $_SESSION['user_id']
                    ]);
                }
                
                // Commit transaksi
                $db->commit();
                
                // Set alert sukses
                $message = "Rekening simpanan berhasil dibuka! Nomor rekening: $nomor_rekening";
                if ($setoran_awal > 0) {
                    $message .= " dengan setoran awal Rp " . number_format($setoran_awal, 0, ',', '.');
                }
                setAlert('success', $message);
                
                // Redirect ke halaman detail rekening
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
?>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card shadow-sm">
                <div class="card-header bg-success text-white">
                    <h5 class="mb-0">
                        <i class="fas fa-plus-circle me-2"></i>Rekening Simpanan Baru
                    </h5>
                </div>
                <div class="card-body">
                    <?php showAlert(); ?>
                    <?php if (isset($error)): ?>
                        <div class="alert alert-danger"><?= $error ?></div>
                    <?php endif; ?>
                    
                    <form method="POST" id="formSimpananBaru">
                        <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="anggota_id" class="form-label">Anggota</label>
                                    <select class="form-control" id="anggota_id" name="anggota_id" required>
                                        <option value="">Pilih Anggota</option>
                                        <?php foreach ($anggota as $a): ?>
                                            <option value="<?= $a['id'] ?>"><?= $a['nomor_anggota'] ?> - <?= $a['nama_lengkap'] ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="produk_simpanan_id" class="form-label">Produk Simpanan</label>
                                    <select class="form-control" id="produk_simpanan_id" name="produk_simpanan_id" required>
                                        <option value="">Pilih Produk</option>
                                        <?php foreach ($produk as $p): ?>
                                            <option value="<?= $p['id'] ?>" 
                                                    data-minimal="<?= $p['minimal_setoran'] ?>"
                                                    data-bunga="<?= $p['bunga_pertahun'] ?>">
                                                <?= $p['kode_produk'] ?> - <?= $p['nama_produk'] ?> 
                                                (Bunga: <?= $p['bunga_pertahun'] ?>%)
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="setoran_awal" class="form-label">Setoran Awal</label>
                                    <div class="input-group">
                                        <span class="input-group-text">Rp</span>
                                        <input type="number" class="form-control" id="setoran_awal" name="setoran_awal"
                                               min="0" step="1000" value="0" required>
                                    </div>
                                    <small class="text-muted" id="minimal-setoran-info">Minimal: Rp 0</small>
                                    <small class="text-muted" id="setoran-awal-display">Setoran: Rp 0</small>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="tanggal_buka" class="form-label">Tanggal Buka</label>
                                    <input type="date" class="form-control" id="tanggal_buka" name="tanggal_buka" 
                                           value="<?= date('Y-m-d') ?>" required>
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="keterangan" class="form-label">Keterangan</label>
                            <textarea class="form-control" id="keterangan" name="keterangan" rows="2" 
                                      placeholder="Masukkan keterangan tambahan (opsional)"></textarea>
                        </div>
                        
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle"></i> 
                            <strong>Perhatian:</strong> Pastikan anggota belum memiliki rekening dengan produk yang sama yang masih aktif.
                        </div>
                        
                        <div class="d-flex justify-content-end">
                            <button type="reset" class="btn btn-secondary me-2">
                                <i class="fas fa-undo"></i> Reset
                            </button>
                            <button type="submit" class="btn btn-success">
                                <i class="fas fa-save"></i> Buka Rekening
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
// Fungsi untuk format Rupiah
function formatRupiah(angka) {
    if (angka === null || angka === undefined || angka === '') return 'Rp 0';
    return 'Rp ' + parseInt(angka).toLocaleString('id-ID');
}

// Fungsi untuk update tampilan minimal setoran dan setoran awal
function updateMinimalSetoranDisplay() {
    const selectedOption = document.getElementById('produk_simpanan_id').options[document.getElementById('produk_simpanan_id').selectedIndex];
    const minimalSetoran = selectedOption.getAttribute('data-minimal') || 0;
    const bunga = selectedOption.getAttribute('data-bunga') || 0;
    
    // Update tampilan dengan format Rupiah
    document.getElementById('minimal-setoran-info').textContent = 'Minimal: ' + formatRupiah(minimalSetoran);
    
    // Update minimal value untuk setoran awal
    const setoranAwalInput = document.getElementById('setoran_awal');
    setoranAwalInput.setAttribute('min', minimalSetoran);
    
    if (parseInt(setoranAwalInput.value) < parseInt(minimalSetoran)) {
        setoranAwalInput.value = minimalSetoran;
    }
    
    // Update tampilan setoran awal
    updateSetoranAwalDisplay();
}

// Fungsi untuk update tampilan setoran awal
function updateSetoranAwalDisplay() {
    const setoranAwalInput = document.getElementById('setoran_awal');
    const nilai = setoranAwalInput.value || 0;
    document.getElementById('setoran-awal-display').textContent = 'Setoran: ' + formatRupiah(nilai);
}

document.getElementById('produk_simpanan_id').addEventListener('change', updateMinimalSetoranDisplay);
document.getElementById('setoran_awal').addEventListener('input', updateSetoranAwalDisplay);

// Inisialisasi saat halaman load
document.addEventListener('DOMContentLoaded', function() {
    updateMinimalSetoranDisplay();
    updateSetoranAwalDisplay();
});
</script>

<?php require_once __DIR__ . '/../templates/footer.php'; ?>