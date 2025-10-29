<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../app/helpers.php';

$page_title = "Test Field Cabang";

try {
    $db = getDbConnection();
    
    // Cek struktur tabel users
    $stmt = $db->prepare("DESCRIBE users");
    $stmt->execute();
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Cek apakah field cabang ada
    $cabangExists = false;
    foreach ($columns as $column) {
        if ($column['Field'] === 'cabang') {
            $cabangExists = true;
            break;
        }
    }
    
} catch (PDOException $e) {
    $error = "Error: " . $e->getMessage();
}

require_once __DIR__ . '/../templates/header.php';
?>

<div class="row mb-4">
    <div class="col-12">
        <div class="card shadow">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0">
                    <i class="fas fa-database me-2"></i>Test Field Cabang di Database
                </h5>
            </div>
            <div class="card-body">
                <?php if (isset($error)): ?>
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-triangle me-2"></i><?= $error ?>
                    </div>
                <?php else: ?>
                    <div class="alert alert-<?= $cabangExists ? 'success' : 'warning' ?>">
                        <i class="fas fa-<?= $cabangExists ? 'check' : 'info-circle' ?> me-2"></i>
                        <?= $cabangExists ? 'Field cabang SUDAH ada di tabel users!' : 'Field cabang BELUM ada di tabel users.' ?>
                    </div>
                    
                    <h6>Struktur Tabel Users:</h6>
                    <table class="table table-sm table-bordered">
                        <thead class="table-light">
                            <tr>
                                <th>Field</th>
                                <th>Type</th>
                                <th>Null</th>
                                <th>Key</th>
                                <th>Default</th>
                                <th>Extra</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($columns as $column): ?>
                                <tr class="<?= $column['Field'] === 'cabang' ? 'table-success' : '' ?>">
                                    <td><strong><?= $column['Field'] ?></strong></td>
                                    <td><?= $column['Type'] ?></td>
                                    <td><?= $column['Null'] ?></td>
                                    <td><?= $column['Key'] ?></td>
                                    <td><?= $column['Default'] ?></td>
                                    <td><?= $column['Extra'] ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    
                    <?php if (!$cabangExists): ?>
                        <div class="mt-3">
                            <a href="update-database-cabang.php" class="btn btn-primary">
                                <i class="fas fa-plus me-1"></i>Tambahkan Field Cabang
                            </a>
                        </div>
                    <?php else: ?>
                        <div class="mt-3">
                            <a href="users-tambah.php" class="btn btn-success">
                                <i class="fas fa-user-plus me-1"></i>Test Form Tambah User
                            </a>
                            <a href="users-list.php" class="btn btn-info">
                                <i class="fas fa-list me-1"></i>Lihat Daftar User
                            </a>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../templates/footer.php'; ?>