<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../app/helpers.php';

// Set unlimited execution time untuk proses batch
set_time_limit(0);

// Log file
$logFile = __DIR__ . '/../logs/monthly-job.log';
$logDate = date('Y-m-d H:i:s');

// Fungsi logging
function logMessage($message, $type = 'INFO') {
    global $logFile, $logDate;
    $logEntry = "[$logDate] [$type] $message\n";
    file_put_contents($logFile, $logEntry, FILE_APPEND | LOCK_EX);
    echo $logEntry;
}

logMessage("=== MEMULAI JOB BULANAN ===", 'INFO');

try {
    $db = getDbConnection();
    
    // Ambil periode bulan dan tahun
    $periode_bulan = date('m');
    $periode_tahun = date('Y');
    $tanggal_hitung = date('Y-m-d');
    
    logMessage("Periode: $periode_bulan/$periode_tahun", 'INFO');
    
    // 1. HITUNG BAGI HASIL SIMPANAN
    logMessage("1. Menghitung bagi hasil simpanan...", 'INFO');
    
    $stmt = $db->prepare("
        SELECT rs.id, rs.anggota_id, rs.produk_simpanan_id, rs.saldo, 
               ps.nama_produk, ps.nisbah_bagi_hasil, ps.pajak_bagi_hasil, ps.infak_bagi_hasil
        FROM rekening_simpanan rs
        JOIN produk_simpanan ps ON rs.produk_simpanan_id = ps.id
        WHERE rs.status_rekening = 'Aktif' 
        AND ps.nisbah_bagi_hasil > 0
        AND ps.jenis_produk NOT IN ('WADIAH_YAD_DHAMANAH', 'WADIAH_YAD_AMANAH')
    ");
    $stmt->execute();
    $rekening_bagi_hasil = $stmt->fetchAll();
    
    $total_bagi_hasil = 0;
    
    foreach ($rekening_bagi_hasil as $rekening) {
        // Hitung saldo rata-rata bulanan (sederhana: saldo akhir bulan)
        $saldo_rata_rata = $rekening['saldo'];
        
        // Hitung bagi hasil
        $nisbah_decimal = $rekening['nisbah_bagi_hasil'] / 100;
        $bagi_hasil_kotor = $saldo_rata_rata * $nisbah_decimal / 12; // Per bulan
        
        $pajak = 0;
        $infak = 0;
        $bagi_hasil_bersih = $bagi_hasil_kotor;
        
        // Potong pajak jika melebihi threshold
        if ($rekening['pajak_bagi_hasil'] && $bagi_hasil_kotor >= TAX_THRESHOLD) {
            $pajak = $bagi_hasil_kotor * (TAX_PERCENTAGE / 100);
            $bagi_hasil_bersih -= $pajak;
        }
        
        // Potong infak jika aktif
        if ($rekening['infak_bagi_hasil']) {
            $infak = $bagi_hasil_kotor * (INFAK_PERCENTAGE / 100);
            $bagi_hasil_bersih -= $infak;
        }
        
        // Simpan log bagi hasil
        $stmt = $db->prepare("
            INSERT INTO bagi_hasil_log (
                rekening_simpanan_id, periode_bulan, periode_tahun, saldo_rata_rata,
                nisbah, bagi_hasil_kotor, pajak, infak, bagi_hasil_bersih,
                tanggal_hitung, status
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Hitung')
        ");
        $stmt->execute([
            $rekening['id'], $periode_bulan, $periode_tahun, $saldo_rata_rata,
            $rekening['nisbah_bagi_hasil'], $bagi_hasil_kotor, $pajak, $infak, $bagi_hasil_bersih,
            $tanggal_hitung
        ]);
        
        $total_bagi_hasil += $bagi_hasil_bersih;
        
        logMessage("Bagi hasil rekening {$rekening['id']}: " . formatRupiah($bagi_hasil_bersih), 'INFO');
    }
    
    logMessage("Total bagi hasil: " . formatRupiah($total_bagi_hasil), 'INFO');
    
    // 2. POTONG ADMINISTRASI BULANAN
    logMessage("2. Memotong biaya administrasi bulanan...", 'INFO');
    
    $stmt = $db->prepare("
        SELECT rs.id, rs.anggota_id, rs.produk_simpanan_id, rs.saldo, ps.biaya_admin_bulanan, ps.nama_produk
        FROM rekening_simpanan rs
        JOIN produk_simpanan ps ON rs.produk_simpanan_id = ps.id
        WHERE rs.status_rekening = 'Aktif' 
        AND ps.biaya_admin_bulanan > 0
        AND rs.saldo >= ps.biaya_admin_bulanan
    ");
    $stmt->execute();
    $rekening_admin = $stmt->fetchAll();
    
    $total_admin = 0;
    
    foreach ($rekening_admin as $rekening) {
        $biaya_admin = $rekening['biaya_admin_bulanan'];
        
        // Cek apakah sudah pernah dipotong bulan ini
        $stmt = $db->prepare("
            SELECT COUNT(*) FROM autodebet_log 
            WHERE rekening_simpanan_id = ? 
            AND jenis_autodebet = 'Administrasi'
            AND periode_bulan = ? AND periode_tahun = ?
        ");
        $stmt->execute([$rekening['id'], $periode_bulan, $periode_tahun]);
        $sudah_dipotong = $stmt->fetchColumn() > 0;
        
        if (!$sudah_dipotong && $rekening['saldo'] >= $biaya_admin) {
            // Potong saldo
            $stmt = $db->prepare("UPDATE rekening_simpanan SET saldo = saldo - ? WHERE id = ?");
            $stmt->execute([$biaya_admin, $rekening['id']]);
            
            // Catat autodebet
            $stmt = $db->prepare("
                INSERT INTO autodebet_log (
                    anggota_id, rekening_simpanan_id, jenis_autodebet, jumlah,
                    periode_bulan, periode_tahun, tanggal_autodebet, status
                ) VALUES (?, ?, 'Administrasi', ?, ?, ?, ?, 'Sukses')
            ");
            $stmt->execute([
                $rekening['anggota_id'], $rekening['id'], $biaya_admin,
                $periode_bulan, $periode_tahun, $tanggal_hitung
            ]);
            
            // Buat transaksi
            $kode_transaksi = 'ADM' . date('YmdHis') . $rekening['id'];
            $stmt = $db->prepare("
                INSERT INTO transaksi (
                    kode_transaksi, tanggal_transaksi, jenis_transaksi, rekening_simpanan_id,
                    anggota_id, jumlah, saldo_sebelum, saldo_sesudah, keterangan, status
                ) VALUES (?, ?, 'Administrasi', ?, ?, ?, ?, ?, ?, 'Sukses')
            ");
            $saldo_sesudah = $rekening['saldo'] - $biaya_admin;
            $stmt->execute([
                $kode_transaksi, $tanggal_hitung, $rekening['id'], $rekening['anggota_id'],
                $biaya_admin, $rekening['saldo'], $saldo_sesudah, "Biaya admin bulan $periode_bulan/$periode_tahun"
            ]);
            
            $total_admin += $biaya_admin;
            
            logMessage("Admin rekening {$rekening['id']}: " . formatRupiah($biaya_admin), 'INFO');
        }
    }
    
    logMessage("Total admin: " . formatRupiah($total_admin), 'INFO');
    
    // 3. GENERATE TAGIHAN SIMPANAN WAJIB
    logMessage("3. Generate tagihan simpanan wajib...", 'INFO');
    
    $stmt = $db->prepare("
        SELECT a.id, a.nomor_anggota, a.nama_lengkap, a.simpanan_wajib_standar
        FROM anggota a
        WHERE a.status_anggota = 'Aktif' 
        AND a.simpanan_wajib_standar > 0
    ");
    $stmt->execute();
    $anggota_wajib = $stmt->fetchAll();
    
    $total_tagihan = 0;
    
    foreach ($anggota_wajib as $anggota) {
        // Cek apakah sudah ada tagihan bulan ini
        $stmt = $db->prepare("
            SELECT COUNT(*) FROM autodebet_log 
            WHERE anggota_id = ? 
            AND jenis_autodebet = 'Simpanan Wajib'
            AND periode_bulan = ? AND periode_tahun = ?
        ");
        $stmt->execute([$anggota['id'], $periode_bulan, $periode_tahun]);
        $sudah_ada_tagihan = $stmt->fetchColumn() > 0;
        
        if (!$sudah_ada_tagihan) {
            // Cari rekening simpanan wajib anggota
            $stmt = $db->prepare("
                SELECT rs.id FROM rekening_simpanan rs
                JOIN produk_simpanan ps ON rs.produk_simpanan_id = ps.id
                WHERE rs.anggota_id = ? 
                AND ps.jenis_produk IN ('TAMASKOP', 'TAKOPNAS')
                AND rs.status_rekening = 'Aktif'
                LIMIT 1
            ");
            $stmt->execute([$anggota['id']]);
            $rekening_wajib = $stmt->fetch();
            
            if ($rekening_wajib) {
                // Catat tagihan
                $stmt = $db->prepare("
                    INSERT INTO autodebet_log (
                        anggota_id, rekening_simpanan_id, jenis_autodebet, jumlah,
                        periode_bulan, periode_tahun, tanggal_autodebet, status
                    ) VALUES (?, ?, 'Simpanan Wajib', ?, ?, ?, ?, 'Pending')
                ");
                $stmt->execute([
                    $anggota['id'], $rekening_wajib['id'], $anggota['simpanan_wajib_standar'],
                    $periode_bulan, $periode_tahun, $tanggal_hitung
                ]);
                
                $total_tagihan += $anggota['simpanan_wajib_standar'];
                
                logMessage("Tagihan simpanan wajib anggota {$anggota['nomor_anggota']}: " . formatRupiah($anggota['simpanan_wajib_standar']), 'INFO');
            }
        }
    }
    
    logMessage("Total tagihan: " . formatRupiah($total_tagihan), 'INFO');
    
    // 4. POSTING BAGI HASIL (jika tanggal 1)
    if (date('j') == 1) {
        logMessage("4. Posting bagi hasil bulan lalu...", 'INFO');
        
        $bulan_lalu = date('m', strtotime('-1 month'));
        $tahun_lalu = date('Y', strtotime('-1 month'));
        
        $stmt = $db->prepare("
            SELECT bhl.*, rs.saldo, a.nomor_anggota, a.nama_lengkap
            FROM bagi_hasil_log bhl
            JOIN rekening_simpanan rs ON bhl.rekening_simpanan_id = rs.id
            JOIN anggota a ON rs.anggota_id = a.id
            WHERE bhl.periode_bulan = ? AND bhl.periode_tahun = ?
            AND bhl.status = 'Hitung'
        ");
        $stmt->execute([$bulan_lalu, $tahun_lalu]);
        $bagi_hasil_pending = $stmt->fetchAll();
        
        $total_posting = 0;
        
        foreach ($bagi_hasil_pending as $bagi_hasil) {
            // Tambahkan ke saldo rekening
            $stmt = $db->prepare("UPDATE rekening_simpanan SET saldo = saldo + ? WHERE id = ?");
            $stmt->execute([$bagi_hasil['bagi_hasil_bersih'], $bagi_hasil['rekening_simpanan_id']]);
            
            // Update status menjadi Posting
            $stmt = $db->prepare("
                UPDATE bagi_hasil_log 
                SET status = 'Posting', tanggal_posting = ?
                WHERE id = ?
            ");
            $stmt->execute([$tanggal_hitung, $bagi_hasil['id']]);
            
            // Buat transaksi
            $kode_transaksi = 'BGH' . date('YmdHis') . $bagi_hasil['id'];
            $saldo_sesudah = $bagi_hasil['saldo'] + $bagi_hasil['bagi_hasil_bersih'];
            $stmt = $db->prepare("
                INSERT INTO transaksi (
                    kode_transaksi, tanggal_transaksi, jenis_transaksi, rekening_simpanan_id,
                    anggota_id, jumlah, saldo_sebelum, saldo_sesudah, keterangan, status
                ) VALUES (?, ?, 'Bagi Hasil', ?, ?, ?, ?, ?, ?, 'Sukses')
            ");
            $stmt->execute([
                $kode_transaksi, $tanggal_hitung, $bagi_hasil['rekening_simpanan_id'], $bagi_hasil['anggota_id'],
                $bagi_hasil['bagi_hasil_bersih'], $bagi_hasil['saldo'], $saldo_sesudah, 
                "Bagi hasil bulan $bulan_lalu/$tahun_lalu"
            ]);
            
            $total_posting += $bagi_hasil['bagi_hasil_bersih'];
            
            logMessage("Posting bagi hasil anggota {$bagi_hasil['nomor_anggota']}: " . formatRupiah($bagi_hasil['bagi_hasil_bersih']), 'INFO');
        }
        
        logMessage("Total posting: " . formatRupiah($total_posting), 'INFO');
    }
    
    // 5. CEK TUTUP REKENING OTOMATIS
    logMessage("5. Mengecek rekening untuk penutupan otomatis...", 'INFO');
    
    $batas_tanggal = date('Y-m-d', strtotime('-' . ACCOUNT_CLOSURE_MONTHS . ' months'));
    $batas_saldo = ACCOUNT_CLOSURE_BALANCE;
    
    $stmt = $db->prepare("
        SELECT rs.id, rs.nomor_rekening, rs.saldo, rs.anggota_id,
               a.nomor_anggota, a.nama_lengkap,
               MAX(t.tanggal_transaksi) as last_transaction
        FROM rekening_simpanan rs
        JOIN anggota a ON rs.anggota_id = a.id
        LEFT JOIN transaksi t ON rs.id = t.rekening_simpanan_id
        WHERE rs.status_rekening = 'Aktif'
        AND rs.saldo <= ?
        GROUP BY rs.id
        HAVING last_transaction IS NULL OR last_transaction <= ?
    ");
    $stmt->execute([$batas_saldo, $batas_tanggal]);
    $rekening_tutup = $stmt->fetchAll();
    
    $total_tutup = 0;
    
    foreach ($rekening_tutup as $rekening) {
        // Tutup rekening
        $stmt = $db->prepare("
            UPDATE rekening_simpanan 
            SET status_rekening = 'Tutup', tanggal_tutup = ?
            WHERE id = ?
        ");
        $stmt->execute([$tanggal_hitung, $rekening['id']]);
        
        // Masukkan saldo sebagai pendapatan administrasi
        if ($rekening['saldo'] > 0) {
            $kode_transaksi = 'TUT' . date('YmdHis') . $rekening['id'];
            $stmt = $db->prepare("
                INSERT INTO transaksi (
                    kode_transaksi, tanggal_transaksi, jenis_transaksi, rekening_simpanan_id,
                    anggota_id, jumlah, saldo_sebelum, saldo_sesudah, keterangan, status
                ) VALUES (?, ?, 'Pendapatan', ?, ?, ?, ?, ?, ?, 'Sukses')
            ");
            $stmt->execute([
                $kode_transaksi, $tanggal_hitung, $rekening['id'], $rekening['anggota_id'],
                $rekening['saldo'], $rekening['saldo'], 0, "Penutupan rekening otomatis"
            ]);
        }
        
        $total_tutup++;
        
        logMessage("Rekening {$rekening['nomor_rekening']} ditutup otomatis (saldo: " . formatRupiah($rekening['saldo']) . ")", 'INFO');
    }
    
    logMessage("Total rekening ditutup: $total_tutup", 'INFO');
    
    logMessage("=== JOB BULANAN SELESAI ===", 'INFO');
    
} catch (PDOException $e) {
    logMessage("Database Error: " . $e->getMessage(), 'ERROR');
    exit(1);
} catch (Exception $e) {
    logMessage("Error: " . $e->getMessage(), 'ERROR');
    exit(1);
}