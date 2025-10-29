<?php
require_once '../config/config.php';
require_once '../app/helpers.php';

// session_start();
requireLogin();

// Cek role - hanya admin dan staff yang bisa posting jurnal
if (!hasRole(['admin', 'staff'])) {
    $_SESSION['error'] = "Anda tidak memiliki izin untuk posting jurnal!";
    header('Location: jurnal-list.php');
    exit;
}

// Get ID from URL
$id = isset($_GET['id']) ? $_GET['id'] : 0;

// Get jurnal data
$jurnal = fetchSingle("SELECT * FROM jurnal WHERE id = ?", [$id]);
if (!$jurnal) {
    $_SESSION['error'] = "Jurnal tidak ditemukan!";
    header('Location: jurnal-list.php');
    exit;
}

// Check if jurnal is already posted
if ($jurnal['status'] != 'Draft') {
    $_SESSION['error'] = "Jurnal sudah diposting atau dibatalkan!";
    header('Location: jurnal-list.php');
    exit;
}

// Get jurnal details
$details = fetchAll("SELECT * FROM jurnal_detail WHERE jurnal_id = ?", [$id]);

// Validate balance
$total_debit = 0;
$total_kredit = 0;
foreach ($details as $detail) {
    $total_debit += $detail['debit'];
    $total_kredit += $detail['kredit'];
}

if ($total_debit != $total_kredit) {
    $_SESSION['error'] = "Jurnal tidak balance! Total debit dan kredit harus sama.";
    header('Location: jurnal-list.php');
    exit;
}

// Update jurnal status to Posting
$success = updateData('jurnal', ['status' => 'Posting'], 'id = ?', [$id]);

if ($success) {
    // Update saldo akun for each detail
    foreach ($details as $detail) {
        $akun = fetchSingle("SELECT * FROM kode_akun WHERE id = ?", [$detail['kode_akun_id']]);
        if ($akun) {
            $saldo_akhir = $akun['saldo_akhir'];
            
            if ($akun['saldo_normal'] == 'Debit') {
                $saldo_akhir += $detail['debit'];
                $saldo_akhir -= $detail['kredit'];
            } else {
                $saldo_akhir += $detail['kredit'];
                $saldo_akhir -= $detail['debit'];
            }
            
            updateData('kode_akun', ['saldo_akhir' => $saldo_akhir], 'id = ?', [$detail['kode_akun_id']]);
        }
    }
    
    $_SESSION['success'] = "Jurnal berhasil diposting!";
} else {
    $_SESSION['error'] = "Gagal posting jurnal!";
}

header('Location: jurnal-list.php');
exit;