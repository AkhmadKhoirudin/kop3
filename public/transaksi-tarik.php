<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../app/helpers.php';
require_once __DIR__ . '/../app/akuntansi-functions.php';

// session_start();
requireLogin();

$title = 'Tarik Tunai';
require_once __DIR__ . '/../templates/header.php';

// Ambil data anggota dan rekening untuk dropdown
try {
    $db = getDbConnection();
    
    // Ambil data anggota
    $stmt = $db->query("SELECT id, nomor_anggota, nama_lengkap FROM anggota WHERE status_anggota = 'Aktif' ORDER BY nama_lengkap");
    $anggota = $stmt->fetchAll();
    
    // Ambil data produk simpanan
    $stmt = $db->query("SELECT id, kode_produk, nama_produk FROM produk_simpanan WHERE is_active = 1 ORDER BY nama_produk");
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
        $rekening_simpanan_id = intval($_POST['rekening_simpanan_id']);
        $jumlah = floatval($_POST['jumlah']);
        $tanggal_transaksi = $_POST['tanggal_transaksi'];
        $keterangan = sanitize($_POST['keterangan']);
        
        // Validasi data
        if (empty($anggota_id) || empty($rekening_simpanan_id) || empty($jumlah) || empty($tanggal_transaksi)) {
            $error = 'Semua field wajib diisi';
        } elseif ($jumlah <= 0) {
            $error = 'Jumlah harus lebih dari 0';
        } elseif ($jumlah < 10000) {
            $error = 'Jumlah minimal tarik adalah Rp 10.000';
        } else {
            try {
                // Mulai transaksi database
                $db->beginTransaction();
                
                // Ambil data rekening untuk validasi
                $rekening_query = "SELECT rs.*, ps.nama_produk
                                  FROM rekening_simpanan rs
                                  JOIN produk_simpanan ps ON rs.produk_simpanan_id = ps.id
                                  WHERE rs.id = :rekening_id AND rs.anggota_id = :anggota_id";
                
                $rekening_stmt = $db->prepare($rekening_query);
                $rekening_stmt->execute([
                    'rekening_id' => $rekening_simpanan_id,
                    'anggota_id' => $anggota_id
                ]);
                $rekening = $rekening_stmt->fetch();
                
                if (!$rekening) {
                    throw new Exception('Rekening tidak ditemukan atau tidak sesuai dengan anggota');
                }
                
                if ($rekening['status_rekening'] != 'Aktif') {
                    throw new Exception('Rekening tidak aktif');
                }
                
                // Cek saldo cukup
                if ($rekening['saldo'] < $jumlah) {
                    throw new Exception('Saldo tidak cukup. Saldo tersedia: Rp ' . number_format($rekening['saldo'], 0, ',', '.'));
                }
                
                // Generate kode transaksi
                $kode_transaksi = 'TRK-' . date('Ymd') . '-' . str_pad(mt_rand(1, 9999), 4, '0', STR_PAD_LEFT);
                
                // Hitung saldo baru
                $saldo_baru = $rekening['saldo'] - $jumlah;
                
                // Insert transaksi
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
                    'rekening_simpanan_id' => $rekening_simpanan_id,
                    'jenis_transaksi' => 'Tarik Tunai',
                    'jumlah' => $jumlah,
                    'saldo_sebelum' => $rekening['saldo'],
                    'saldo_sesudah' => $saldo_baru,
                    'tanggal_transaksi' => $tanggal_transaksi,
                    'keterangan' => $keterangan,
                    'status' => 'Sukses',
                    'user_id' => $_SESSION['user_id']
                ]);
                
                // Update saldo rekening
                $update_query = "UPDATE rekening_simpanan
                                SET saldo = saldo - :jumlah,
                                    updated_at = NOW()
                                WHERE id = :rekening_id";
                
                $update_stmt = $db->prepare($update_query);
                $update_stmt->execute([
                    'jumlah' => $jumlah,
                    'rekening_id' => $rekening_simpanan_id
                ]);
                
                // Commit transaksi
                $db->commit();
                
                // Generate jurnal otomatis untuk transaksi ini
                try {
                    $transaksi_id = $db->lastInsertId();
                    generateJurnalTransaksiSimpanan($transaksi_id);
                } catch (Exception $e) {
                    // Log error tapi tidak mengganggu proses utama
                    error_log("Gagal generate jurnal untuk transaksi $kode_transaksi: " . $e->getMessage());
                }
                
                // Set alert sukses
                setAlert('success', "Tarik tunai berhasil! Kode transaksi: $kode_transaksi");
                
                // Redirect ke halaman sukses atau detail
                header('Location: transaksi-list.php');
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
                <div class="card-header bg-warning text-dark">
                    <h5 class="mb-0">
                        <i class="fas fa-minus-circle me-2"></i>Form Tarik Tunai
                    </h5>
                </div>
                <div class="card-body">
                    <?php showAlert(); ?>
                    <?php if (isset($error)): ?>
                        <div class="alert alert-danger"><?= $error ?></div>
                    <?php endif; ?>
                    
                    <form method="POST" id="formTarik">
                        <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">
                        <input type="hidden" name="jenis_transaksi" value="Tarik Tunai">
                        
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
                                    <label for="rekening_simpanan_id" class="form-label">Rekening Simpanan</label>
                                    <select class="form-control" id="rekening_simpanan_id" name="rekening_simpanan_id" required>
                                        <option value="">Pilih Rekening</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="jumlah" class="form-label">Jumlah Tarik</label>
                                    <div class="input-group">
                                        <span class="input-group-text">Rp</span>
                                        <input type="number" class="form-control" id="jumlah" name="jumlah" 
                                               min="10000" step="1000" required>
                                    </div>
                                    <small class="text-muted">Minimal Rp 10.000</small>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="tanggal_transaksi" class="form-label">Tanggal Transaksi</label>
                                    <input type="date" class="form-control" id="tanggal_transaksi" name="tanggal_transaksi" 
                                           value="<?= date('Y-m-d') ?>" required>
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="keterangan" class="form-label">Keterangan</label>
                            <textarea class="form-control" id="keterangan" name="keterangan" rows="2" 
                                      placeholder="Masukkan keterangan transaksi"></textarea>
                        </div>
                        
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle"></i> 
                            <strong>Perhatian:</strong> Pastikan saldo rekening mencukupi untuk penarikan.
                        </div>
                        
                        <div class="d-flex justify-content-end">
                            <button type="reset" class="btn btn-secondary me-2">
                                <i class="fas fa-undo"></i> Reset
                            </button>
                            <button type="submit" class="btn btn-warning">
                                <i class="fas fa-save"></i> Proses Penarikan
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
document.getElementById('anggota_id').addEventListener('change', function() {
    const anggotaId = this.value;
    const rekeningSelect = document.getElementById('rekening_simpanan_id');
    
    if (anggotaId) {
        // Fetch rekening for selected anggota
        fetch(`api/get-rekening.php?anggota_id=${anggotaId}`)
            .then(response => {
                console.log('Response status:', response.status);
                if (!response.ok) {
                    if (response.status === 401) {
                        // Handle unauthorized - mungkin session habis
                        alert('Session anda telah habis. Silakan refresh halaman dan login kembali.');
                        rekeningSelect.innerHTML = '<option value="">Session habis - refresh halaman</option>';
                        return;
                    }
                    throw new Error(`HTTP error! status: ${response.status}`);
                }
                return response.json();
            })
            .then(data => {
                console.log('Rekening data:', data);
                rekeningSelect.innerHTML = '<option value="">Pilih Rekening</option>';
                
                // Cek jika data adalah array dan tidak kosong
                if (Array.isArray(data) && data.length > 0) {
                    data.forEach(rekening => {
                        const option = document.createElement('option');
                        option.value = rekening.id;
                        option.textContent = `${rekening.nomor_rekening} - ${rekening.nama_produk} (Saldo: Rp ${parseInt(rekening.saldo).toLocaleString('id-ID')})`;
                        rekeningSelect.appendChild(option);
                    });
                } else if (data.error) {
                    // Tampilkan pesan error jika ada
                    rekeningSelect.innerHTML = '<option value="">Tidak ada rekening tersedia</option>';
                    console.error('API Error:', data.error);
                    if (data.message) {
                        console.error('Message:', data.message);
                    }
                } else {
                    // Jika tidak ada data rekening
                    rekeningSelect.innerHTML = '<option value="">Tidak ada rekening aktif</option>';
                }
            })
            .catch(error => {
                console.error('Error fetching rekening:', error);
                rekeningSelect.innerHTML = '<option value="">Gagal memuat rekening</option>';
                // Tampilkan pesan error yang lebih user-friendly
                if (error.message.includes('401')) {
                    alert('Anda tidak memiliki akses. Silakan login terlebih dahulu.');
                }
            });
    } else {
        rekeningSelect.innerHTML = '<option value="">Pilih Rekening</option>';
    }
});
</script>

<?php require_once __DIR__ . '/../templates/footer.php'; ?>