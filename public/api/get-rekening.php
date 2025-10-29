<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../app/helpers.php';

// Set header untuk JSON response
header('Content-Type: application/json');

// Start session
// session_start();

// Debug: Cek session info
if (isset($_GET['debug'])) {
    echo json_encode([
        'session_data' => $_SESSION,
        'is_logged_in' => isLoggedIn(),
        'session_id' => session_id()
    ]);
    exit;
}

// Cek login
if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode([
        'error' => 'Unauthorized',
        'message' => 'Silakan login terlebih dahulu',
        'session_check' => isset($_SESSION['user_id']) ? 'session_exists' : 'no_session'
    ]);
    exit;
}

// Ambil parameter anggota_id
$anggota_id = isset($_GET['anggota_id']) ? intval($_GET['anggota_id']) : 0;

if ($anggota_id <= 0) {
    echo json_encode([]);
    exit;
}

try {
    $db = getDbConnection();
    
    // Query untuk mendapatkan rekening anggota
    $stmt = $db->prepare("
        SELECT rs.id, rs.nomor_rekening, ps.nama_produk, rs.saldo, rs.status_rekening
        FROM rekening_simpanan rs
        JOIN produk_simpanan ps ON rs.produk_simpanan_id = ps.id
        WHERE rs.anggota_id = ? AND rs.status_rekening = 'Aktif'
        ORDER BY ps.nama_produk
    ");
    $stmt->execute([$anggota_id]);
    $rekening = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Format data untuk response
    $response = [];
    foreach ($rekening as $rek) {
        $response[] = [
            'id' => $rek['id'],
            'nomor_rekening' => $rek['nomor_rekening'],
            'nama_produk' => $rek['nama_produk'],
            'saldo' => $rek['saldo'],
            'status_rekening' => $rek['status_rekening']
        ];
    }
    
    echo json_encode($response);
    
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
}
?>