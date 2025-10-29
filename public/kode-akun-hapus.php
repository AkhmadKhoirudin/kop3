<?php
require_once '../config/config.php';
require_once '../app/helpers.php';

// session_start();
requireLogin();

// Cek role - hanya admin yang bisa hapus
if (!hasRole(['admin'])) {
    $_SESSION['error'] = "Anda tidak memiliki izin untuk menghapus kode akun!";
    header('Location: kode-akun-list.php');
    exit;
}

// Get ID from URL
$id = isset($_GET['id']) ? $_GET['id'] : 0;

// Check if akun exists and is not used
$akun = fetchSingle("SELECT * FROM kode_akun WHERE id = ?", [$id]);
if (!$akun) {
    $_SESSION['error'] = "Kode akun tidak ditemukan!";
    header('Location: kode-akun-list.php');
    exit;
}

// Check if akun is used in jurnal
$used_in_jurnal = fetchSingle("SELECT COUNT(*) as count FROM jurnal_detail WHERE kode_akun_id = ?", [$id]);
if ($used_in_jurnal && $used_in_jurnal['count'] > 0) {
    $_SESSION['error'] = "Kode akun tidak dapat dihapus karena sudah digunakan dalam jurnal!";
    header('Location: kode-akun-list.php');
    exit;
}

// Check if akun has child accounts
$has_children = fetchSingle("SELECT COUNT(*) as count FROM kode_akun WHERE induk_id = ?", [$id]);
if ($has_children && $has_children['count'] > 0) {
    $_SESSION['error'] = "Kode akun tidak dapat dihapus karena memiliki akun anak!";
    header('Location: kode-akun-list.php');
    exit;
}

// Delete the akun
$success = executeQuery("DELETE FROM kode_akun WHERE id = ?", [$id]);

if ($success) {
    $_SESSION['success'] = "Kode akun berhasil dihapus!";
} else {
    $_SESSION['error'] = "Gagal menghapus kode akun!";
}

header('Location: kode-akun-list.php');
exit;