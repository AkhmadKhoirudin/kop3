<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../app/helpers.php';

// session_start();
requireLogin();

$title = 'Detail Anggota';
require_once __DIR__ . '/../templates/header.php';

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
?>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card shadow-sm">
                <div class="card-header bg-info text-white">
                    <h5 class="mb-0">
                        <i class="fas fa-user me-2"></i>Detail Data Anggota
                    </h5>
                </div>
                <div class="card-body">
                    <?php if (isset($error)): ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <i class="fas fa-exclamation-triangle me-2"></i><?= $error ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <table class="table table-borderless">
                                <tr>
                                    <th width="30%">Nomor Anggota</th>
                                    <td><?= htmlspecialchars($anggota['nomor_anggota']) ?></td>
                                </tr>
                                <tr>
                                    <th>Nama Lengkap</th>
                                    <td><?= htmlspecialchars($anggota['nama_lengkap']) ?></td>
                                </tr>
                                <tr>
                                    <th>NIK</th>
                                    <td><?= htmlspecialchars($anggota['nik']) ?></td>
                                </tr>
                                <tr>
                                    <th>Jenis Kelamin</th>
                                    <td><?= $anggota['jenis_kelamin'] === 'L' ? 'Laki-laki' : 'Perempuan' ?></td>
                                </tr>
                                <tr>
                                    <th>Tempat/Tanggal Lahir</th>
                                    <td><?= htmlspecialchars($anggota['tempat_lahir'] ?? '') ?>, <?= formatDate($anggota['tanggal_lahir']) ?></td>
                                </tr>
                                <tr>
                                    <th>Alamat</th>
                                    <td><?= htmlspecialchars($anggota['alamat']) ?></td>
                                </tr>
                                <tr>
                                    <th>RT/RW</th>
                                    <td><?= htmlspecialchars($anggota['rt'] ?? '') ?>/<?= htmlspecialchars($anggota['rw'] ?? '') ?></td>
                                </tr>
                            </table>
                        </div>
                        <div class="col-md-6">
                            <table class="table table-borderless">
                                <tr>
                                    <th width="30%">Kelurahan</th>
                                    <td><?= htmlspecialchars($anggota['kelurahan'] ?? '') ?></td>
                                </tr>
                                <tr>
                                    <th>Kecamatan</th>
                                    <td><?= htmlspecialchars($anggota['kecamatan'] ?? '') ?></td>
                                </tr>
                                <tr>
                                    <th>Kota/Kabupaten</th>
                                    <td><?= htmlspecialchars($anggota['kota'] ?? '') ?></td>
                                </tr>
                                <tr>
                                    <th>Provinsi</th>
                                    <td><?= htmlspecialchars($anggota['provinsi'] ?? '') ?></td>
                                </tr>
                                <tr>
                                    <th>Kode Pos</th>
                                    <td><?= htmlspecialchars($anggota['kode_pos'] ?? '') ?></td>
                                </tr>
                                <tr>
                                    <th>Telepon</th>
                                    <td><?= htmlspecialchars($anggota['telepon']) ?></td>
                                </tr>
                                <tr>
                                    <th>Email</th>
                                    <td><?= htmlspecialchars($anggota['email']) ?></td>
                                </tr>
                            </table>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <table class="table table-borderless">
                                <tr>
                                    <th width="30%">Pekerjaan</th>
                                    <td><?= htmlspecialchars($anggota['pekerjaan']) ?></td>
                                </tr>
                                <tr>
                                    <th>Status Perkawinan</th>
                                    <td><?= htmlspecialchars($anggota['status_perkawinan']) ?></td>
                                </tr>
                                <tr>
                                    <th>Nama Pasangan</th>
                                    <td><?= htmlspecialchars($anggota['nama_pasangan']) ?></td>
                                </tr>
                                <tr>
                                    <th>Jumlah Anak</th>
                                    <td><?= $anggota['jumlah_anak'] ?></td>
                                </tr>
                                <tr>
                                    <th>Nama Ibu Kandung</th>
                                    <td><?= htmlspecialchars($anggota['nama_ibu_kandung']) ?></td>
                                </tr>
                            </table>
                        </div>
                        <div class="col-md-6">
                            <table class="table table-borderless">
                                <tr>
                                    <th width="30%">Tanggal Masuk</th>
                                    <td><?= formatDate($anggota['tanggal_masuk']) ?></td>
                                </tr>
                                <tr>
                                    <th>Status Anggota</th>
                                    <td>
                                        <span class="badge bg-<?= $anggota['status_anggota'] === 'Aktif' ? 'success' : ($anggota['status_anggota'] === 'Tidak Aktif' ? 'warning' : 'danger') ?>">
                                            <?= $anggota['status_anggota'] ?>
                                        </span>
                                    </td>
                                </tr>
                                <tr>
                                    <th>Simpanan Pokok</th>
                                    <td>Rp <?= number_format($anggota['simpanan_pokok'], 0, ',', '.') ?></td>
                                </tr>
                                <tr>
                                    <th>Simpanan Wajib Standar</th>
                                    <td>Rp <?= number_format($anggota['simpanan_wajib_standar'], 0, ',', '.') ?></td>
                                </tr>
                                <tr>
                                    <th>Tanggal Registrasi</th>
                                    <td><?= formatDateTime($anggota['created_at']) ?></td>
                                </tr>
                            </table>
                        </div>
                    </div>
                    
                    <div class="d-flex justify-content-end mt-4">
                        <a href="anggota-list.php" class="btn btn-secondary me-2">
                            <i class="fas fa-arrow-left"></i> Kembali
                        </a>
                        <a href="anggota-edit.php?id=<?= $anggota['id'] ?>" class="btn btn-warning">
                            <i class="fas fa-edit"></i> Edit Data
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<?php require_once __DIR__ . '/../templates/footer.php'; ?>