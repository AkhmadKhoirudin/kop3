<?php
// Script test untuk login dan test API
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../app/helpers.php';

// Start session
// session_start();

echo "<h1>Test Login dan API Rekening</h1>";

// Cek status login
echo "<h3>Status Session:</h3>";
echo "Session ID: " . session_id() . "<br>";
echo "User ID: " . (isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 'Not set') . "<br>";
echo "Username: " . (isset($_SESSION['username']) ? $_SESSION['username'] : 'Not set') . "<br>";
echo "Role: " . (isset($_SESSION['role']) ? $_SESSION['role'] : 'Not set') . "<br>";
echo "Is Logged In: " . (isLoggedIn() ? 'Yes' : 'No') . "<br>";

// Jika belum login, tampilkan form login
if (!isLoggedIn()) {
    echo "<h3>Form Login:</h3>";
    echo "<form method='POST' action='login.php'>";
    echo "Username: <input type='text' name='username' value='admin'><br>";
    echo "Password: <input type='password' name='password' value='password'><br>";
    echo "<input type='submit' value='Login'>";
    echo "</form>";
    echo "<hr>";
    echo "<p>Atau <a href='login.php'>klik di sini untuk login</a></p>";
} else {
    echo "<h3>Test API Rekening:</h3>";
    echo "<p>Anda sudah login sebagai: " . $_SESSION['username'] . "</p>";
    
    // Cek anggota yang ada
    try {
        $db = getDbConnection();
        $stmt = $db->query("SELECT id, nomor_anggota, nama_lengkap FROM anggota WHERE status_anggota = 'Aktif' LIMIT 5");
        $anggota_list = $stmt->fetchAll();
        
        if (count($anggota_list) > 0) {
            echo "<p>Pilih anggota untuk test API:</p>";
            foreach ($anggota_list as $anggota) {
                $api_url = "api/get-rekening.php?anggota_id=" . $anggota['id'];
                echo "<a href='$api_url' target='_blank'>Test API untuk: " . $anggota['nomor_anggota'] . " - " . $anggota['nama_lengkap'] . "</a><br>";
            }
        } else {
            echo "<p>Tidak ada anggota aktif. <a href='anggota-tambah.php'>Buat anggota baru</a></p>";
        }
        
    } catch (PDOException $e) {
        echo "Database Error: " . $e->getMessage() . "<br>";
    }
    
    echo "<hr>";
    echo "<p><a href='transaksi-setor.php'>Kembali ke halaman Setor Tunai</a></p>";
    echo "<p><a href='logout.php'>Logout</a></p>";
}

// Test API dengan parameter debug
if (isset($_GET['test_api'])) {
    $anggota_id = isset($_GET['anggota_id']) ? intval($_GET['anggota_id']) : 1;
    echo "<h3>Direct API Test:</h3>";
    echo "Testing API dengan anggota_id: $anggota_id<br>";
    
    // Gunakan file_get_contents untuk test API
    $api_url = "http://localhost:8000/api/get-rekening.php?anggota_id=$anggota_id";
    
    // Set cookie untuk session
    $context = stream_context_create([
        'http' => [
            'header' => "Cookie: PHPSESSID=" . session_id() . "\r\n"
        ]
    ]);
    
    $response = file_get_contents($api_url, false, $context);
    
    if ($response) {
        $data = json_decode($response, true);
        echo "Response: <pre>" . print_r($data, true) . "</pre>";
    } else {
        echo "Gagal mendapatkan response dari API<br>";
    }
}
?>