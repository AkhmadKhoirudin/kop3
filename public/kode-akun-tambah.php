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

$page_title = "Tambah Kode Akun";
include '../templates/header.php';

// Get induk akun list for dropdown
$induk_akun = fetchAll("SELECT * FROM kode_akun WHERE level < 3 AND is_active = 1 ORDER BY kode_akun");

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

    // Validate kode akun unique
    $existing = fetchSingle("SELECT id FROM kode_akun WHERE kode_akun = ?", [$kode_akun]);
    if ($existing) {
        $error = "Kode akun sudah digunakan!";
    } else {
        // Insert new akun
        $data = [
            'kode_akun' => $kode_akun,
            'nama_akun' => $nama_akun,
            'tipe_akun' => $tipe_akun,
            'kategori_akun' => $kategori_akun,
            'saldo_normal' => $saldo_normal,
            'level' => $level,
            'induk_id' => $induk_id,
            'saldo_awal' => $saldo_awal,
            'saldo_akhir' => $saldo_awal
        ];
        
        $success = insertData('kode_akun', $data);
        
        if ($success) {
            $_SESSION['success'] = "Kode akun berhasil ditambahkan!";
            header('Location: kode-akun-list.php');
            exit;
        } else {
            $error = "Gagal menambahkan kode akun!";
        }
    }
}
?>

<div class="row">
    <div class="col-md-8">
        <div class="card shadow">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">Tambah Kode Akun</h6>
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
                                       value="<?= htmlspecialchars($_POST['kode_akun'] ?? '') ?>" required
                                       placeholder="Contoh: 111, 411, 511">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="nama_akun" class="form-label">Nama Akun *</label>
                                <input type="text" class="form-control" id="nama_akun" name="nama_akun" 
                                       value="<?= htmlspecialchars($_POST['nama_akun'] ?? '') ?>" required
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
                                                <?= ($_POST['tipe_akun'] ?? '') == $tipe ? 'selected' : '' ?>>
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
                                    <option value="Debit" <?= ($_POST['saldo_normal'] ?? '') == 'Debit' ? 'selected' : '' ?>>Debit</option>
                                    <option value="Kredit" <?= ($_POST['saldo_normal'] ?? '') == 'Kredit' ? 'selected' : '' ?>>Kredit</option>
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
                                    <option value="1" <?= ($_POST['level'] ?? '') == '1' ? 'selected' : '' ?>>Level 1 - Golongan</option>
                                    <option value="2" <?= ($_POST['level'] ?? '') == '2' ? 'selected' : '' ?>>Level 2 - Kelompok</option>
                                    <option value="3" <?= ($_POST['level'] ?? '') == '3' ? 'selected' : '' ?>>Level 3 - Akun</option>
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
                                                <?= ($_POST['induk_id'] ?? '') == $induk['id'] ? 'selected' : '' ?>>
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
                                       value="<?= htmlspecialchars($_POST['kategori_akun'] ?? '') ?>"
                                       placeholder="Contoh: Aktiva Lancar, Pendapatan Operasional">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="saldo_awal" class="form-label">Saldo Awal</label>
                                <input type="number" class="form-control" id="saldo_awal" name="saldo_awal" 
                                       value="<?= htmlspecialchars($_POST['saldo_awal'] ?? '0') ?>" step="0.01">
                            </div>
                        </div>
                    </div>
                    
                    <div class="d-flex justify-content-between">
                        <a href="kode-akun-list.php" class="btn btn-secondary">
                            <i class="fas fa-arrow-left"></i> Kembali
                        </a>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Simpan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <div class="col-md-4">
        <div class="card shadow">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">Petunjuk</h6>
            </div>
            <div class="card-body">
                <h6>Struktur Kode Akun:</h6>
                <ul>
                    <li><strong>Level 1:</strong> Golongan (1 digit)</li>
                    <li><strong>Level 2:</strong> Kelompok (2 digit)</li>
                    <li><strong>Level 3:</strong> Akun (3 digit)</li>
                </ul>
                
                <h6>Contoh Kode Akun:</h6>
                <ul>
                    <li><strong>1</strong> - AKTIVA</li>
                    <li><strong>11</strong> - AKTIVA LANCAR</li>
                    <li><strong>111</strong> - KAS</li>
                </ul>
                
                <h6>Tipe Akun:</h6>
                <ul>
                    <li><strong>Asset:</strong> Aktiva/Harta</li>
                    <li><strong>Liabilitas:</strong> Kewajiban</li>
                    <li><strong>Ekuitas:</strong> Modal</li>
                    <li><strong>Pendapatan:</strong> Pendapatan</li>
                    <li><strong>Beban:</strong> Biaya</li>
                </ul>
            </div>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    // Auto-generate kode akun based on level
    $('#level').change(function() {
        var level = $(this).val();
        var indukId = $('#induk_id').val();
        
        if (level && indukId) {
            // Get kode induk
            $.ajax({
                url: 'api/get-kode-akun.php',
                type: 'GET',
                data: {id: indukId},
                success: function(response) {
                    if (response.success) {
                        var kodeInduk = response.data.kode_akun;
                        var newKode = kodeInduk + '1'; // Default tambah 1
                        $('#kode_akun').val(newKode);
                    }
                }
            });
        }
    });
});
</script>

<?php include '../templates/footer.php'; ?>