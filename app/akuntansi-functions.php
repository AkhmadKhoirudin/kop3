<?php
/**
 * Fungsi-fungsi Akuntansi untuk KSPPS PMA
 * Menangani perhitungan dan update saldo akun
 */

/**
 * Hitung saldo akun berdasarkan jurnal yang sudah diposting
 * @param int $akun_id ID akun yang akan dihitung
 * @return float Saldo akhir berdasarkan jurnal
 */
function hitungSaldoAkunDariJurnal($akun_id) {
    // Ambil data akun
    $akun = fetchSingle("SELECT * FROM kode_akun WHERE id = ?", [$akun_id]);
    if (!$akun) {
        return 0;
    }
    
    // Hitung total debit dan kredit dari jurnal yang sudah diposting
    $query = "
        SELECT 
            COALESCE(SUM(jd.debit), 0) as total_debit,
            COALESCE(SUM(jd.kredit), 0) as total_kredit
        FROM jurnal_detail jd
        INNER JOIN jurnal j ON jd.jurnal_id = j.id
        WHERE jd.kode_akun_id = ? 
        AND j.status = 'Posting'
    ";
    
    $result = fetchSingle($query, [$akun_id]);
    
    // Hitung saldo berdasarkan tipe akun
    if ($akun['saldo_normal'] == 'Debit') {
        $saldo = $result['total_debit'] - $result['total_kredit'];
    } else {
        $saldo = $result['total_kredit'] - $result['total_debit'];
    }
    
    return $saldo;
}

/**
 * Update saldo akun berdasarkan jurnal yang sudah diposting
 * @param int $akun_id ID akun yang akan diupdate
 * @return bool Status berhasil atau tidak
 */
function updateSaldoAkun($akun_id) {
    $saldo_baru = hitungSaldoAkunDariJurnal($akun_id);
    return updateData('kode_akun', ['saldo_akhir' => $saldo_baru], 'id = :id', ['id' => $akun_id]);
}

/**
 * Update semua saldo akun secara batch
 * @return array Hasil update [sukses, gagal, total]
 */
function updateSemuaSaldoAkun() {
    $akun_list = fetchAll("SELECT id, kode_akun, nama_akun FROM kode_akun WHERE is_active = 1");
    
    $sukses = 0;
    $gagal = 0;
    
    foreach ($akun_list as $akun) {
        if (updateSaldoAkun($akun['id'])) {
            $sukses++;
        } else {
            $gagal++;
        }
    }
    
    return [
        'sukses' => $sukses,
        'gagal' => $gagal,
        'total' => $sukses + $gagal
    ];
}

/**
 * Generate jurnal otomatis untuk transaksi simpanan
 * @param int $transaksi_id ID transaksi simpanan
 * @return bool Status berhasil atau tidak
 */
function generateJurnalTransaksiSimpanan($transaksi_id) {
    // Ambil data transaksi
    $transaksi = fetchSingle("
        SELECT t.*, ps.nama_produk, ps.akun_debit, ps.akun_kredit
        FROM transaksi t
        INNER JOIN rekening_simpanan rs ON t.rekening_simpanan_id = rs.id
        INNER JOIN produk_simpanan ps ON rs.produk_simpanan_id = ps.id
        WHERE t.id = ? AND t.status = 'Sukses'
    ", [$transaksi_id]);
    
    if (!$transaksi) {
        error_log("Transaksi tidak ditemukan atau status bukan Sukses untuk ID: $transaksi_id");
        return false;
    }
    
    // Validasi akun yang akan digunakan
    if (empty($transaksi['akun_debit']) || empty($transaksi['akun_kredit'])) {
        error_log("Akun debit atau kredit tidak ditemukan untuk transaksi ID: $transaksi_id");
        return false;
    }
    
    // Validasi bahwa akun ada dan aktif
    $akun_debit_valid = fetchSingle("SELECT id FROM kode_akun WHERE id = ? AND is_active = 1", [$transaksi['akun_debit']]);
    $akun_kredit_valid = fetchSingle("SELECT id FROM kode_akun WHERE id = ? AND is_active = 1", [$transaksi['akun_kredit']]);
    
    if (!$akun_debit_valid || !$akun_kredit_valid) {
        error_log("Akun debit atau kredit tidak valid untuk transaksi ID: $transaksi_id");
        return false;
    }
    
    // Generate kode jurnal
    $kode_jurnal = 'JRN-SIMP-' . date('Ymd') . '-' . str_pad($transaksi_id, 6, '0', STR_PAD_LEFT);
    
    // Buat jurnal header
    $jurnal_data = [
        'kode_jurnal' => $kode_jurnal,
        'tanggal_jurnal' => $transaksi['tanggal_transaksi'],
        'keterangan' => $transaksi['jenis_transaksi'] . ' - ' . $transaksi['nama_produk'] . ' (' . $transaksi['kode_transaksi'] . ')',
        'referensi' => $transaksi['kode_transaksi'],
        'total_debit' => $transaksi['jumlah'],
        'total_kredit' => $transaksi['jumlah'],
        'status' => 'Posting', // Auto posting untuk transaksi simpanan
        'user_id' => $transaksi['user_id']
    ];
    
    // Insert jurnal header
    $db = getDbConnection();
    $stmt = $db->prepare("INSERT INTO jurnal (kode_jurnal, tanggal_jurnal, keterangan, referensi, total_debit, total_kredit, status, user_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    $result = $stmt->execute([
        $jurnal_data['kode_jurnal'],
        $jurnal_data['tanggal_jurnal'],
        $jurnal_data['keterangan'],
        $jurnal_data['referensi'],
        $jurnal_data['total_debit'],
        $jurnal_data['total_kredit'],
        $jurnal_data['status'],
        $jurnal_data['user_id']
    ]);
    
    if (!$result) {
        return false;
    }
    
    $jurnal_id = $db->lastInsertId();
    
    // Buat jurnal detail sesuai jenis transaksi
    if ($transaksi['jenis_transaksi'] == 'Setor Tunai') {
        // Setor tunai: Debit Kas/Bank, Kredit Rekening Simpanan
        $debit_akun = $transaksi['akun_debit'];
        $kredit_akun = $transaksi['akun_kredit'];
    } else if ($transaksi['jenis_transaksi'] == 'Tarik Tunai') {
        // Tarik tunai: Debit Rekening Simpanan, Kredit Kas/Bank
        $debit_akun = $transaksi['akun_kredit'];
        $kredit_akun = $transaksi['akun_debit'];
    } else {
        // Jenis transaksi lainnya
        $debit_akun = $transaksi['akun_debit'];
        $kredit_akun = $transaksi['akun_kredit'];
    }
    
    // Insert detail debit
    insertData('jurnal_detail', [
        'jurnal_id' => $jurnal_id,
        'kode_akun_id' => $debit_akun,
        'debit' => $transaksi['jumlah'],
        'kredit' => 0,
        'keterangan' => $transaksi['keterangan'],
        'referensi' => $transaksi['kode_transaksi']
    ]);
    
    // Insert detail kredit
    insertData('jurnal_detail', [
        'jurnal_id' => $jurnal_id,
        'kode_akun_id' => $kredit_akun,
        'debit' => 0,
        'kredit' => $transaksi['jumlah'],
        'keterangan' => $transaksi['keterangan'],
        'referensi' => $transaksi['kode_transaksi']
    ]);
    
    // Update saldo akun yang terlibat
    updateSaldoAkun($debit_akun);
    updateSaldoAkun($kredit_akun);
    
    return true;
}

/**
 * Generate jurnal otomatis untuk angsuran pembiayaan
 * @param int $angsuran_id ID angsuran
 * @return bool Status berhasil atau tidak
 */
function generateJurnalAngsuran($angsuran_id) {
    // Ambil data angsuran
    $angsuran = fetchSingle("
        SELECT a.*, p.nomor_pembiayaan, pp.akun_piutang, pp.akun_pendapatan_margin
        FROM angsuran a
        INNER JOIN pembiayaan p ON a.pembiayaan_id = p.id
        INNER JOIN produk_pembiayaan pp ON p.produk_pembiayaan_id = pp.id
        WHERE a.id = ? AND a.status = 'Lunas'
    ", [$angsuran_id]);
    
    if (!$angsuran) {
        error_log("Angsuran tidak ditemukan atau status bukan Lunas untuk ID: $angsuran_id");
        return false;
    }
    
    // Validasi akun yang akan digunakan
    if (empty($angsuran['akun_piutang']) || empty($angsuran['akun_pendapatan_margin'])) {
        error_log("Akun piutang atau pendapatan margin tidak ditemukan untuk angsuran ID: $angsuran_id");
        return false;
    }
    
    // Validasi bahwa akun ada dan aktif
    $akun_piutang_valid = fetchSingle("SELECT id FROM kode_akun WHERE id = ? AND is_active = 1", [$angsuran['akun_piutang']]);
    $akun_pendapatan_valid = fetchSingle("SELECT id FROM kode_akun WHERE id = ? AND is_active = 1", [$angsuran['akun_pendapatan_margin']]);
    
    if (!$akun_piutang_valid || !$akun_pendapatan_valid) {
        error_log("Akun piutang atau pendapatan margin tidak valid untuk angsuran ID: $angsuran_id");
        return false;
    }
    
    // Generate kode jurnal
    $kode_jurnal = 'JRN-ANG-' . date('Ymd') . '-' . str_pad($angsuran_id, 6, '0', STR_PAD_LEFT);
    
    // Total penerimaan
    $total_penerimaan = $angsuran['jumlah_pokok'] + $angsuran['jumlah_bunga'] + $angsuran['denda'];
    
    // Buat jurnal header
    $jurnal_data = [
        'kode_jurnal' => $kode_jurnal,
        'tanggal_jurnal' => $angsuran['tanggal_bayar'],
        'keterangan' => 'Penerimaan Angsuran Pembiayaan ' . $angsuran['nomor_pembiayaan'] . ' (' . $angsuran['kode_transaksi'] . ')',
        'referensi' => $angsuran['kode_transaksi'],
        'total_debit' => $total_penerimaan,
        'total_kredit' => $total_penerimaan,
        'status' => 'Posting',
        'user_id' => $angsuran['user_id']
    ];
    
    // Insert jurnal header
    $db = getDbConnection();
    $stmt = $db->prepare("INSERT INTO jurnal (kode_jurnal, tanggal_jurnal, keterangan, referensi, total_debit, total_kredit, status, user_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    $result = $stmt->execute([
        $jurnal_data['kode_jurnal'],
        $jurnal_data['tanggal_jurnal'],
        $jurnal_data['keterangan'],
        $jurnal_data['referensi'],
        $jurnal_data['total_debit'],
        $jurnal_data['total_kredit'],
        $jurnal_data['status'],
        $jurnal_data['user_id']
    ]);
    
    if (!$result) {
        return false;
    }
    
    $jurnal_id = $db->lastInsertId();
    
    // Debit: Kas/Bank (111) untuk total penerimaan
    insertData('jurnal_detail', [
        'jurnal_id' => $jurnal_id,
        'kode_akun_id' => 111, // Kas
        'debit' => $total_penerimaan,
        'kredit' => 0,
        'keterangan' => 'Penerimaan angsuran',
        'referensi' => $angsuran['kode_transaksi']
    ]);
    
    // Kredit: Piutang Pembiayaan (akun_piutang) untuk pokok
    insertData('jurnal_detail', [
        'jurnal_id' => $jurnal_id,
        'kode_akun_id' => $angsuran['akun_piutang'],
        'debit' => 0,
        'kredit' => $angsuran['jumlah_pokok'],
        'keterangan' => 'Pelunasan pokok pembiayaan',
        'referensi' => $angsuran['kode_transaksi']
    ]);
    
    // Kredit: Pendapatan Margin (akun_pendapatan_margin) untuk bunga
    if ($angsuran['jumlah_bunga'] > 0) {
        insertData('jurnal_detail', [
            'jurnal_id' => $jurnal_id,
            'kode_akun_id' => $angsuran['akun_pendapatan_margin'],
            'debit' => 0,
            'kredit' => $angsuran['jumlah_bunga'],
            'keterangan' => 'Pendapatan margin pembiayaan',
            'referensi' => $angsuran['kode_transaksi']
        ]);
    }
    
    // Kredit: Pendapatan Denda (411) untuk denda
    if ($angsuran['denda'] > 0) {
        insertData('jurnal_detail', [
            'jurnal_id' => $jurnal_id,
            'kode_akun_id' => 411, // Pendapatan Margin (gunakan untuk denda juga)
            'debit' => 0,
            'kredit' => $angsuran['denda'],
            'keterangan' => 'Pendapatan denda keterlambatan',
            'referensi' => $angsuran['kode_transaksi']
        ]);
    }
    
    // Update saldo akun yang terlibat
    updateSaldoAkun(111); // Kas
    updateSaldoAkun($angsuran['akun_piutang']); // Piutang
    updateSaldoAkun($angsuran['akun_pendapatan_margin']); // Pendapatan Margin
    
    if ($angsuran['denda'] > 0) {
        updateSaldoAkun(411); // Pendapatan Margin untuk denda
    }
    
    return true;
}

/**
 * Get last insert ID
 * @return int Last insert ID
 */
function getLastInsertId() {
    $db = getDbConnection();
    return $db->lastInsertId();
}

/**
 * Hitung dan update saldo akun berdasarkan semua transaksi
 * Fungsi utama untuk rekonsiliasi akuntansi
 * @return array Hasil rekonsiliasi
 */
function rekonsiliasiAkuntansi() {
    $hasil = [
        'status' => 'sukses',
        'pesan' => '',
        'detail' => []
    ];
    
    try {
        // 1. Update semua saldo akun dari jurnal
        $update_hasil = updateSemuaSaldoAkun();
        
        // 2. Generate jurnal untuk transaksi simpanan yang belum memiliki jurnal
        $transaksi_belum_jurnal = fetchAll("
            SELECT t.id 
            FROM transaksi t
            LEFT JOIN jurnal j ON j.referensi = t.kode_transaksi
            WHERE j.referensi IS NULL 
            AND t.status = 'Sukses'
            AND t.jenis_transaksi IN ('Setor Tunai', 'Tarik Tunai', 'Transfer Masuk', 'Transfer Keluar')
        ");
        
        $jurnal_transaksi_sukses = 0;
        foreach ($transaksi_belum_jurnal as $transaksi) {
            if (generateJurnalTransaksiSimpanan($transaksi['id'])) {
                $jurnal_transaksi_sukses++;
            }
        }
        
        // 3. Generate jurnal untuk angsuran yang belum memiliki jurnal
        $angsuran_belum_jurnal = fetchAll("
            SELECT a.id 
            FROM angsuran a
            LEFT JOIN jurnal j ON j.referensi = a.kode_transaksi
            WHERE j.referensi IS NULL 
            AND a.status = 'Lunas'
        ");
        
        $jurnal_angsuran_sukses = 0;
        foreach ($angsuran_belum_jurnal as $angsuran) {
            if (generateJurnalAngsuran($angsuran['id'])) {
                $jurnal_angsuran_sukses++;
            }
        }
        
        // 4. Update saldo akun lagi setelah generate jurnal
        $update_hasil_akhir = updateSemuaSaldoAkun();
        
        $hasil['detail'] = [
            'akun_diupdate' => $update_hasil['total'],
            'jurnal_transaksi_dibuat' => $jurnal_transaksi_sukses,
            'jurnal_angsuran_dibuat' => $jurnal_angsuran_sukses,
            'total_transaksi_belum_jurnal' => count($transaksi_belum_jurnal),
            'total_angsuran_belum_jurnal' => count($angsuran_belum_jurnal)
        ];
        
        $hasil['pesan'] = "Rekonsiliasi akuntansi selesai. " .
                         $update_hasil['total'] . " akun diupdate, " .
                         $jurnal_transaksi_sukses . " jurnal transaksi dibuat, " .
                         $jurnal_angsuran_sukses . " jurnal angsuran dibuat.";
        
    } catch (Exception $e) {
        $hasil['status'] = 'error';
        $hasil['pesan'] = 'Error: ' . $e->getMessage();
    }
    
    return $hasil;
}