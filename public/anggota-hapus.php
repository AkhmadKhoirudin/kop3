<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../app/helpers.php';

// session_start();

// Cek login dan role
if (!isLoggedIn() || !hasRole(['admin', 'staff'])) {
    header('Location: login.php');
    exit;
}

// Ambil ID anggota
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($id <= 0) {
    header('Location: anggota-list.php');
    exit;
}

try {
    $db = getDbConnection();
    
    // Ambil data anggota untuk konfirmasi
    $stmt = $db->prepare("SELECT nomor_anggota, nama_lengkap FROM anggota WHERE id = ?");
    $stmt->execute([$id]);
    $anggota = $stmt->fetch();
    
    if (!$anggota) {
        setAlert('error', 'Data anggota tidak ditemukan');
        header('Location: anggota-list.php');
        exit;
    }
    
    // Cek apakah anggota masih memiliki rekening aktif
    $stmt = $db->prepare("SELECT COUNT(*) FROM rekening_simpanan WHERE anggota_id = ? AND status_rekening = 'Aktif'");
    $stmt->execute([$id]);
    $rekeningAktif = $stmt->fetchColumn();
    
    if ($rekeningAktif > 0) {
        setAlert('error', 'Anggota masih memiliki rekening aktif. Silakan tutup semua rekening terlebih dahulu.');
        header('Location: anggota-list.php');
        exit;
    }
    
    // Cek apakah anggota masih memiliki pembiayaan aktif
    $stmt = $db->prepare("SELECT COUNT(*) FROM pembiayaan WHERE anggota_id = ? AND status_pembiayaan = 'Aktif'");
    $stmt->execute([$id]);
    $pembiayaanAktif = $stmt->fetchColumn();
    
    if ($pembiayaanAktif > 0) {
        setAlert('error', 'Anggota masih memiliki pembiayaan aktif. Silakan selesaikan semua pembiayaan terlebih dahulu.');
        header('Location: anggota-list.php');
        exit;
    }
    
    // Hapus data anggota
    $stmt = $db->prepare("DELETE FROM anggota WHERE id = ?");
    if ($stmt->execute([$id])) {
        setAlert('success', 'Data anggota berhasil dihapus');
    } else {
        setAlert('error', 'Gagal menghapus data anggota');
    }
    
} catch (PDOException $e) {
    setAlert('error', 'Error: ' . $e->getMessage());
}

header('Location: anggota-list.php');
exit;
?>