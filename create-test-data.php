<?php
// Script untuk membuat data test angsuran
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/app/helpers.php';

try {
    $db = getDbConnection();
    
    echo "=== MEMBUAT DATA TEST ANGSURAN ===\n";
    
    // 1. Cek apakah sudah ada anggota
    $stmt = $db->query("SELECT COUNT(*) as total FROM anggota");
    $total_anggota = $stmt->fetchColumn();
    
    if ($total_anggota == 0) {
        echo "Membuat data anggota test...\n";
        
        // Insert anggota test
        $anggota_data = [
            [
                'nomor_anggota' => 'ANG-001',
                'nama_lengkap' => 'Budi Santoso',
                'nik' => '1234567890123456',
                'tempat_lahir' => 'Jakarta',
                'tanggal_lahir' => '1980-01-15',
                'jenis_kelamin' => 'L',
                'alamat' => 'Jl. Merdeka No. 123',
                'rt' => '001',
                'rw' => '002',
                'kelurahan' => 'Merdeka',
                'kecamatan' => 'Merdeka',
                'kota' => 'Jakarta',
                'provinsi' => 'DKI Jakarta',
                'kode_pos' => '12345',
                'telepon' => '081234567890',
                'email' => 'budi@test.com',
                'pekerjaan' => 'Wiraswasta',
                'status_perkawinan' => 'Menikah',
                'nama_pasangan' => 'Siti Nurhaliza',
                'jumlah_anak' => 2,
                'nama_ibu_kandung' => 'Maryam',
                'simpanan_pokok' => 100000,
                'simpanan_wajib_standar' => 50000,
                'tanggal_masuk' => '2023-01-01',
                'status_anggota' => 'Aktif',
                'user_id' => 1
            ],
            [
                'nomor_anggota' => 'ANG-002',
                'nama_lengkap' => 'Siti Nurhaliza',
                'nik' => '1234567890123457',
                'tempat_lahir' => 'Jakarta',
                'tanggal_lahir' => '1985-05-20',
                'jenis_kelamin' => 'P',
                'alamat' => 'Jl. Merdeka No. 123',
                'rt' => '001',
                'rw' => '002',
                'kelurahan' => 'Merdeka',
                'kecamatan' => 'Merdeka',
                'kota' => 'Jakarta',
                'provinsi' => 'DKI Jakarta',
                'kode_pos' => '12345',
                'telepon' => '081234567891',
                'email' => 'siti@test.com',
                'pekerjaan' => 'Ibu Rumah Tangga',
                'status_perkawinan' => 'Menikah',
                'nama_pasangan' => 'Budi Santoso',
                'jumlah_anak' => 2,
                'nama_ibu_kandung' => 'Fatimah',
                'simpanan_pokok' => 100000,
                'simpanan_wajib_standar' => 50000,
                'tanggal_masuk' => '2023-01-01',
                'status_anggota' => 'Aktif',
                'user_id' => 1
            ]
        ];
        
        foreach ($anggota_data as $data) {
            $query = "INSERT INTO anggota (nomor_anggota, nama_lengkap, nik, tempat_lahir, tanggal_lahir, 
                     jenis_kelamin, alamat, rt, rw, kelurahan, kecamatan, kota, provinsi, kode_pos, 
                     telepon, email, pekerjaan, status_perkawinan, nama_pasangan, jumlah_anak, 
                     nama_ibu_kandung, simpanan_pokok, simpanan_wajib_standar, tanggal_masuk, 
                     status_anggota, user_id, created_at, updated_at) 
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())";
            $stmt = $db->prepare($query);
            $stmt->execute(array_values($data));
        }
        echo "✓ Data anggota berhasil dibuat\n";
    } else {
        echo "✓ Data anggota sudah ada ($total_anggota anggota)\n";
    }
    
    // 2. Cek apakah sudah ada pembiayaan
    $stmt = $db->query("SELECT COUNT(*) as total FROM pembiayaan");
    $total_pembiayaan = $stmt->fetchColumn();
    
    if ($total_pembiayaan == 0) {
        echo "Membuat data pembiayaan test...\n";
        
        // Ambil data anggota dan produk pembiayaan
        $stmt = $db->query("SELECT id FROM anggota WHERE status_anggota = 'Aktif' LIMIT 2");
        $anggota_list = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        $stmt = $db->query("SELECT id, margin_pertahun FROM produk_pembiayaan WHERE is_active = 1");
        $produk_list = $stmt->fetchAll();
        
        if (empty($anggota_list) || empty($produk_list)) {
            echo "✗ Data anggota atau produk pembiayaan tidak tersedia\n";
            exit;
        }
        
        // Buat pembiayaan test
        $pembiayaan_data = [
            [
                'anggota_id' => $anggota_list[0],
                'produk_pembiayaan_id' => $produk_list[0]['id'],
                'jumlah_pembiayaan' => 10000000,
                'margin' => 1200000,
                'total_pembiayaan' => 11200000,
                'jangka_waktu_bulan' => 12,
                'angsuran_pokok' => 833333.33,
                'angsuran_margin' => 100000,
                'total_angsuran' => 933333.33,
                'tanggal_pencairan' => '2024-01-15',
                'tanggal_jatuh_tempo' => '2025-01-15',
                'sisa_pokok' => 10000000,
                'sisa_margin' => 1200000,
                'sisa_pembiayaan' => 11200000,
                'status_pembiayaan' => 'Aktif',
                'jaminan' => 'BPKB Mobil',
                'user_id' => 1
            ],
            [
                'anggota_id' => $anggota_list[1],
                'produk_pembiayaan_id' => $produk_list[1]['id'],
                'jumlah_pembiayaan' => 25000000,
                'margin' => 3000000,
                'total_pembiayaan' => 28000000,
                'jangka_waktu_bulan' => 24,
                'angsuran_pokok' => 1041666.67,
                'angsuran_margin' => 125000,
                'total_angsuran' => 1166666.67,
                'tanggal_pencairan' => '2024-02-01',
                'tanggal_jatuh_tempo' => '2026-02-01',
                'sisa_pokok' => 25000000,
                'sisa_margin' => 3000000,
                'sisa_pembiayaan' => 28000000,
                'status_pembiayaan' => 'Aktif',
                'jaminan' => 'Sertifikat Rumah',
                'user_id' => 1
            ]
        ];
        
        foreach ($pembiayaan_data as $data) {
            $query = "INSERT INTO pembiayaan 
                     (nomor_pembiayaan, anggota_id, produk_pembiayaan_id, jumlah_pembiayaan, margin, total_pembiayaan,
                      jangka_waktu_bulan, angsuran_pokok, angsuran_margin, total_angsuran,
                      tanggal_pencairan, tanggal_jatuh_tempo, sisa_pokok, sisa_margin, sisa_pembiayaan,
                      status_pembiayaan, jaminan, keterangan, user_id, created_at, updated_at)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Pembiayaan test', ?, NOW(), NOW())";
            $stmt = $db->prepare($query);
            
            $nomor_pembiayaan = 'PBY-' . date('YmdHis') . '-' . rand(100, 999);
            $stmt->execute([
                $nomor_pembiayaan,
                $data['anggota_id'],
                $data['produk_pembiayaan_id'],
                $data['jumlah_pembiayaan'],
                $data['margin'],
                $data['total_pembiayaan'],
                $data['jangka_waktu_bulan'],
                $data['angsuran_pokok'],
                $data['angsuran_margin'],
                $data['total_angsuran'],
                $data['tanggal_pencairan'],
                $data['tanggal_jatuh_tempo'],
                $data['sisa_pokok'],
                $data['sisa_margin'],
                $data['sisa_pembiayaan'],
                $data['status_pembiayaan'],
                $data['jaminan'],
                $data['user_id']
            ]);
        }
        echo "✓ Data pembiayaan berhasil dibuat\n";
    } else {
        echo "✓ Data pembiayaan sudah ada ($total_pembiayaan pembiayaan)\n";
    }
    
    // 3. Buat data angsuran
    echo "Membuat data angsuran...\n";
    
    // Ambil data pembiayaan aktif
    $query = "SELECT p.*, pp.margin_pertahun 
              FROM pembiayaan p 
              JOIN produk_pembiayaan pp ON p.produk_pembiayaan_id = pp.id 
              WHERE p.status_pembiayaan = 'Aktif'";
    $stmt = $db->query($query);
    $pembiayaan_list = $stmt->fetchAll();
    
    $total_angsuran_created = 0;
    
    foreach ($pembiayaan_list as $pembiayaan) {
        // Hapus angsuran lama untuk pembiayaan ini
        $stmt = $db->prepare("DELETE FROM angsuran WHERE pembiayaan_id = ?");
        $stmt->execute([$pembiayaan['id']]);
        
        // Hitung angsuran per bulan
        $jumlah_pembiayaan = $pembiayaan['jumlah_pembiayaan'];
        $margin = $pembiayaan['margin'];
        $jangka_waktu = $pembiayaan['jangka_waktu_bulan'];
        
        $angsuran_pokok = $jumlah_pembiayaan / $jangka_waktu;
        $angsuran_margin = $margin / $jangka_waktu;
        $total_angsuran = $angsuran_pokok + $angsuran_margin;
        
        // Tanggal pencairan
        $tanggal_pencairan = new DateTime($pembiayaan['tanggal_pencairan']);
        
        // Buat angsuran untuk setiap bulan
        for ($i = 1; $i <= $jangka_waktu; $i++) {
            // Hitung tanggal angsuran
            $tanggal_angsuran = clone $tanggal_pencairan;
            $tanggal_angsuran->add(new DateInterval('P' . $i . 'M'));
            
            // Status angsuran (mix antara terbayar dan belum bayar)
            $status_angsuran = 'Belum Bayar';
            $tanggal_bayar = null;
            $user_id = null;
            
            // 60% angsuran sudah dibayar (untuk testing)
            if ($i <= ceil($jangka_waktu * 0.6)) {
                $status_angsuran = 'Terbayar';
                $tanggal_bayar = $tanggal_angsuran->format('Y-m-d');
                $user_id = 1; // admin user
            }
            
            // Hitung sisa setelah angsuran ini
            $sisa_pokok = $pembiayaan['sisa_pokok'] - ($angsuran_pokok * $i);
            $sisa_margin = $pembiayaan['sisa_margin'] - ($angsuran_margin * $i);
            $sisa_pembiayaan = $sisa_pokok + $sisa_margin;
            
            // Generate nomor angsuran
            $nomor_angsuran = 'ANG-' . $pembiayaan['nomor_pembiayaan'] . '-' . str_pad($i, 3, '0', STR_PAD_LEFT);
            
            // Insert angsuran
            $query = "INSERT INTO angsuran 
                     (nomor_angsuran, pembiayaan_id, anggota_id, tanggal_angsuran, 
                      angsuran_ke, pokok, margin, denda, total_angsuran, 
                      sisa_pokok, sisa_margin, sisa_pembiayaan, status_angsuran, 
                      tanggal_bayar, user_id, created_at, updated_at)
                     VALUES (?, ?, ?, ?, ?, ?, ?, 0, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())";
            $stmt = $db->prepare($query);
            $stmt->execute([
                $nomor_angsuran,
                $pembiayaan['id'],
                $pembiayaan['anggota_id'],
                $tanggal_angsuran->format('Y-m-d'),
                $i,
                $angsuran_pokok,
                $angsuran_margin,
                $total_angsuran,
                max(0, $sisa_pokok),
                max(0, $sisa_margin),
                max(0, $sisa_pembiayaan),
                $status_angsuran,
                $tanggal_bayar,
                $user_id
            ]);
            
            $total_angsuran_created++;
        }
    }
    
    echo "✓ Data angsuran berhasil dibuat ($total_angsuran_created angsuran)\n";
    
    echo "\n=== SELESAI ===\n";
    echo "Data test angsuran telah berhasil dibuat.\n";
    echo "Silakan login ke aplikasi dan akses menu Angsuran untuk menguji fitur pembayaran.\n";
    
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>