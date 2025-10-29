<?php
// Aktifkan output buffering untuk menghindari header error
ob_start();

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../app/helpers.php';

requireLogin();

$title = 'Pembiayaan Baru';
require_once __DIR__ . '/../templates/header.php';

// Ambil data anggota dan produk pembiayaan untuk dropdown
try {
    $db = getDbConnection();
    
    // Ambil data anggota yang belum memiliki pembiayaan aktif
    $stmt = $db->query("SELECT id, nomor_anggota, nama_lengkap FROM anggota WHERE status_anggota = 'Aktif' ORDER BY nama_lengkap");
    $anggota = $stmt->fetchAll();
    
    // Ambil data produk pembiayaan yang aktif
    $stmt = $db->query("SELECT id, kode_produk, nama_produk, margin_pertahun, minimal_pembiayaan, maksimal_pembiayaan, jangka_waktu FROM produk_pembiayaan WHERE is_active = 1 ORDER BY nama_produk");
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
        $produk_pembiayaan_id = intval($_POST['produk_pembiayaan_id']);
        $jumlah_pembiayaan = floatval($_POST['jumlah_pembiayaan']);
        $jangka_waktu = intval($_POST['jangka_waktu']);
        $suku_bunga = floatval($_POST['suku_bunga']);
        $tanggal_realisasi = $_POST['tanggal_realisasi'];
        $tujuan_pembiayaan = sanitize($_POST['tujuan_pembiayaan']);
        $jaminan = sanitize($_POST['jaminan']);
        
        // Validasi data
        if (empty($anggota_id) || empty($produk_pembiayaan_id) || empty($jumlah_pembiayaan) || empty($jangka_waktu) || empty($tanggal_realisasi)) {
            $error = 'Semua field wajib diisi';
        } elseif ($jumlah_pembiayaan <= 0) {
            $error = 'Jumlah pembiayaan harus lebih dari 0';
        } elseif ($jangka_waktu <= 0) {
            $error = 'Jangka waktu harus lebih dari 0 bulan';
        } elseif ($suku_bunga <= 0) {
            $error = 'Suku bunga harus lebih dari 0%';
        } else {
            try {
                // Mulai transaksi database
                $db->beginTransaction();
                
                // Ambil data produk untuk validasi
                $produk_query = "SELECT * FROM produk_pembiayaan WHERE id = :produk_id";
                $produk_stmt = $db->prepare($produk_query);
                $produk_stmt->execute(['produk_id' => $produk_pembiayaan_id]);
                $produk_data = $produk_stmt->fetch();
                
                if (!$produk_data) {
                    throw new Exception('Produk pembiayaan tidak ditemukan');
                }
                
                // Validasi minimal dan maksimal pembiayaan
                if ($jumlah_pembiayaan < $produk_data['minimal_pembiayaan']) {
                    throw new Exception('Jumlah pembiayaan minimal Rp ' . number_format($produk_data['minimal_pembiayaan'], 0, ',', '.'));
                }
                
                if ($jumlah_pembiayaan > $produk_data['maksimal_pembiayaan']) {
                    throw new Exception('Jumlah pembiayaan maksimal Rp ' . number_format($produk_data['maksimal_pembiayaan'], 0, ',', '.'));
                }
                
                // Validasi jangka waktu
                if ($jangka_waktu != $produk_data['jangka_waktu']) {
                    throw new Exception('Jangka waktu harus ' . $produk_data['jangka_waktu'] . ' bulan untuk produk ini');
                }
                
                // Cek apakah anggota sudah memiliki pembiayaan aktif
                $cek_query = "SELECT COUNT(*) as jumlah 
                             FROM pembiayaan 
                             WHERE anggota_id = :anggota_id 
                             AND status_pembiayaan = 'Aktif'";
                
                $cek_stmt = $db->prepare($cek_query);
                $cek_stmt->execute(['anggota_id' => $anggota_id]);
                $cek = $cek_stmt->fetch();
                
                if ($cek['jumlah'] > 0) {
                    throw new Exception('Anggota sudah memiliki pembiayaan yang masih aktif');
                }
                
                // Validasi simpanan pokok dan simpanan wajib standar
                $simpanan_query = "SELECT simpanan_pokok, simpanan_wajib_standar FROM anggota WHERE id = :anggota_id";
                $simpanan_stmt = $db->prepare($simpanan_query);
                $simpanan_stmt->execute(['anggota_id' => $anggota_id]);
                $simpanan_data = $simpanan_stmt->fetch();
                
                if (!$simpanan_data) {
                    throw new Exception('Data anggota tidak ditemukan');
                }
                
                // Cek apakah simpanan pokok dan wajib standar = 0
                if ($simpanan_data['simpanan_pokok'] == 0 && $simpanan_data['simpanan_wajib_standar'] == 0) {
                    throw new Exception('Pembiayaan tidak dapat diproses karena Simpanan Pokok dan Simpanan Wajib Standar = 0. Silakan melakukan setoran simpanan pokok dan wajib terlebih dahulu.');
                }
                
                // Hitung angsuran
                $bunga_per_bulan = ($suku_bunga / 100) / 12;
                $total_bunga = $jumlah_pembiayaan * $bunga_per_bulan * $jangka_waktu;
                $total_pembiayaan = $jumlah_pembiayaan + $total_bunga;
                
                // Angsuran pokok per bulan
                $angsuran_pokok = $jumlah_pembiayaan / $jangka_waktu;
                
                // Angsuran bunga per bulan (flat)
                $angsuran_bunga = $total_bunga / $jangka_waktu;
                
                // Total angsuran per bulan
                $total_angsuran = $angsuran_pokok + $angsuran_bunga;
                
                // Hitang tanggal jatuh tempo
                $tanggal_jatuh_tempo = date('Y-m-d', strtotime($tanggal_realisasi . ' + ' . $jangka_waktu . ' months'));
                
                // Generate nomor pembiayaan
                $kode_produk = $produk_data['kode_produk'];
                $tahun = date('Y');
                $bulan = date('m');
                
                // Cek nomor urut terakhir untuk produk ini
                $last_query = "SELECT MAX(CAST(SUBSTRING(nomor_pembiayaan, -4) AS UNSIGNED)) as last_number 
                              FROM pembiayaan 
                              WHERE nomor_pembiayaan LIKE :pattern";
                
                $last_stmt = $db->prepare($last_query);
                $last_stmt->execute(['pattern' => $kode_produk . $tahun . $bulan . '%']);
                $last_data = $last_stmt->fetch();
                $last_number = $last_data['last_number'] ? $last_data['last_number'] : 0;
                $new_number = $last_number + 1;
                
                $nomor_pembiayaan = $kode_produk . $tahun . $bulan . str_pad($new_number, 4, '0', STR_PAD_LEFT);
                
                // Insert pembiayaan
                $pembiayaan_query = "INSERT INTO pembiayaan (
                                    nomor_pembiayaan, anggota_id, produk_pembiayaan_id,
                                    jumlah_pembiayaan, jangka_waktu, margin, total_pembiayaan,
                                    angsuran_pokok, angsuran_margin, total_angsuran,
                                    sisa_pokok, sisa_margin, sisa_pembiayaan, tanggal_pencairan, tanggal_jatuh_tempo,
                                    jaminan, status_pembiayaan, created_at
                                ) VALUES (
                                    :nomor_pembiayaan, :anggota_id, :produk_pembiayaan_id,
                                    :jumlah_pembiayaan, :jangka_waktu, :margin, :total_pembiayaan,
                                    :angsuran_pokok, :angsuran_margin, :total_angsuran,
                                    :sisa_pokok, :sisa_margin, :sisa_pembiayaan, :tanggal_pencairan, :tanggal_jatuh_tempo,
                                    :jaminan, :status_pembiayaan, NOW()
                                )";
                
                $pembiayaan_stmt = $db->prepare($pembiayaan_query);
                $pembiayaan_stmt->execute([
                    ':nomor_pembiayaan' => $nomor_pembiayaan,
                    ':anggota_id' => $anggota_id,
                    ':produk_pembiayaan_id' => $produk_pembiayaan_id,
                    ':jumlah_pembiayaan' => $jumlah_pembiayaan,
                    ':jangka_waktu' => $jangka_waktu,
                    ':margin' => $suku_bunga,
                    ':total_pembiayaan' => $total_pembiayaan,
                    ':angsuran_pokok' => $angsuran_pokok,
                    ':angsuran_margin' => $angsuran_bunga,
                    ':total_angsuran' => $total_angsuran,
                    ':sisa_pokok' => $jumlah_pembiayaan,
                    ':sisa_margin' => $total_bunga,
                    ':sisa_pembiayaan' => $total_pembiayaan,
                    ':tanggal_pencairan' => $tanggal_realisasi,
                    ':tanggal_jatuh_tempo' => $tanggal_jatuh_tempo,
                    ':jaminan' => $jaminan,
                    ':status_pembiayaan' => 'Aktif'
                ]);
                
                $pembiayaan_id = $db->lastInsertId();
                
                // Commit transaksi
                $db->commit();
                
                // Set alert sukses
                setAlert('success', "Pembiayaan berhasil dibuat! Nomor: $nomor_pembiayaan");
                
                // Redirect ke halaman detail
                header('Location: pembiayaan-detail.php?id=' . $pembiayaan_id);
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
                        <i class="fas fa-plus-circle me-2"></i>Pembiayaan Baru
                    </h5>
                </div>
                <div class="card-body">
                    <?php showAlert(); ?>
                    <?php if (isset($error)): ?>
                        <div class="alert alert-danger"><?= $error ?></div>
                    <?php endif; ?>
                    
                    <form method="POST" id="formPembiayaanBaru">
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
                                    <label for="produk_pembiayaan_id" class="form-label">Produk Pembiayaan</label>
                                    <select class="form-control" id="produk_pembiayaan_id" name="produk_pembiayaan_id" required>
                                        <option value="">Pilih Produk</option>
                                        <?php foreach ($produk as $p): ?>
                                            <option value="<?= $p['id'] ?>" 
                                                    data-minimal="<?= $p['minimal_pembiayaan'] ?>"
                                                    data-maksimal="<?= $p['maksimal_pembiayaan'] ?>"
                                                    data-jangka-waktu="<?= $p['jangka_waktu'] ?>"
                                                    data-bunga="<?= $p['margin_pertahun'] ?>">
                                                <?= $p['kode_produk'] ?> - <?= $p['nama_produk'] ?> 
                                                (<?= $p['jangka_waktu'] ?> bln, Bunga: <?= $p['margin_pertahun'] ?>%)
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="jumlah_pembiayaan" class="form-label">Jumlah Pembiayaan</label>
                                    <div class="input-group">
                                        <span class="input-group-text">Rp</span>
                                        <input type="number" class="form-control" id="jumlah_pembiayaan" name="jumlah_pembiayaan" 
                                               min="0" step="100000" required>
                                    </div>
                                    <small class="text-muted" id="jumlah-info">Minimal: Rp 0</small>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="jangka_waktu" class="form-label">Jangka Waktu (bulan)</label>
                                    <input type="number" class="form-control" id="jangka_waktu" name="jangka_waktu" 
                                           min="1" max="60" required>
                                    <small class="text-muted" id="jangka-waktu-info">Jangka waktu sesuai produk</small>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="suku_bunga" class="form-label">Suku Bunga (% per tahun)</label>
                                    <input type="number" class="form-control" id="suku_bunga" name="suku_bunga" 
                                           min="0" max="100" step="0.1" required>
                                    <small class="text-muted" id="bunga-info">Suku bunga sesuai produk</small>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="tanggal_realisasi" class="form-label">Tanggal Realisasi</label>
                                    <input type="date" class="form-control" id="tanggal_realisasi" name="tanggal_realisasi" 
                                           value="<?= date('Y-m-d') ?>" required>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="tujuan_pembiayaan" class="form-label">Tujuan Pembiayaan</label>
                                    <textarea class="form-control" id="tujuan_pembiayaan" name="tujuan_pembiayaan" rows="2" 
                                              placeholder="Masukkan tujuan pembiayaan" required></textarea>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="jaminan" class="form-label">Jaminan</label>
                                    <textarea class="form-control" id="jaminan" name="jaminan" rows="2" 
                                              placeholder="Masukkan jaminan yang diberikan" required></textarea>
                                </div>
                            </div>
                        </div>
                        
                        <div class="alert alert-info">
                            <h6 class="alert-heading">
                                <i class="fas fa-info-circle"></i> Informasi Angsuran
                            </h6>
                            <div class="row">
                                <div class="col-md-6">
                                    <p><strong>Angsuran Pokok:</strong> <span id="angsuran-pokok">Rp 0</span></p>
                                    <p><strong>Angsuran Bunga:</strong> <span id="angsuran-bunga">Rp 0</span></p>
                                </div>
                                <div class="col-md-6">
                                    <p><strong>Total Angsuran:</strong> <span id="total-angsuran">Rp 0</span></p>
                                    <p><strong>Total Pembiayaan:</strong> <span id="total-pembiayaan">Rp 0</span></p>
                                </div>
                            </div>
                        </div>
                        
                        <div class="alert alert-warning">
                            <h6 class="alert-heading">
                                <i class="fas fa-exclamation-triangle"></i> Perhatian
                            </h6>
                            <p>Pastikan anggota belum memiliki pembiayaan yang masih aktif.</p>
                            <p>Data pembiayaan yang sudah disetujui tidak dapat diubah.</p>
                        </div>
                        
                        <div class="d-flex justify-content-end">
                            <a href="pembiayaan-list.php" class="btn btn-secondary me-2">
                                <i class="fas fa-arrow-left"></i> Batal
                            </a>
                            <button type="submit" class="btn btn-success">
                                <i class="fas fa-save"></i> Ajukan Pembiayaan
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
document.getElementById('produk_pembiayaan_id').addEventListener('change', function() {
    const selectedOption = this.options[this.selectedIndex];
    const minimal = selectedOption.getAttribute('data-minimal') || 0;
    const maksimal = selectedOption.getAttribute('data-maksimal') || 0;
    const jangkaWaktu = selectedOption.getAttribute('data-jangka-waktu') || 0;
    const bunga = selectedOption.getAttribute('data-bunga') || 0;
    
    document.getElementById('jumlah-info').textContent = 'Minimal: Rp ' + parseInt(minimal).toLocaleString('id-ID') + ' - Maksimal: Rp ' + parseInt(maksimal).toLocaleString('id-ID');
    document.getElementById('jangka-waktu-info').textContent = 'Jangka waktu: ' + jangkaWaktu + ' bulan';
    document.getElementById('bunga-info').textContent = 'Suku bunga: ' + bunga + '% per tahun';
    
    // Update nilai form
    document.getElementById('jangka_waktu').value = jangkaWaktu;
    document.getElementById('suku_bunga').value = bunga;
    
    // Update minimal dan maksimal untuk jumlah pembiayaan
    const jumlahInput = document.getElementById('jumlah_pembiayaan');
    jumlahInput.setAttribute('min', minimal);
    jumlahInput.setAttribute('max', maksimal);
    
    if (parseInt(jumlahInput.value) < parseInt(minimal)) {
        jumlahInput.value = minimal;
    }
    
    hitungAngsuran();
});

document.getElementById('jumlah_pembiayaan').addEventListener('input', hitungAngsuran);
document.getElementById('jangka_waktu').addEventListener('input', hitungAngsuran);
document.getElementById('suku_bunga').addEventListener('input', hitungAngsuran);

function hitungAngsuran() {
    const jumlah = parseFloat(document.getElementById('jumlah_pembiayaan').value) || 0;
    const jangkaWaktu = parseInt(document.getElementById('jangka_waktu').value) || 0;
    const sukuBunga = parseFloat(document.getElementById('suku_bunga').value) || 0;
    
    if (jumlah > 0 && jangkaWaktu > 0 && sukuBunga > 0) {
        // Hitung bunga per bulan (flat)
        const bungaPerBulan = (sukuBunga / 100) / 12;
        const totalBunga = jumlah * bungaPerBulan * jangkaWaktu;
        const totalPembiayaan = jumlah + totalBunga;
        
        // Angsuran pokok per bulan
        const angsuranPokok = jumlah / jangkaWaktu;
        
        // Angsuran bunga per bulan (flat)
        const angsuranBunga = totalBunga / jangkaWaktu;
        
        // Total angsuran per bulan
        const totalAngsuran = angsuranPokok + angsuranBunga;
        
        // Update tampilan
        document.getElementById('angsuran-pokok').textContent = 'Rp ' + Math.round(angsuranPokok).toLocaleString('id-ID');
        document.getElementById('angsuran-bunga').textContent = 'Rp ' + Math.round(angsuranBunga).toLocaleString('id-ID');
        document.getElementById('total-angsuran').textContent = 'Rp ' + Math.round(totalAngsuran).toLocaleString('id-ID');
        document.getElementById('total-pembiayaan').textContent = 'Rp ' + Math.round(totalPembiayaan).toLocaleString('id-ID');
    } else {
        document.getElementById('angsuran-pokok').textContent = 'Rp 0';
        document.getElementById('angsuran-bunga').textContent = 'Rp 0';
        document.getElementById('total-angsuran').textContent = 'Rp 0';
        document.getElementById('total-pembiayaan').textContent = 'Rp 0';
    }
}
</script>

<?php
require_once __DIR__ . '/../templates/footer.php';
// Flush output buffer
ob_end_flush();
?>