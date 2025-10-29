<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../app/helpers.php';

// Set unlimited execution time untuk proses batch
set_time_limit(0);

// Log file
$logFile = __DIR__ . '/../logs/daily-autodebet.log';
$logDate = date('Y-m-d H:i:s');

// Fungsi logging
function logMessage($message, $type = 'INFO') {
    global $logFile, $logDate;
    $logEntry = "[$logDate] [$type] $message\n";
    file_put_contents($logFile, $logEntry, FILE_APPEND | LOCK_EX);
    echo $logEntry;
}

logMessage("=== MEMULAI AUTODEBET HARIAN ===", 'INFO');

try {
    $db = getDbConnection();
    $tanggal_hari_ini = date('Y-m-d');
    $periode_bulan = date('m');
    $periode_tahun = date('Y');
    
    // 1. AUTODEBET SIMPANAN WAJIB
    logMessage("1. Proses autodebet simpanan wajib...", 'INFO');
    
    $stmt = $db->prepare("
        SELECT al.*, a.nomor_anggota, a.nama_lengkap, rs.saldo, rs.nomor_rekening
        FROM autodebet_log al
        JOIN anggota a ON al.anggota_id = a.id
        JOIN rekening_simpanan rs ON al.rekening_simpanan_id = rs.id
        WHERE al.jenis_autodebet = 'Simpanan Wajib'
        AND al.status = 'Pending'
        AND al.periode_bulan = ? AND al.periode_tahun = ?
        ORDER BY al.id ASC
    ");
    $stmt->execute([$periode_bulan, $periode_tahun]);
    $tagihan_wajib = $stmt->fetchAll();
    
    $total_sukses = 0;
    $total_gagal = 0;
    
    foreach ($tagihan_wajib as $tagihan) {
        $jumlah = $tagihan['jumlah'];
        
        // Cek saldo cukup
        if ($tagihan['saldo'] >= $jumlah) {
            // Potong saldo
            $stmt = $db->prepare("UPDATE rekening_simpanan SET saldo = saldo - ? WHERE id = ?");
            $stmt->execute([$jumlah, $tagihan['rekening_simpanan_id']]);
            
            // Update status autodebet
            $stmt = $db->prepare("
                UPDATE autodebet_log 
                SET status = 'Sukses', tanggal_autodebet = ?
                WHERE id = ?
            ");
            $stmt->execute([$tanggal_hari_ini, $tagihan['id']]);
            
            // Buat transaksi
            $kode_transaksi = 'SWJ' . date('YmdHis') . $tagihan['id'];
            $saldo_sesudah = $tagihan['saldo'] - $jumlah;
            $stmt = $db->prepare("
                INSERT INTO transaksi (
                    kode_transaksi, tanggal_transaksi, jenis_transaksi, rekening_simpanan_id,
                    anggota_id, jumlah, saldo_sebelum, saldo_sesudah, keterangan, status
                ) VALUES (?, ?, 'Setor Tunai', ?, ?, ?, ?, ?, ?, 'Sukses')
            ");
            $stmt->execute([
                $kode_transaksi, $tanggal_hari_ini, $tagihan['rekening_simpanan_id'], $tagihan['anggota_id'],
                $jumlah, $tagihan['saldo'], $saldo_sesudah, "Simpanan wajib bulan $periode_bulan/$periode_tahun"
            ]);
            
            $total_sukses++;
            
            logMessage("Simpanan wajib anggota {$tagihan['nomor_anggota']} sukses: " . formatRupiah($jumlah), 'INFO');
        } else {
            // Update status gagal
            $stmt = $db->prepare("
                UPDATE autodebet_log 
                SET status = 'Gagal', keterangan = 'Saldo tidak cukup', tanggal_autodebet = ?
                WHERE id = ?
            ");
            $stmt->execute([$tanggal_hari_ini, $tagihan['id']]);
            
            $total_gagal++;
            
            logMessage("Simpanan wajib anggota {$tagihan['nomor_anggota']} gagal: saldo tidak cukup", 'WARNING');
        }
    }
    
    logMessage("Autodebet simpanan wajib: $total_sukses sukses, $total_gagal gagal", 'INFO');
    
    // 2. AUTODEBET ADMINISTRASI
    logMessage("2. Proses autodebet administrasi...", 'INFO');
    
    $stmt = $db->prepare("
        SELECT al.*, a.nomor_anggota, a.nama_lengkap, rs.saldo, rs.nomor_rekening
        FROM autodebet_log al
        JOIN anggota a ON al.anggota_id = a.id
        JOIN rekening_simpanan rs ON al.rekening_simpanan_id = rs.id
        WHERE al.jenis_autodebet = 'Administrasi'
        AND al.status = 'Pending'
        AND al.periode_bulan = ? AND al.periode_tahun = ?
        ORDER BY al.id ASC
    ");
    $stmt->execute([$periode_bulan, $periode_tahun]);
    $tagihan_admin = $stmt->fetchAll();
    
    $total_admin_sukses = 0;
    $total_admin_gagal = 0;
    
    foreach ($tagihan_admin as $tagihan) {
        $jumlah = $tagihan['jumlah'];
        
        // Cek saldo cukup
        if ($tagihan['saldo'] >= $jumlah) {
            // Potong saldo
            $stmt = $db->prepare("UPDATE rekening_simpanan SET saldo = saldo - ? WHERE id = ?");
            $stmt->execute([$jumlah, $tagihan['rekening_simpanan_id']]);
            
            // Update status autodebet
            $stmt = $db->prepare("
                UPDATE autodebet_log 
                SET status = 'Sukses', tanggal_autodebet = ?
                WHERE id = ?
            ");
            $stmt->execute([$tanggal_hari_ini, $tagihan['id']]);
            
            // Buat transaksi
            $kode_transaksi = 'ADM' . date('YmdHis') . $tagihan['id'];
            $saldo_sesudah = $tagihan['saldo'] - $jumlah;
            $stmt = $db->prepare("
                INSERT INTO transaksi (
                    kode_transaksi, tanggal_transaksi, jenis_transaksi, rekening_simpanan_id,
                    anggota_id, jumlah, saldo_sebelum, saldo_sesudah, keterangan, status
                ) VALUES (?, ?, 'Administrasi', ?, ?, ?, ?, ?, ?, 'Sukses')
            ");
            $stmt->execute([
                $kode_transaksi, $tanggal_hari_ini, $tagihan['rekening_simpanan_id'], $tagihan['anggota_id'],
                $jumlah, $tagihan['saldo'], $saldo_sesudah, "Biaya admin bulan $periode_bulan/$periode_tahun"
            ]);
            
            $total_admin_sukses++;
            
            logMessage("Admin rekening {$tagihan['nomor_rekening']} sukses: " . formatRupiah($jumlah), 'INFO');
        } else {
            // Update status gagal
            $stmt = $db->prepare("
                UPDATE autodebet_log 
                SET status = 'Gagal', keterangan = 'Saldo tidak cukup', tanggal_autodebet = ?
                WHERE id = ?
            ");
            $stmt->execute([$tanggal_hari_ini, $tagihan['id']]);
            
            $total_admin_gagal++;
            
            logMessage("Admin rekening {$tagihan['nomor_rekening']} gagal: saldo tidak cukup", 'WARNING');
        }
    }
    
    logMessage("Autodebet administrasi: $total_admin_sukses sukses, $total_admin_gagal gagal", 'INFO');
    
    // 3. CEK JATUH TEMPO ANGSURAN
    logMessage("3. Mengecek angsuran jatuh tempo...", 'INFO');
    
    $stmt = $db->prepare("
        SELECT a.id, a.nomor_angsuran, a.pembiayaan_id, a.angsuran_ke, a.tanggal_angsuran,
               a.pokok, a.margin, a.total_angsuran, a.status_angsuran,
               p.nomor_pembiayaan, an.nomor_anggota, an.nama_lengkap
        FROM angsuran a
        JOIN pembiayaan p ON a.pembiayaan_id = p.id
        JOIN anggota an ON a.anggota_id = an.id
        WHERE a.tanggal_angsuran <= ?
        AND a.status_angsuran = 'Belum Bayar'
        ORDER BY a.tanggal_angsuran ASC
    ");
    $stmt->execute([$tanggal_hari_ini]);
    $angsuran_jatuh_tempo = $stmt->fetchAll();
    
    $total_jatuh_tempo = count($angsuran_jatuh_tempo);
    
    foreach ($angsuran_jatuh_tempo as $angsuran) {
        // Update status menjadi Terlambat
        $stmt = $db->prepare("
            UPDATE angsuran 
            SET status_angsuran = 'Terlambat'
            WHERE id = ?
        ");
        $stmt->execute([$angsuran['id']]);
        
        logMessage("Angsuran {$angsuran['nomor_angsuran']} jatuh tempo: " . formatRupiah($angsuran['total_angsuran']), 'WARNING');
    }
    
    logMessage("Total angsuran jatuh tempo: $total_jatuh_tempo", 'INFO');
    
    // 4. CEK PEMBIAYAN MACET
    logMessage("4. Mengecek pembiayaan macet...", 'INFO');
    
    // Angsuran terlambat > 3 bulan dianggap macet
    $tiga_bulan_lalu = date('Y-m-d', strtotime('-3 months'));
    
    $stmt = $db->prepare("
        SELECT DISTINCT p.id, p.nomor_pembiayaan, p.anggota_id, an.nomor_anggota, an.nama_lengkap,
               COUNT(a.id) as jumlah_terlambat
        FROM pembiayaan p
        JOIN anggota an ON p.anggota_id = an.id
        JOIN angsuran a ON p.id = a.pembiayaan_id
        WHERE a.status_angsuran = 'Terlambat'
        AND a.tanggal_angsuran <= ?
        AND p.status_pembiayaan = 'Aktif'
        GROUP BY p.id
        HAVING jumlah_terlambat >= 3
    ");
    $stmt->execute([$tiga_bulan_lalu]);
    $pembiayaan_macet = $stmt->fetchAll();
    
    $total_macet = count($pembiayaan_macet);
    
    foreach ($pembiayaan_macet as $pembiayaan) {
        // Update status pembiayaan menjadi Macet
        $stmt = $db->prepare("
            UPDATE pembiayaan 
            SET status_pembiayaan = 'Macet'
            WHERE id = ?
        ");
        $stmt->execute([$pembiayaan['id']]);
        
        logMessage("Pembiayaan {$pembiayaan['nomor_pembiayaan']} anggota {$pembiayaan['nomor_anggota']} dinyatakan macet", 'ERROR');
    }
    
    logMessage("Total pembiayaan macet: $total_macet", 'INFO');
    
    // 5. NOTIFIKASI EMAIL (jika diaktifkan)
    if (MAIL_USERNAME && MAIL_HOST) {
        logMessage("5. Mengirim notifikasi email...", 'INFO');
        
        // Notifikasi angsuran jatuh tempo
        if ($total_jatuh_tempo > 0) {
            // Implementasi email notification bisa ditambahkan di sini
            logMessage("Notifikasi email untuk $total_jatuh_tempo angsuran jatuh tempo", 'INFO');
        }
        
        // Notifikasi autodebet gagal
        $total_gagal_all = $total_gagal + $total_admin_gagal;
        if ($total_gagal_all > 0) {
            // Implementasi email notification bisa ditambahkan di sini
            logMessage("Notifikasi email untuk $total_gagal_all autodebet gagal", 'INFO');
        }
    }
    
    logMessage("=== AUTODEBET HARIAN SELESAI ===", 'INFO');
    
} catch (PDOException $e) {
    logMessage("Database Error: " . $e->getMessage(), 'ERROR');
    exit(1);
} catch (Exception $e) {
    logMessage("Error: " . $e->getMessage(), 'ERROR');
    exit(1);
}