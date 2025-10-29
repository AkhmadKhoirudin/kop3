<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../app/helpers.php';

// session_start();
requireLogin();

// Cek role
if (!hasRole(['admin', 'staff'])) {
    header('Location: dashboard.php');
    exit;
}

// Ambil ID anggota
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($id <= 0) {
    header('Location: anggota-list.php');
    exit;
}

// Ambil data anggota
try {
    $db = getDbConnection();
    $stmt = $db->prepare("SELECT * FROM anggota WHERE id = ?");
    $stmt->execute([$id]);
    $anggota = $stmt->fetch();
    
    if (!$anggota) {
        header('Location: anggota-list.php');
        exit;
    }
} catch (PDOException $e) {
    $error = "Gagal mengambil data anggota: " . $e->getMessage();
}

// Proses form jika ada submit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validasi CSRF token
    if (!validateCsrfToken($_POST['csrf_token'])) {
        $error = 'Token keamanan tidak valid';
    } else {
        // Ambil data dari form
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
            'jumlah_anak' => intval($_POST['jumlah_anak']),
            'nama_ibu_kandung' => sanitize($_POST['nama_ibu_kandung']),
            'status_anggota' => $_POST['status_anggota'],
            'updated_at' => date('Y-m-d H:i:s')
        ];

        // Validasi data
        if (empty($data['nomor_anggota']) || empty($data['nama_lengkap']) || empty($data['nik'])) {
            $error = 'Nomor anggota, nama lengkap, dan NIK harus diisi';
        } elseif (!isValidNik($data['nik'])) {
            $error = 'NIK harus 16 digit angka';
        } elseif (!empty($data['email']) && !isValidEmail($data['email'])) {
            $error = 'Format email tidak valid';
        } elseif (!empty($data['telepon']) && !isValidPhone($data['telepon'])) {
            $error = 'Nomor telepon harus 10-15 digit angka';
        } else {
            try {
                // Update data anggota
                $updateQuery = "UPDATE anggota SET
                    nomor_anggota = ?, nama_lengkap = ?, nik = ?, tempat_lahir = ?,
                    tanggal_lahir = ?, jenis_kelamin = ?, alamat = ?, rt = ?, rw = ?,
                    kelurahan = ?, kecamatan = ?, kota = ?, provinsi = ?, kode_pos = ?,
                    telepon = ?, email = ?, pekerjaan = ?, status_perkawinan = ?,
                    nama_pasangan = ?, jumlah_anak = ?, nama_ibu_kandung = ?,
                    status_anggota = ?, updated_at = ?
                    WHERE id = ?";
                
                $stmt = $db->prepare($updateQuery);
                $params = array_values($data);
                $params[] = $id;
                
                if ($stmt->execute($params)) {
                    setAlert('success', 'Data anggota berhasil diperbarui');
                    header('Location: anggota-list.php');
                    exit;
                } else {
                    $error = 'Gagal memperbarui data anggota';
                }
            } catch (PDOException $e) {
                $error = 'Error: ' . $e->getMessage();
            }
        }
    }
}

$csrf_token = generateCsrfToken();

$title = 'Edit Anggota';
require_once __DIR__ . '/../templates/header.php';

// Proses form jika ada submit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validasi CSRF token
    if (!validateCsrfToken($_POST['csrf_token'])) {
        $error = 'Token keamanan tidak valid';
    } else {
        // Ambil data dari form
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
            'jumlah_anak' => intval($_POST['jumlah_anak']),
            'nama_ibu_kandung' => sanitize($_POST['nama_ibu_kandung']),
            'status_anggota' => $_POST['status_anggota'],
            'updated_at' => date('Y-m-d H:i:s')
        ];

        // Validasi data
        if (empty($data['nomor_anggota']) || empty($data['nama_lengkap']) || empty($data['nik'])) {
            $error = 'Nomor anggota, nama lengkap, dan NIK harus diisi';
        } elseif (!isValidNik($data['nik'])) {
            $error = 'NIK harus 16 digit angka';
        } elseif (!empty($data['email']) && !isValidEmail($data['email'])) {
            $error = 'Format email tidak valid';
        } elseif (!empty($data['telepon']) && !isValidPhone($data['telepon'])) {
            $error = 'Nomor telepon harus 10-15 digit angka';
        } else {
            try {
                // Update data anggota
                $updateQuery = "UPDATE anggota SET 
                    nomor_anggota = ?, nama_lengkap = ?, nik = ?, tempat_lahir = ?, 
                    tanggal_lahir = ?, jenis_kelamin = ?, alamat = ?, rt = ?, rw = ?, 
                    kelurahan = ?, kecamatan = ?, kota = ?, provinsi = ?, kode_pos = ?, 
                    telepon = ?, email = ?, pekerjaan = ?, status_perkawinan = ?, 
                    nama_pasangan = ?, jumlah_anak = ?, nama_ibu_kandung = ?, 
                    status_anggota = ?, updated_at = ?
                    WHERE id = ?";
                
                $stmt = $db->prepare($updateQuery);
                $params = array_values($data);
                $params[] = $id;
                
                if ($stmt->execute($params)) {
                    setAlert('success', 'Data anggota berhasil diperbarui');
                    header('Location: anggota-list.php');
                    exit;
                } else {
                    $error = 'Gagal memperbarui data anggota';
                }
            } catch (PDOException $e) {
                $error = 'Error: ' . $e->getMessage();
            }
        }
    }
}

$csrf_token = generateCsrfToken();
?>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card shadow-sm">
                <div class="card-header bg-warning text-white">
                    <h5 class="mb-0">
                        <i class="fas fa-edit me-2"></i>Edit Data Anggota
                    </h5>
                </div>
                <div class="card-body">
                    <?php if (isset($error)): ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <i class="fas fa-exclamation-triangle me-2"></i><?= $error ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>
                    
                    <form method="POST" id="formEditAnggota">
                        <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="nomor_anggota" class="form-label">Nomor Anggota</label>
                                    <input type="text" class="form-control" id="nomor_anggota" name="nomor_anggota" 
                                           value="<?= htmlspecialchars($anggota['nomor_anggota']) ?>" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="nama_lengkap" class="form-label">Nama Lengkap</label>
                                    <input type="text" class="form-control" id="nama_lengkap" name="nama_lengkap" 
                                           value="<?= htmlspecialchars($anggota['nama_lengkap']) ?>" required>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="nik" class="form-label">NIK</label>
                                    <input type="text" class="form-control" id="nik" name="nik" 
                                           value="<?= htmlspecialchars($anggota['nik']) ?>" required maxlength="16">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="jenis_kelamin" class="form-label">Jenis Kelamin</label>
                                    <select class="form-control" id="jenis_kelamin" name="jenis_kelamin" required>
                                        <option value="">Pilih Jenis Kelamin</option>
                                        <option value="L" <?= $anggota['jenis_kelamin'] === 'L' ? 'selected' : '' ?>>Laki-laki</option>
                                        <option value="P" <?= $anggota['jenis_kelamin'] === 'P' ? 'selected' : '' ?>>Perempuan</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="tempat_lahir" class="form-label">Tempat Lahir</label>
                                    <input type="text" class="form-control" id="tempat_lahir" name="tempat_lahir" 
                                           value="<?= htmlspecialchars($anggota['tempat_lahir']) ?>">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="tanggal_lahir" class="form-label">Tanggal Lahir</label>
                                    <input type="date" class="form-control" id="tanggal_lahir" name="tanggal_lahir" 
                                           value="<?= $anggota['tanggal_lahir'] ?>">
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="alamat" class="form-label">Alamat</label>
                            <textarea class="form-control" id="alamat" name="alamat" rows="2"><?= htmlspecialchars($anggota['alamat']) ?></textarea>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-3">
                                <div class="mb-3">
                                    <label for="rt" class="form-label">RT</label>
                                    <input type="text" class="form-control" id="rt" name="rt" 
                                           value="<?= htmlspecialchars($anggota['rt']) ?>">
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="mb-3">
                                    <label for="rw" class="form-label">RW</label>
                                    <input type="text" class="form-control" id="rw" name="rw" 
                                           value="<?= htmlspecialchars($anggota['rw']) ?>">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="kelurahan" class="form-label">Kelurahan</label>
                                    <input type="text" class="form-control" id="kelurahan" name="kelurahan" 
                                           value="<?= htmlspecialchars($anggota['kelurahan']) ?>">
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="kecamatan" class="form-label">Kecamatan</label>
                                    <input type="text" class="form-control" id="kecamatan" name="kecamatan" 
                                           value="<?= htmlspecialchars($anggota['kecamatan']) ?>">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="kota" class="form-label">Kota/Kabupaten</label>
                                    <input type="text" class="form-control" id="kota" name="kota" 
                                           value="<?= htmlspecialchars($anggota['kota']) ?>">
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="provinsi" class="form-label">Provinsi</label>
                                    <input type="text" class="form-control" id="provinsi" name="provinsi" 
                                           value="<?= htmlspecialchars($anggota['provinsi']) ?>">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="kode_pos" class="form-label">Kode Pos</label>
                                    <input type="text" class="form-control" id="kode_pos" name="kode_pos" 
                                           value="<?= htmlspecialchars($anggota['kode_pos']) ?>">
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="telepon" class="form-label">Telepon</label>
                                    <input type="text" class="form-control" id="telepon" name="telepon" 
                                           value="<?= htmlspecialchars($anggota['telepon']) ?>">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="email" class="form-label">Email</label>
                                    <input type="email" class="form-control" id="email" name="email" 
                                           value="<?= htmlspecialchars($anggota['email']) ?>">
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="pekerjaan" class="form-label">Pekerjaan</label>
                                    <input type="text" class="form-control" id="pekerjaan" name="pekerjaan" 
                                           value="<?= htmlspecialchars($anggota['pekerjaan']) ?>">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="status_perkawinan" class="form-label">Status Perkawinan</label>
                                    <select class="form-control" id="status_perkawinan" name="status_perkawinan">
                                        <option value="">Pilih Status</option>
                                        <option value="Belum Menikah" <?= $anggota['status_perkawinan'] === 'Belum Menikah' ? 'selected' : '' ?>>Belum Menikah</option>
                                        <option value="Menikah" <?= $anggota['status_perkawinan'] === 'Menikah' ? 'selected' : '' ?>>Menikah</option>
                                        <option value="Janda" <?= $anggota['status_perkawinan'] === 'Janda' ? 'selected' : '' ?>>Janda</option>
                                        <option value="Duda" <?= $anggota['status_perkawinan'] === 'Duda' ? 'selected' : '' ?>>Duda</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="nama_pasangan" class="form-label">Nama Pasangan</label>
                                    <input type="text" class="form-control" id="nama_pasangan" name="nama_pasangan" 
                                           value="<?= htmlspecialchars($anggota['nama_pasangan']) ?>">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="jumlah_anak" class="form-label">Jumlah Anak</label>
                                    <input type="number" class="form-control" id="jumlah_anak" name="jumlah_anak" 
                                           value="<?= $anggota['jumlah_anak'] ?>" min="0">
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="nama_ibu_kandung" class="form-label">Nama Ibu Kandung</label>
                            <input type="text" class="form-control" id="nama_ibu_kandung" name="nama_ibu_kandung" 
                                   value="<?= htmlspecialchars($anggota['nama_ibu_kandung']) ?>">
                        </div>
                        
                        <div class="mb-3">
                            <label for="status_anggota" class="form-label">Status Anggota</label>
                            <select class="form-control" id="status_anggota" name="status_anggota" required>
                                <option value="Aktif" <?= $anggota['status_anggota'] === 'Aktif' ? 'selected' : '' ?>>Aktif</option>
                                <option value="Tidak Aktif" <?= $anggota['status_anggota'] === 'Tidak Aktif' ? 'selected' : '' ?>>Tidak Aktif</option>
                                <option value="Keluar" <?= $anggota['status_anggota'] === 'Keluar' ? 'selected' : '' ?>>Keluar</option>
                            </select>
                        </div>
                        
                        <div class="d-flex justify-content-end">
                            <a href="anggota-list.php" class="btn btn-secondary me-2">
                                <i class="fas fa-arrow-left"></i> Kembali
                            </a>
                            <button type="submit" class="btn btn-warning">
                                <i class="fas fa-save"></i> Update Data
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
// Validasi form sebelum submit
document.getElementById('formEditAnggota').addEventListener('submit', function(e) {
    const nik = document.getElementById('nik').value;
    const telepon = document.getElementById('telepon').value;
    const email = document.getElementById('email').value;
    
    if (nik && !/^[0-9]{16}$/.test(nik)) {
        e.preventDefault();
        alert('NIK harus 16 digit angka');
        return false;
    }
    
    if (telepon && !/^[0-9]{10,15}$/.test(telepon)) {
        e.preventDefault();
        alert('Nomor telepon harus 10-15 digit angka');
        return false;
    }
    
    if (email && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
        e.preventDefault();
        alert('Format email tidak valid');
        return false;
    }
});
</script>

<?php require_once __DIR__ . '/../templates/footer.php'; ?>