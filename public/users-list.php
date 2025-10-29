<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../app/helpers.php';

// Cek login dan role - hanya admin yang bisa akses
if (!isLoggedIn() || !hasRole(['admin'])) {
    header('Location: dashboard.php');
    exit();
}

// Judul halaman
$page_title = "Manajemen User";

// Proses hapus user
if (isset($_POST['hapus']) && isset($_POST['user_id'])) {
    $user_id = (int)$_POST['user_id'];
    
    // Cegah hapus user yang sedang login
    if ($user_id == $_SESSION['user_id']) {
        $_SESSION['error'] = "Tidak dapat menghapus user yang sedang login!";
    } else {
        try {
            $db = getDbConnection();
            
            // Cek apakah user memiliki data terkait
            $stmt = $db->prepare("SELECT COUNT(*) as total FROM anggota WHERE user_id = ?");
            $stmt->execute([$user_id]);
            $result = $stmt->fetch();
            
            if ($result['total'] > 0) {
                $_SESSION['error'] = "User ini memiliki data anggota yang terkait. Tidak dapat dihapus!";
            } else {
                // Hapus user
                $stmt = $db->prepare("DELETE FROM users WHERE id = ? AND role != 'admin'");
                $stmt->execute([$user_id]);
                
                if ($stmt->rowCount() > 0) {
                    $_SESSION['success'] = "User berhasil dihapus!";
                } else {
                    $_SESSION['error'] = "Gagal menghapus user. User admin tidak dapat dihapus!";
                }
            }
        } catch (PDOException $e) {
            $_SESSION['error'] = "Error: " . $e->getMessage();
        }
    }
    
    header('Location: users-list.php');
    exit();
}

// Proses aktif/nonaktifkan user
if (isset($_POST['toggle_status']) && isset($_POST['user_id'])) {
    $user_id = (int)$_POST['user_id'];
    
    try {
        $db = getDbConnection();
        
        // Cek user saat ini
        $stmt = $db->prepare("SELECT is_active FROM users WHERE id = ?");
        $stmt->execute([$user_id]);
        $user = $stmt->fetch();
        
        if ($user) {
            $new_status = !$user['is_active'];
            $stmt = $db->prepare("UPDATE users SET is_active = ? WHERE id = ?");
            $stmt->execute([$new_status, $user_id]);
            
            $_SESSION['success'] = "Status user berhasil di" . ($new_status ? "aktifkan" : "nonaktifkan") . "!";
        }
    } catch (PDOException $e) {
        $_SESSION['error'] = "Error: " . $e->getMessage();
    }
    
    header('Location: users-list.php');
    exit();
}

// Ambil data users
try {
    $db = getDbConnection();
    
    // Query untuk mendapatkan data users
    $query = "
        SELECT 
            u.*,
            COUNT(a.id) as jumlah_anggota
        FROM users u
        LEFT JOIN anggota a ON u.id = a.user_id
        GROUP BY u.id
        ORDER BY u.created_at DESC
    ";
    
    $stmt = $db->prepare($query);
    $stmt->execute();
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch (PDOException $e) {
    $_SESSION['error'] = "Error mengambil data: " . $e->getMessage();
    $users = [];
}

require_once __DIR__ . '/../templates/header.php';
?>

<div class="row mb-4">
    <div class="col-12">
        <div class="card shadow">
            <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                <h5 class="mb-0">
                    <i class="fas fa-users me-2"></i>Manajemen User
                </h5>
                <a href="users-tambah.php" class="btn btn-light btn-sm">
                    <i class="fas fa-plus me-1"></i>Tambah User
                </a>
            </div>
            <div class="card-body">
                <?php if (isset($_SESSION['success'])): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <?= $_SESSION['success'] ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    <?php unset($_SESSION['success']); ?>
                <?php endif; ?>
                
                <?php if (isset($_SESSION['error'])): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <?= $_SESSION['error'] ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    <?php unset($_SESSION['error']); ?>
                <?php endif; ?>
                
                <div class="table-responsive">
                    <table class="table table-striped table-hover" id="usersTable">
                        <thead class="table-light">
                            <tr>
                                <th width="50">No</th>
                                <th>Username</th>
                                <th>Email</th>
                                <th>Role</th>
                                <th>Cabang</th>
                                <th>Status</th>
                                <th>Last Login</th>
                                <th>Jml Anggota</th>
                                <th>Dibuat</th>
                                <th width="120">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($users)): ?>
                                <tr>
                                    <td colspan="10" class="text-center text-muted">
                                        <i class="fas fa-info-circle me-2"></i>Belum ada data user
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($users as $index => $user): ?>
                                    <tr>
                                        <td><?= $index + 1 ?></td>
                                        <td>
                                            <strong><?= htmlspecialchars($user['username']) ?></strong>
                                        </td>
                                        <td><?= htmlspecialchars($user['email']) ?></td>
                                        <td>
                                            <?php 
                                            $role_class = [
                                                'admin' => 'badge bg-danger',
                                                'staff' => 'badge bg-warning',
                                                'member' => 'badge bg-info'
                                            ];
                                            ?>
                                            <span class="<?= $role_class[$user['role']] ?>">
                                                <?= ucfirst($user['role']) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php if ($user['cabang']): ?>
                                                <?= htmlspecialchars($user['cabang']) ?>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($user['is_active']): ?>
                                                <span class="badge bg-success">
                                                    <i class="fas fa-check me-1"></i>Aktif
                                                </span>
                                            <?php else: ?>
                                                <span class="badge bg-secondary">
                                                    <i class="fas fa-times me-1"></i>Nonaktif
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($user['last_login']): ?>
                                                <?= formatDateTime($user['last_login']) ?>
                                            <?php else: ?>
                                                <span class="text-muted">Belum pernah</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="badge bg-primary">
                                                <?= $user['jumlah_anggota'] ?>
                                            </span>
                                        </td>
                                        <td><?= formatDateTime($user['created_at']) ?></td>
                                        <td>
                                            <div class="btn-group" role="group">
                                                <?php if ($user['id'] != $_SESSION['user_id']): ?>
                                                    <form method="POST" class="d-inline">
                                                        <input type="hidden" name="user_id" value="<?= $user['id'] ?>">
                                                        <input type="hidden" name="toggle_status" value="1">
                                                        <button type="submit" class="btn btn-sm btn-outline-warning" 
                                                                title="<?= $user['is_active'] ? 'Nonaktifkan' : 'Aktifkan' ?> User">
                                                            <i class="fas fa-<?= $user['is_active'] ? 'times' : 'check' ?>"></i>
                                                        </button>
                                                    </form>
                                                    
                                                    <?php if ($user['role'] != 'admin'): ?>
                                                        <form method="POST" class="d-inline" 
                                                              onsubmit="return confirm('Apakah Anda yakin ingin menghapus user ini?')">
                                                            <input type="hidden" name="user_id" value="<?= $user['id'] ?>">
                                                            <input type="hidden" name="hapus" value="1">
                                                            <button type="submit" class="btn btn-sm btn-outline-danger" 
                                                                    title="Hapus User">
                                                                <i class="fas fa-trash"></i>
                                                            </button>
                                                        </form>
                                                    <?php endif; ?>
                                                <?php else: ?>
                                                    <span class="text-muted small">User aktif</span>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- jQuery -->
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<!-- DataTables JS -->
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
<script>
$(document).ready(function() {
    $('#usersTable').DataTable({
        language: {
            url: "https://cdn.datatables.net/plug-ins/1.13.6/i18n/id.json"
        },
        order: [[8, 'desc']] // Urutkan berdasarkan tanggal dibuat (terbaru di atas)
    });
});
</script>

<?php require_once __DIR__ . '/../templates/footer.php'; ?>