<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../app/helpers.php';

// Cek login dan role - hanya admin yang bisa akses
if (!isLoggedIn() || !hasRole(['admin'])) {
    header('Location: dashboard.php');
    exit();
}

$page_title = "Update Database - Tambah Field Cabang";

try {
    $db = getDbConnection();
    
    // Cek apakah field cabang sudah ada
    $stmt = $db->prepare("SHOW COLUMNS FROM users LIKE 'cabang'");
    $stmt->execute();
    $fieldExists = $stmt->fetch();
    
    if ($fieldExists) {
        $message = "Field 'cabang' sudah ada di tabel users.";
        $message_type = "info";
    } else {
        // Tambahkan field cabang
        $sql = "ALTER TABLE users ADD COLUMN cabang VARCHAR(100) NULL AFTER role";
        $db->exec($sql);
        
        // Tambahkan index
        $sql = "ALTER TABLE users ADD INDEX idx_cabang (cabang)";
        $db->exec($sql);
        
        $message = "Field 'cabang' berhasil ditambahkan ke tabel users.";
        $message_type = "success";
    }
    
} catch (PDOException $e) {
    $message = "Error: " . $e->getMessage();
    $message_type = "danger";
}

require_once __DIR__ . '/../templates/header.php';
?>

<div class="row mb-4">
    <div class="col-12">
        <div class="card shadow">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0">
                    <i class="fas fa-database me-2"></i>Update Database - Field Cabang
                </h5>
            </div>
            <div class="card-body">
                <div class="alert alert-<?= $message_type ?> alert-dismissible fade show" role="alert">
                    <i class="fas fa-<?= $message_type === 'success' ? 'check' : ($message_type === 'info' ? 'info-circle' : 'exclamation-triangle') ?> me-2"></i>
                    <?= $message ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                
                <div class="d-flex justify-content-between">
                    <a href="users-tambah.php" class="btn btn-primary">
                        <i class="fas fa-arrow-left me-1"></i>Kembali ke Tambah User
                    </a>
                    <a href="users-list.php" class="btn btn-secondary">
                        <i class="fas fa-list me-1"></i>Lihat Daftar User
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../templates/footer.php'; ?>