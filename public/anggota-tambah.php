<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../app/helpers.php';

// session_start();
requireLogin();

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validasi CSRF token
    if (!validateCsrfToken($_POST['csrf_token'])) {
        $error = 'Token keamanan tidak valid';
    } else {
        // Ambil dan sanitasi data
        $data = [
            'nomor_anggota' => sanitize($_POST['nomor_anggota']),
            'nama_lengkap' => sanitize($_POST['nama_lengkap']),
            'nik' => sanitize($_POST['nik']),
            'tempat_lahir' => sanitize($_POST['tempat_lahir']),
            'tanggal_lahir' => $_POST['tanggal_lahir'],
            'jenis_kelamin' => $_POST['jenis_kelamin'],
            'alamat' => sanitize($_POST['alamat']),
            'rt' => sanitize($_POST['rt']),
            'rw' => sanitize($_POST['rw']),
            'kelurahan' => sanitize($_POST['kelurahan']),
            'kecamatan' => sanitize($_POST['kecamatan']),
            'kota' => sanitize($_POST['kota']),
            'provinsi' => sanitize($_POST['provinsi']),
            'kode_pos' => sanitize($_POST['kode_pos']),
            'telepon' => sanitize($_POST['telepon']),
            'email' => sanitizeEmail($_POST['email']),
            'pekerjaan' => sanitize($_POST['pekerjaan']),
            'status_perkawinan' => $_POST['status_perkawinan'],
            'nama_pasangan' => sanitize($_POST['nama_pasangan']),
            'jumlah_anak' => (int)$_POST['jumlah_anak'],
            'nama_ibu_kandung' => sanitize($_POST['nama_ibu_kandung']),
            'simpanan_pokok' => (float)$_POST['simpanan_pokok'],
            'simpanan_wajib_standar' => (float)$_POST['simpanan_wajib_standar'],
            'tanggal_masuk' => $_POST['tanggal_masuk'],
            'status_anggota' => $_POST['status_anggota'],
            'user_id' => $_SESSION['user_id']
        ];

        // Validasi data
        if (empty($data['nomor_anggota']) || empty($data['nama_lengkap']) || empty($data['nik'])) {
            $error = 'Nomor anggota, nama lengkap, dan NIK harus diisi';
        } elseif (!isValidNik($data['nik'])) {
            $error = 'NIK harus 16 digit angka';
        } elseif (!empty($data['email']) && !isValidEmail($data['email'])) {
            $error = 'Format email tidak valid';
        } elseif (!empty($data['telepon']) && !isValidPhone($data['telepon'])) {
            $error = 'Format nomor telepon tidak valid';
        } else {
            try {
                $db = getDbConnection();
                
                // Cek nomor anggota sudah ada
                $stmt = $db->prepare("SELECT id FROM anggota WHERE nomor_anggota = ?");
                $stmt->execute([$data['nomor_anggota']]);
                if ($stmt->fetch()) {
                    $error = 'Nomor anggota sudah terdaftar';
                } else {
                    // Cek NIK sudah ada
                    $stmt = $db->prepare("SELECT id FROM anggota WHERE nik = ?");
                    $stmt->execute([$data['nik']]);
                    if ($stmt->fetch()) {
                        $error = 'NIK sudah terdaftar';
                    } else {
                        // Insert data anggota
                        $query = "
                            INSERT INTO anggota (
                                nomor_anggota, nama_lengkap, nik, tempat_lahir, tanggal_lahir, jenis_kelamin,
                                alamat, rt, rw, kelurahan, kecamatan, kota, provinsi, kode_pos,
                                telepon, email, pekerjaan, status_perkawinan, nama_pasangan, jumlah_anak,
                                nama_ibu_kandung, simpanan_pokok, simpanan_wajib_standar, tanggal_masuk,
                                status_anggota, user_id
                            ) VALUES (
                                :nomor_anggota, :nama_lengkap, :nik, :tempat_lahir, :tanggal_lahir, :jenis_kelamin,
                                :alamat, :rt, :rw, :kelurahan, :kecamatan, :kota, :provinsi, :kode_pos,
                                :telepon, :email, :pekerjaan, :status_perkawinan, :nama_pasangan, :jumlah_anak,
                                :nama_ibu_kandung, :simpanan_pokok, :simpanan_wajib_standar, :tanggal_masuk,
                                :status_anggota, :user_id
                            )
                        ";
                        $stmt = $db->prepare($query);
                        $stmt->execute($data);
                        
                        $success = 'Data anggota berhasil ditambahkan';
                        setAlert('success', $success);
                        header('Location: anggota-list.php');
                        exit;
                    }
                }
            } catch (PDOException $e) {
                $error = 'Terjadi kesalahan database: ' . $e->getMessage();
            }
        }
    }
}

// Generate nomor anggota otomatis
try {
    $db = getDbConnection();
    $stmt = $db->query("SELECT MAX(CAST(SUBSTRING(nomor_anggota, 4) AS UNSIGNED)) as max_num FROM anggota WHERE nomor_anggota LIKE 'PMA%'");
    $result = $stmt->fetch();
    $nextNumber = ($result['max_num'] ?? 0) + 1;
    $nomor_anggota_auto = 'PMA' . str_pad($nextNumber, 6, '0', STR_PAD_LEFT);
} catch (PDOException $e) {
    $nomor_anggota_auto = 'PMA000001';
}

$csrf_token = generateCsrfToken();
$page_title = 'Tambah Anggota';
include __DIR__ . '/../templates/header.php';
?>

<div class="container-fluid">
    <!-- Page Heading -->
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">Tambah Anggota</h1>
        <a href="anggota-list.php" class="btn btn-secondary">
            <i class="fas fa-arrow-left"></i> Kembali
        </a>
    </div>

    <?php if ($error): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <i class="fas fa-exclamation-triangle me-2"></i><?= $error ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <!-- Form Anggota -->
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">Formulir Data Anggota</h6>
        </div>
        <div class="card-body">
            <form method="POST" id="anggotaForm">
                <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                
                <div class="row">
                    <div class="col-md-6">
                        <h5 class="text-primary mb-3">Data Pribadi</h5>
                        
                        <div class="mb-3">
                            <label for="nomor_anggota" class="form-label">Nomor Anggota <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="nomor_anggota" name="nomor_anggota" 
                                   value="<?= $nomor_anggota_auto ?>" required readonly>
                        </div>
                        
                        <div class="mb-3">
                            <label for="nama_lengkap" class="form-label">Nama Lengkap <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="nama_lengkap" name="nama_lengkap" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="nik" class="form-label">NIK <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="nik" name="nik" maxlength="16" pattern="[0-9]{16}" required>
                            <small class="form-text text-muted">16 digit nomor KTP</small>
                        </div>
                        
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="tempat_lahir" class="form-label">Tempat Lahir</label>
                                <input type="text" class="form-control" id="tempat_lahir" name="tempat_lahir">
                            </div>
                            <div class="col-md-6">
                                <label for="tanggal_lahir" class="form-label">Tanggal Lahir</label>
                                <input type="date" class="form-control" id="tanggal_lahir" name="tanggal_lahir">
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="jenis_kelamin" class="form-label">Jenis Kelamin</label>
                            <select class="form-control" id="jenis_kelamin" name="jenis_kelamin">
                                <option value="">Pilih Jenis Kelamin</option>
                                <option value="L">Laki-laki</option>
                                <option value="P">Perempuan</option>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label for="telepon" class="form-label">Telepon</label>
                            <input type="tel" class="form-control" id="telepon" name="telepon" pattern="[0-9]{10,15}">
                        </div>
                        
                        <div class="mb-3">
                            <label for="email" class="form-label">Email</label>
                            <input type="email" class="form-control" id="email" name="email">
                        </div>
                        
                        <div class="mb-3">
                            <label for="pekerjaan" class="form-label">Pekerjaan</label>
                            <input type="text" class="form-control" id="pekerjaan" name="pekerjaan">
                        </div>
                        
                        <div class="mb-3">
                            <label for="status_perkawinan" class="form-label">Status Perkawinan</label>
                            <select class="form-control" id="status_perkawinan" name="status_perkawinan">
                                <option value="">Pilih Status</option>
                                <option value="Belum Menikah">Belum Menikah</option>
                                <option value="Menikah">Menikah</option>
                                <option value="Janda">Janda</option>
                                <option value="Duda">Duda</option>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label for="nama_pasangan" class="form-label">Nama Pasangan</label>
                            <input type="text" class="form-control" id="nama_pasangan" name="nama_pasangan">
                        </div>
                        
                        <div class="mb-3">
                            <label for="jumlah_anak" class="form-label">Jumlah Anak</label>
                            <input type="number" class="form-control" id="jumlah_anak" name="jumlah_anak" min="0" value="0">
                        </div>
                        
                        <div class="mb-3">
                            <label for="nama_ibu_kandung" class="form-label">Nama Ibu Kandung</label>
                            <input type="text" class="form-control" id="nama_ibu_kandung" name="nama_ibu_kandung">
                        </div>
                    </div>
                    
                    <div class="col-md-6">
                        <h5 class="text-primary mb-3">Alamat</h5>
                        
                        <div class="mb-3">
                            <label for="alamat" class="form-label">Alamat Lengkap</label>
                            <textarea class="form-control" id="alamat" name="alamat" rows="3"></textarea>
                        </div>
                        
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="rt" class="form-label">RT</label>
                                <input type="text" class="form-control" id="rt" name="rt">
                            </div>
                            <div class="col-md-6">
                                <label for="rw" class="form-label">RW</label>
                                <input type="text" class="form-control" id="rw" name="rw">
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="kelurahan" class="form-label">Kelurahan/Desa</label>
                            <input type="text" class="form-control" id="kelurahan" name="kelurahan">
                        </div>
                        
                        <div class="mb-3">
                            <label for="kecamatan" class="form-label">Kecamatan</label>
                            <input type="text" class="form-control" id="kecamatan" name="kecamatan">
                        </div>
                        
                        <div class="mb-3">
                            <label for="kota" class="form-label">Kota/Kabupaten</label>
                            <input type="text" class="form-control" id="kota" name="kota">
                        </div>
                        
                        <div class="mb-3">
                            <label for="provinsi" class="form-label">Provinsi</label>
                            <input type="text" class="form-control" id="provinsi" name="provinsi">
                        </div>
                        
                        <div class="mb-3">
                            <label for="kode_pos" class="form-label">Kode Pos</label>
                            <input type="text" class="form-control" id="kode_pos" name="kode_pos">
                        </div>
                        
                        <h5 class="text-primary mb-3 mt-4">Data Keanggotaan</h5>
                        
                        <div class="mb-3">
                            <label for="simpanan_pokok" class="form-label">Simpanan Pokok <span class="text-danger">*</span></label>
                            <input type="number" class="form-control" id="simpanan_pokok" name="simpanan_pokok" 
                                   value="100000" min="0" step="1000" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="simpanan_wajib_standar" class="form-label">Simpanan Wajib Standar</label>
                            <input type="number" class="form-control" id="simpanan_wajib_standar" name="simpanan_wajib_standar" 
                                   value="50000" min="0" step="1000">
                        </div>
                        
                        <div class="mb-3">
                            <label for="tanggal_masuk" class="form-label">Tanggal Masuk <span class="text-danger">*</span></label>
                            <input type="date" class="form-control" id="tanggal_masuk" name="tanggal_masuk" 
                                   value="<?= date('Y-m-d') ?>" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="status_anggota" class="form-label">Status Anggota</label>
                            <select class="form-control" id="status_anggota" name="status_anggota">
                                <option value="Aktif">Aktif</option>
                                <option value="Tidak Aktif">Tidak Aktif</option>
                                <option value="Keluar">Keluar</option>
                            </select>
                        </div>
                    </div>
                </div>
                
                <div class="row mt-4">
                    <div class="col-md-12">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Simpan
                        </button>
                        <a href="anggota-list.php" class="btn btn-secondary">
                            <i class="fas fa-times"></i> Batal
                        </a>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../templates/footer.php'; ?>

<script>
$(document).ready(function() {
    // Validasi NIK
    $('#nik').on('input', function() {
        this.value = this.value.replace(/[^0-9]/g, '');
        if (this.value.length > 16) {
            this.value = this.value.substring(0, 16);
        }
    });

    // Validasi telepon
    $('#telepon').on('input', function() {
        this.value = this.value.replace(/[^0-9]/g, '');
    });

    // Validasi form
    $('#anggotaForm').on('submit', function(e) {
        var nik = $('#nik').val();
        var telepon = $('#telepon').val();
        var email = $('#email').val();
        
        if (nik.length !== 16) {
            e.preventDefault();
            alert('NIK harus 16 digit');
            return false;
        }
        
        if (telepon && (telepon.length < 10 || telepon.length > 15)) {
            e.preventDefault();
            alert('Nomor telepon harus 10-15 digit');
            return false;
        }
        
        if (email && !validateEmail(email)) {
            e.preventDefault();
            alert('Format email tidak valid');
            return false;
        }
    });
});
</script>