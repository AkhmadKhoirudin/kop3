<?php
require_once '../config/config.php';
require_once '../app/helpers.php';

// session_start();
requireLogin();

// Cek role - hanya admin dan staff yang bisa akses
if (!hasRole(['admin', 'staff'])) {
    header('Location: dashboard.php');
    exit;
}

// Get ID from URL
$id = isset($_GET['id']) ? $_GET['id'] : 0;

// Get existing data
$akun = fetchSingle("SELECT * FROM kode_akun WHERE id = ?", [$id]);
if (!$akun) {
    $_SESSION['error'] = "Kode akun tidak ditemukan!";
    header('Location: kode-akun-list.php');
    exit;
}

$page_title = "Edit Kode Akun";
include '../templates/header.php';

// Get induk akun list for dropdown
$induk_akun = fetchAll("SELECT * FROM kode_akun WHERE level < 3 AND is_active = 1 AND id != ? ORDER BY kode_akun", [$id]);

// Get tipe akun list
$tipe_list = ['Asset', 'Liabilitas', 'Ekuitas', 'Pendapatan', 'Beban'];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $kode_akun = $_POST['kode_akun'];
    $nama_akun = $_POST['nama_akun'];
    $tipe_akun = $_POST['tipe_akun'];
    $kategori_akun = $_POST['kategori_akun'];
    $saldo_normal = $_POST['saldo_normal'];
    $level = $_POST['level'];
    $induk_id = $_POST['induk_id'] ?? null;
    $saldo_awal = $_POST['saldo_awal'] ?? 0;
    $is_active = isset($_POST['is_active']) ? 1 : 0;

    // Validate kode akun unique (except current ID)
    $existing = fetchSingle("SELECT id FROM kode_akun WHERE kode_akun = ? AND id != ?", [$kode_akun, $id]);
    if ($existing) {
        $error = "Kode akun sudah digunakan!";
    } else {
        // Update akun
        $data = [
            'kode_akun' => $kode_akun,
            'nama_akun' => $nama_akun,
            'tipe_akun' => $tipe_akun,
            'kategori_akun' => $kategori_akun,
            'saldo_normal' => $saldo_normal,
            'level' => $level,
            'induk_id' => $induk_id,
            'saldo_awal' => $saldo_awal,
            'is_active' => $is_active
        ];
        
        $success = updateData('kode_akun', $data, 'id = ?', [$id]);
        
        if ($success) {
            $_SESSION['success'] = "Kode akun berhasil diperbarui!";
            header('Location: kode-akun-list.php');
            exit;
        } else {
            $error = "Gagal memperbarui kode akun!";
        }
    }
}
?>

<div class="row">
    <div class="col-md-8">
        <div class="card shadow">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">Edit Kode Akun</h6>
            </div>
            <div class="card-body">
                <?php if (isset($error)): ?>
                    <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
                <?php endif; ?>
                
                <form method="POST" id="formAkun">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="kode_akun" class="form-label">Kode Akun *</label>
                                <input type="text" class="form-control" id="kode_akun" name="kode_akun" 
                                       value="<?= htmlspecialchars($_POST['kode_akun'] ?? $akun['kode_akun']) ?>" required
                                       placeholder="Contoh: 111, 411, 511">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="nama_akun" class="form-label">Nama Akun *</label>
                                <input type="text" class="form-control" id="nama_akun" name="nama_akun" 
                                       value="<?= htmlspecialchars($_POST['nama_akun'] ?? $akun['nama_akun']) ?>" required
                                       placeholder="Contoh: Kas, Pendapatan Margin">
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="tipe_akun" class="form-label">Tipe Akun *</label>
                                <select class="form-control" id="tipe_akun" name="tipe_akun" required>
                                    <option value="">Pilih Tipe Akun</option>
                                    <?php foreach ($tipe_list as $tipe): ?>
                                        <option value="<?= htmlspecialchars($tipe) ?>" 
                                                <?= ($_POST['tipe_akun'] ?? $akun['tipe_akun']) == $tipe ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($tipe) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="saldo_normal" class="form-label">Saldo Normal *</label>
                                <select class="form-control" id="saldo_normal" name="saldo_normal" required>
                                    <option value="">Pilih Saldo Normal</option>
                                    <option value="Debit" <?= ($_POST['saldo_normal'] ?? $akun['saldo_normal']) == 'Debit' ? 'selected' : '' ?>>Debit</option>
                                    <option value="Kredit" <?= ($_POST['saldo_normal'] ?? $akun['saldo_normal']) == 'Kredit' ? 'selected' : '' ?>>Kredit</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="level" class="form-label">Level *</label>
                                <select class="form-control" id="level" name="level" required>
                                    <option value="">Pilih Level</option>
                                    <option value="1" <?= ($_POST['level'] ?? $akun['level']) == '1' ? 'selected' : '' ?>>Level 1 - Golongan</option>
                                    <option value="2" <?= ($_POST['level'] ?? $akun['level']) == '2' ? 'selected' : '' ?>>Level 2 - Kelompok</option>
                                    <option value="3" <?= ($_POST['level'] ?? $akun['level']) == '3' ? 'selected' : '' ?>>Level 3 - Akun</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="induk_id" class="form-label">Akun Induk</label>
                                <select class="form-control" id="induk_id" name="induk_id">
                                    <option value="">Tidak ada induk</option>
                                    <?php foreach ($induk_akun as $induk): ?>
                                        <option value="<?= htmlspecialchars($induk['id']) ?>" 
                                                <?= ($_POST['induk_id'] ?? $akun['induk_id']) == $induk['id'] ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($induk['kode_akun']) ?> - <?= htmlspecialchars($induk['nama_akun']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="kategori_akun" class="form-label">Kategori Akun</label>
                                <input type="text" class="form-control" id="kategori_akun" name="kategori_akun" 
                                       value="<?= htmlspecialchars($_POST['kategori_akun'] ?? $akun['kategori_akun'] ?? '') ?>"
                                       placeholder="Contoh: Aktiva Lancar, Pendapatan Operasional">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="saldo_awal" class="form-label">Saldo Awal</label>
                                <input type="number" class="form-control" id="saldo_awal" name="saldo_awal" 
                                       value="<?= htmlspecialchars($_POST['saldo_awal'] ?? $akun['saldo_awal'] ?? '0') ?>" step="0.01">
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="is_active" class="form-label">Status</label>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="is_active" name="is_active" 
                                           value="1" <?= ($_POST['is_active'] ?? $akun['is_active']) ? 'checked' : '' ?>>
                                    <label class="form-check-label" for="is_active">
                                        Akun Aktif
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="d-flex justify-content-between">
                        <a href="kode-akun-list.php" class="btn btn-secondary">
                            <i class="fas fa-arrow-left"></i> Kembali
                        </a>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Update
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <div class="col-md-4">
        <div class="card shadow">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">Informasi Akun</h6>
            </div>
            <div class="card-body">
                <p><strong>Kode Akun:</strong> <?= htmlspecialchars($akun['kode_akun']) ?></p>
                <p><strong>Nama Akun:</strong> <?= htmlspecialchars($akun['nama_akun']) ?></p>
                <p><strong>Tipe Akun:</strong> <?= htmlspecialchars($akun['tipe_akun']) ?></p>
                <p><strong>Level:</strong> <?= htmlspecialchars($akun['level']) ?></p>
                <p><strong>Saldo Normal:</strong> <?= htmlspecialchars($akun['saldo_normal']) ?></p>
                <p><strong>Saldo Akhir:</strong> <?= formatRupiah($akun['saldo_akhir']) ?></p>
                <p><strong>Status:</strong> 
                    <span class="badge bg-<?= $akun['is_active'] ? 'success' : 'secondary' ?>">
                        <?= $akun['is_active'] ? 'Aktif' : 'Tidak Aktif' ?>
                    </span>
                </p>
            </div>
        </div>
    </div>
</div>

<?php include '../templates/footer.php'; ?>