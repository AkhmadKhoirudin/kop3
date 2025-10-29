<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../app/helpers.php';

// session_start();

// Cek login - hanya admin yang bisa akses
if (!isAdmin()) {
    header('Location: login.php');
    exit;
}

$title = 'Test Data Angsuran';
require_once __DIR__ . '/../templates/header.php';

// Inisialisasi variabel
$message = '';
$error = '';

// Proses form jika ada submit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf_token = $_POST['csrf_token'] ?? '';
    
    if (!validateCsrfToken($csrf_token)) {
        $error = 'Token CSRF tidak valid.';
    } else {
        $action = $_POST['action'] ?? '';
        
        try {
            $db = getDbConnection();
            
            switch ($action) {
                case 'create_test_data':
                    // Hapus data angsuran lama
                    $db->exec("DELETE FROM angsuran");
                    
                    // Ambil data pembiayaan yang aktif
                    $query = "SELECT p.*, pp.margin_pertahun 
                             FROM pembiayaan p 
                             JOIN produk_pembiayaan pp ON p.produk_pembiayaan_id = pp.id 
                             WHERE p.status_pembiayaan = 'Aktif'";
                    $stmt = $db->query($query);
                    $pembiayaan_list = $stmt->fetchAll();
                    
                    $total_angsuran_created = 0;
                    
                    foreach ($pembiayaan_list as $pembiayaan) {
                        // Hitung angsuran per bulan
                        $jumlah_pembiayaan = $pembiayaan['jumlah_pembiayaan'];
                        $margin = $pembiayaan['margin'];
                        $jangka_waktu = $pembiayaan['jangka_waktu_bulan'];
                        
                        $angsuran_pokok = $jumlah_pembiayaan / $jangka_waktu;
                        $angsuran_margin = $margin / $jangka_waktu;
                        $total_angsuran = $angsuran_pokok + $angsuran_margin;
                        
                        // Tanggal pencairan
                        $tanggal_pencairan = new DateTime($pembiayaan['tanggal_pencairan']);
                        
                        // Buat angsuran untuk setiap bulan
                        for ($i = 1; $i <= $jangka_waktu; $i++) {
                            // Hitung tanggal angsuran (setiap bulan sesuai tanggal pencairan)
                            $tanggal_angsuran = clone $tanggal_pencairan;
                            $tanggal_angsuran->add(new DateInterval('P' . $i . 'M'));
                            
                            // Status angsuran (mix antara terbayar dan belum bayar)
                            $status_angsuran = 'Belum Bayar';
                            $tanggal_bayar = null;
                            $user_id = null;
                            
                            // 70% angsuran sudah dibayar (untuk testing)
                            if ($i <= ceil($jangka_waktu * 0.7)) {
                                $status_angsuran = 'Terbayar';
                                $tanggal_bayar = $tanggal_angsuran->format('Y-m-d');
                                $user_id = 1; // admin user
                            }
                            
                            // Hitung sisa setelah angsuran ini
                            $sisa_pokok = $pembiayaan['sisa_pokok'] - ($angsuran_pokok * ($i - 1));
                            $sisa_margin = $pembiayaan['sisa_margin'] - ($angsuran_margin * ($i - 1));
                            $sisa_pembiayaan = $sisa_pokok + $sisa_margin;
                            
                            // Generate nomor angsuran
                            $nomor_angsuran = 'ANG-' . $pembiayaan['nomor_pembiayaan'] . '-' . str_pad($i, 3, '0', STR_PAD_LEFT);
                            
                            // Insert angsuran
                            $query = "INSERT INTO angsuran 
                                     (nomor_angsuran, pembiayaan_id, anggota_id, tanggal_angsuran, 
                                      angsuran_ke, pokok, margin, denda, total_angsuran, 
                                      sisa_pokok, sisa_margin, sisa_pembiayaan, status_angsuran, 
                                      tanggal_bayar, user_id, created_at, updated_at)
                                     VALUES (?, ?, ?, ?, ?, ?, ?, 0, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())";
                            $stmt = $db->prepare($query);
                            $stmt->execute([
                                $nomor_angsuran,
                                $pembiayaan['id'],
                                $pembiayaan['anggota_id'],
                                $tanggal_angsuran->format('Y-m-d'),
                                $i,
                                $angsuran_pokok,
                                $angsuran_margin,
                                $total_angsuran,
                                max(0, $sisa_pokok),
                                max(0, $sisa_margin),
                                max(0, $sisa_pembiayaan),
                                $status_angsuran,
                                $tanggal_bayar,
                                $user_id
                            ]);
                            
                            $total_angsuran_created++;
                        }
                    }
                    
                    $message = "Berhasil membuat $total_angsuran_created data angsuran untuk testing.";
                    break;
                    
                case 'create_sample_pembiayaan':
                    // Buat data pembiayaan sample jika belum ada
                    $query = "SELECT COUNT(*) as total FROM pembiayaan";
                    $stmt = $db->query($query);
                    $total_pembiayaan = $stmt->fetchColumn();
                    
                    if ($total_pembiayaan == 0) {
                        // Ambil data anggota dan produk pembiayaan
                        $query = "SELECT id FROM anggota WHERE status_anggota = 'Aktif' LIMIT 5";
                        $stmt = $db->query($query);
                        $anggota_list = $stmt->fetchAll();
                        
                        $query = "SELECT id, margin_pertahun FROM produk_pembiayaan WHERE is_active = 1 LIMIT 2";
                        $stmt = $db->query($query);
                        $produk_list = $stmt->fetchAll();
                        
                        if (empty($anggota_list) || empty($produk_list)) {
                            $error = 'Data anggota atau produk pembiayaan tidak tersedia. Pastikan sudah ada data anggota aktif dan produk pembiayaan aktif.';
                            break;
                        }
                        
                        $pembiayaan_created = 0;
                        
                        foreach ($anggota_list as $anggota) {
                            foreach ($produk_list as $produk) {
                                // Generate sample data
                                $jumlah_pembiayaan = rand(5000000, 50000000);
                                $jangka_waktu = rand(6, 24);
                                $margin = $jumlah_pembiayaan * ($produk['margin_pertahun'] / 100) * ($jangka_waktu / 12);
                                $total_pembiayaan = $jumlah_pembiayaan + $margin;
                                
                                $angsuran_pokok = $jumlah_pembiayaan / $jangka_waktu;
                                $angsuran_margin = $margin / $jangka_waktu;
                                $total_angsuran = $angsuran_pokok + $angsuran_margin;
                                
                                $tanggal_pencairan = date('Y-m-d', strtotime('-' . rand(1, 6) . ' months'));
                                $tanggal_jatuh_tempo = date('Y-m-d', strtotime($tanggal_pencairan . '+' . $jangka_waktu . ' months'));
                                
                                $nomor_pembiayaan = 'PBY-' . date('YmdHis') . '-' . rand(100, 999);
                                
                                // Insert pembiayaan
                                $query = "INSERT INTO pembiayaan 
                                         (nomor_pembiayaan, anggota_id, produk_pembiayaan_id, 
                                          jumlah_pembiayaan, margin, total_pembiayaan, 
                                          jangka_waktu_bulan, angsuran_pokok, angsuran_margin, total_angsuran,
                                          tanggal_pencairan, tanggal_jatuh_tempo, 
                                          sisa_pokok, sisa_margin, sisa_pembiayaan, 
                                          status_pembiayaan, jaminan, keterangan, created_at, updated_at)
                                         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Aktif', 
                                                 'Test jaminan', 'Pembiayaan test', NOW(), NOW())";
                                $stmt = $db->prepare($query);
                                $stmt->execute([
                                    $nomor_pembiayaan,
                                    $anggota['id'],
                                    $produk['id'],
                                    $jumlah_pembiayaan,
                                    $margin,
                                    $total_pembiayaan,
                                    $jangka_waktu,
                                    $angsuran_pokok,
                                    $angsuran_margin,
                                    $total_angsuran,
                                    $tanggal_pencairan,
                                    $tanggal_jatuh_tempo,
                                    $jumlah_pembiayaan,
                                    $margin,
                                    $total_pembiayaan
                                ]);
                                
                                $pembiayaan_created++;
                            }
                        }
                        
                        $message = "Berhasil membuat $pembiayaan_created data pembiayaan sample.";
                    } else {
                        $message = "Data pembiayaan sudah ada ($total_pembiayaan data).";
                    }
                    break;
                    
                case 'clear_all':
                    // Hapus semua data angsuran
                    $db->exec("DELETE FROM angsuran");
                    $message = "Semua data angsuran telah dihapus.";
                    break;
            }
            
        } catch (PDOException $e) {
            $error = 'Gagal: ' . $e->getMessage();
        }
    }
}

// Ambil statistik data
try {
    $db = getDbConnection();
    
    // Total angsuran
    $query = "SELECT COUNT(*) as total FROM angsuran";
    $stmt = $db->query($query);
    $total_angsuran = $stmt->fetchColumn();
    
    // Angsuran per status
    $query = "SELECT status_angsuran, COUNT(*) as jumlah FROM angsuran GROUP BY status_angsuran";
    $stmt = $db->query($query);
    $angsuran_per_status = $stmt->fetchAll();
    
    // Total pembiayaan aktif
    $query = "SELECT COUNT(*) as total FROM pembiayaan WHERE status_pembiayaan = 'Aktif'";
    $stmt = $db->query($query);
    $total_pembiayaan_aktif = $stmt->fetchColumn();
    
} catch (PDOException $e) {
    $total_angsuran = 0;
    $angsuran_per_status = [];
    $total_pembiayaan_aktif = 0;
}
?>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card shadow-sm">
                <div class="card-header bg-success text-white">
                    <h5 class="mb-0">
                        <i class="fas fa-database me-2"></i>Test Data Angsuran
                    </h5>
                </div>
                <div class="card-body">
                    <?php if ($message): ?>
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <i class="fas fa-check-circle me-2"></i><?= $message ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>
                    
                    <?php if ($error): ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <i class="fas fa-exclamation-triangle me-2"></i><?= $error ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>
                    
                    <!-- Statistik Data -->
                    <div class="row mb-4">
                        <div class="col-md-4">
                            <div class="card bg-light">
                                <div class="card-body text-center">
                                    <h5 class="card-title">Total Angsuran</h5>
                                    <h3 class="text-primary"><?= $total_angsuran ?></h3>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="card bg-light">
                                <div class="card-body text-center">
                                    <h5 class="card-title">Pembiayaan Aktif</h5>
                                    <h3 class="text-success"><?= $total_pembiayaan_aktif ?></h3>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="card bg-light">
                                <div class="card-body text-center">
                                    <h5 class="card-title">Status Angsuran</h5>
                                    <?php foreach ($angsuran_per_status as $status): ?>
                                    <div class="mb-1">
                                        <span class="badge bg-<?= ($status['status_angsuran'] == 'Terbayar') ? 'success' :
                                                                 (($status['status_angsuran'] == 'Terlambat') ? 'danger' : 'warning') ?>">
                                            <?= $status['status_angsuran'] ?>: <?= $status['jumlah'] ?>
                                        </span>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Form Aksi -->
                    <form method="post" id="formTestData">
                        <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="card">
                                    <div class="card-header bg-primary text-white">
                                        <h6 class="mb-0">Buat Data Test</h6>
                                    </div>
                                    <div class="card-body">
                                        <p>Buat data angsuran otomatis untuk semua pembiayaan aktif.</p>
                                        <button type="submit" name="action" value="create_test_data" 
                                                class="btn btn-primary btn-lg w-100">
                                            <i class="fas fa-magic me-2"></i>Buat Data Angsuran Test
                                        </button>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="card">
                                    <div class="card-header bg-info text-white">
                                        <h6 class="mb-0">Buat Data Pembiayaan Sample</h6>
                                    </div>
                                    <div class="card-body">
                                        <p>Buat data pembiayaan sample jika belum ada data.</p>
                                        <button type="submit" name="action" value="create_sample_pembiayaan" 
                                                class="btn btn-info btn-lg w-100">
                                            <i class="fas fa-plus me-2"></i>Buat Data Pembiayaan Sample
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row mt-3">
                            <div class="col-12">
                                <div class="card">
                                    <div class="card-header bg-danger text-white">
                                        <h6 class="mb-0">Hapus Semua Data</h6>
                                    </div>
                                    <div class="card-body">
                                        <p class="text-danger"><strong>PERINGATAN:</strong> Aksi ini akan menghapus semua data angsuran secara permanen.</p>
                                        <button type="submit" name="action" value="clear_all" 
                                                class="btn btn-danger btn-lg"
                                                onclick="return confirm('Yakin ingin menghapus semua data angsuran?')">
                                            <i class="fas fa-trash me-2"></i>Hapus Semua Data Angsuran
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </form>
                    
                    <!-- Informasi Tambahan -->
                    <div class="row mt-4">
                        <div class="col-12">
                            <div class="card">
                                <div class="card-header">
                                    <h6 class="mb-0">Petunjuk Penggunaan</h6>
                                </div>
                                <div class="card-body">
                                    <ol>
                                        <li>Pastikan sudah ada data anggota aktif dan produk pembiayaan.</li>
                                        <li>Jika belum ada data pembiayaan, klik "Buat Data Pembiayaan Sample" terlebih dahulu.</li>
                                        <li>Kemudian klik "Buat Data Angsuran Test" untuk membuat data angsuran otomatis.</li>
                                        <li>Data angsuran akan dibuat untuk semua pembiayaan aktif dengan status mix (70% terbayar, 30% belum bayar).</li>
                                        <li>Setelah data dibuat, Anda bisa menguji fitur pembayaran angsuran di menu <strong>Bayar Angsuran</strong>.</li>
                                    </ol>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../templates/footer.php'; ?>