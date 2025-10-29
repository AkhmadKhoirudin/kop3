<?php
// Test login sebagai admin
// session_start();
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../app/helpers.php';

// Hapus session jika ada
session_destroy();
// session_start();

// Simulasikan login
$_POST['username'] = 'admin';
$_POST['password'] = 'password';

// Proses login seperti di login.php
$username = sanitize($_POST['username']);
$password = $_POST['password'];

if (empty($username) || empty($password)) {
    echo "Error: Username dan password harus diisi";
    exit;
}

try {
    $db = getDbConnection();
    $stmt = $db->prepare("SELECT id, username, password, role, is_active FROM users WHERE username = ? OR email = ?");
    $stmt->execute([$username, $username]);
    $user = $stmt->fetch();

    if ($user && verifyPassword($password, $user['password'])) {
        if ($user['is_active']) {
            // Set session
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];

            // Update last login
            $stmt = $db->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
            $stmt->execute([$user['id']]);

            echo "<div class='alert alert-success'>Login berhasil! Anda login sebagai: " . $user['username'] . " (Role: " . $user['role'] . ")</div>";
            echo "<p><a href='users-list.php' class='btn btn-primary'>Test Manajemen User</a></p>";
            echo "<p><a href='dashboard.php' class='btn btn-secondary'>Ke Dashboard</a></p>";
        } else {
            echo "<div class='alert alert-danger'>Akun Anda tidak aktif.</div>";
        }
    } else {
        echo "<div class='alert alert-danger'>Username atau password salah.</div>";
    }
} catch (PDOException $e) {
    echo "<div class='alert alert-danger'>Error: " . $e->getMessage() . "</div>";
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Test Login Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <div class="container mt-5">
        <h2>Test Login Admin</h2>
        <p>Silakan klik link di atas untuk test Manajemen User.</p>
    </div>
</body>
</html>