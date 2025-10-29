<?php
require_once '../../config/config.php';
require_once '../../app/helpers.php';

header('Content-Type: application/json');

// Get kode akun by ID
if (isset($_GET['id'])) {
    $id = $_GET['id'];
    $akun = fetchSingle("SELECT * FROM kode_akun WHERE id = ?", [$id]);
    
    if ($akun) {
        echo json_encode([
            'success' => true,
            'data' => $akun
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Kode akun tidak ditemukan'
        ]);
    }
} else {
    echo json_encode([
        'success' => false,
        'message' => 'ID tidak diberikan'
    ]);
}