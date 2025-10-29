<?php
// Script untuk membuat data rekening test
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../app/helpers.php';

// session_start();

// Simulasikan login sebagai admin
$_SESSION['user_id'] = 1;
$_SESSION['username'] = 'admin';
$_SESSION['role'] = 'admin';

try {
    $db = getDbConnection();
    
    // Cek apakah ada anggota aktif
    $stmt = $db->query("SELECT id, nomor_anggota, nama_lengkap FROM anggota WHERE status_anggota = 'Aktif' LIMIT 1");
    $anggota = $stmt->fetch();
    
    if (!$anggota) {
        echo "Tidak ada anggota aktif. Membuat anggota test...<br>";
        
        // Buat anggota test
        $stmt = $db->prepare("
            INSERT INTO anggota (nomor_anggota, nama_lengkap, nik, tanggal_masuk, status_anggota, user_id) 
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            'ANGG001',
            'Test Anggota',
            '1234567890123456',
            date('Y-m-d'),
            'Aktif',
            1
        ]);
        $anggota_id = $db->lastInsertId();
        
        echo "Anggota test dibuat dengan ID: $anggota_id<br>";
    } else {
        $anggota_id = $anggota['id'];
        echo "Menggunakan anggota existing: " . $anggota['nomor_anggota'] . " - " . $anggota['nama_lengkap'] . "<br>";
    }
    
    // Cek apakah ada produk simpanan aktif
    $stmt = $db->query("SELECT id, kode_produk, nama_produk FROM produk_simpanan WHERE is_active = 1 LIMIT 1");
    $produk = $stmt->fetch();
    
    if (!$produk) {
        echo "Tidak ada produk simpanan aktif. Membuat produk test...<br>";
        
        // Buat produk simpanan test
        $stmt = $db->prepare("
            INSERT INTO produk_simpanan (kode_produk, nama_produk, jenis_produk, minimal_setoran, bunga_pertahun, is_active) 
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            'TEST001',
            'Tabungan Test',
            'TAMASKOP',
            50000,
            3.5,
            1
        ]);
        $produk_id = $db->lastInsertId();
        
        echo "Produk simpanan test dibuat dengan ID: $produk_id<br>";
    } else {
        $produk_id = $produk['id'];
        echo "Menggunakan produk existing: " . $produk['kode_produk'] . " - " . $produk['nama_produk'] . "<br>";
    }
    
    // Cek apakah anggota sudah memiliki rekening aktif
    $stmt = $db->prepare("
        SELECT COUNT(*) as total 
        FROM rekening_simpanan 
        WHERE anggota_id = ? AND status_rekening = 'Aktif'
    ");
    $stmt->execute([$anggota_id]);
    $result = $stmt->fetch();
    
    if ($result['total'] == 0) {
        echo "Anggota belum memiliki rekening aktif. Membuat rekening test...<br>";
        
        // Generate nomor rekening
        $nomor_rekening = 'REK' . date('Y') . str_pad($anggota_id, 6, '0', STR_PAD_LEFT) . '001';
        
        // Buat rekening simpanan
        $stmt = $db->prepare("
            INSERT INTO rekening_simpanan (
                nomor_rekening, 
                anggota_id, 
                produk_simpanan_id, 
                saldo, 
                tanggal_buka, 
                status_rekening
            ) VALUES (?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $nomor_rekening,
            $anggota_id,
            $produk_id,
            0, // Saldo awal 0
            date('Y-m-d'),
            'Aktif'
        ]);
        
        $rekening_id = $db->lastInsertId();
        echo "Rekening simpanan test dibuat dengan ID: $rekening_id<br>";
        echo "Nomor Rekening: $nomor_rekening<br>";
        
        // Buat transaksi setor awal untuk memberi saldo
        $jumlah_setor = 100000;
        
        $stmt = $db->prepare("
            INSERT INTO transaksi (
                kode_transaksi,
                tanggal_transaksi,
                jenis_transaksi,
                rekening_simpanan_id,
                anggota_id,
                jumlah,
                saldo_sebelum,
                saldo_sesudah,
                keterangan,
                user_id,
                status
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        
        $kode_transaksi = 'TRX' . date('YmdHis');
        $stmt->execute([
            $kode_transaksi,
            date('Y-m-d'),
            'Setor Tunai',
            $rekening_id,
            $anggota_id,
            $jumlah_setor,
            0,
            $jumlah_setor,
            'Setoran awal test',
            1,
            'Sukses'
        ]);
        
        // Update saldo rekening
        $stmt = $db->prepare("UPDATE rekening_simpanan SET saldo = ? WHERE id = ?");
        $stmt->execute([$jumlah_setor, $rekening_id]);
        
        echo "Transaksi setor awal sebesar Rp " . number_format($jumlah_setor, 0, ',', '.') . " berhasil dibuat<br>";
        
    } else {
        echo "Anggota sudah memiliki rekening aktif<br>";
    }
    
    // Tampilkan rekening yang ada
    echo "<h3>Data Rekening Anggota:</h3>";
    $stmt = $db->prepare("
        SELECT rs.id, rs.nomor_rekening, ps.nama_produk, rs.saldo, rs.status_rekening
        FROM rekening_simpanan rs
        JOIN produk_simpanan ps ON rs.produk_simpanan_id = ps.id
        WHERE rs.anggota_id = ?
        ORDER BY rs.status_rekening, ps.nama_produk
    ");
    $stmt->execute([$anggota_id]);
    $rekening_list = $stmt->fetchAll();
    
    foreach ($rekening_list as $rek) {
        echo "Nomor Rekening: " . $rek['nomor_rekening'] . "<br>";
        echo "Produk: " . $rek['nama_produk'] . "<br>";
        echo "Saldo: Rp " . number_format($rek['saldo'], 0, ',', '.') . "<br>";
        echo "Status: " . $rek['status_rekening'] . "<br><br>";
    }
    
    echo "<hr>";
    echo "<h3>Test API:</h3>";
    echo "URL: http://localhost:8000/api/get-rekening.php?anggota_id=$anggota_id<br>";
    echo "<a href='test-api-rekening.php'>Klik di sini untuk test API</a><br>";
    
} catch (PDOException $e) {
    echo "Database Error: " . $e->getMessage() . "<br>";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "<br>";
}
?>