<?php
/**
 * Skrip instalasi database untuk KSPPS PMA (Force Mode)
 * Digunakan untuk membuat database dan tabel yang diperlukan
 * Otomatis menghapus database lama jika ada
 */

echo "=== Instalasi Database KSPPS PMA (Force Mode) ===\n";
echo "Memulai proses instalasi...\n\n";

// Konfigurasi koneksi MySQL
$host = 'localhost';
$username = 'root';
$password = '';
$database = 'kspps_pma';
$port = 3306;

try {
    // Koneksi ke MySQL tanpa database tertentu
    echo "1. Menghubungkan ke server MySQL...\n";
    $pdo = new PDO("mysql:host=$host;port=$port", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    echo "   ✓ Koneksi berhasil\n";

    // Hapus database jika sudah ada
    echo "\n2. Menghapus database lama jika ada...\n";
    $pdo->exec("DROP DATABASE IF EXISTS `$database`");
    echo "   ✓ Database lama dihapus (jika ada)\n";

    // Buat database baru
    echo "\n3. Membuat database '$database'...\n";
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `$database` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    echo "   ✓ Database berhasil dibuat\n";

    // Gunakan database yang baru dibuat
    $pdo->exec("USE `$database`");

    // Baca file schema.sql
    echo "\n4. Membaca file schema...\n";
    $schemaFile = __DIR__ . '/sql/schema.sql';
    if (!file_exists($schemaFile)) {
        throw new Exception("File schema.sql tidak ditemukan di folder sql/");
    }
    
    $sql = file_get_contents($schemaFile);
    echo "   ✓ File schema.sql berhasil dibaca\n";

    // Eksekusi SQL per statement
    echo "\n5. Mengeksekusi schema database...\n";
    
    // Hapus komentar dan pisahkan per statement SQL
    $lines = explode("\n", $sql);
    $cleanSql = '';
    
    foreach ($lines as $line) {
        // Hapus komentar single line
        if (strpos(trim($line), '--') === 0) {
            continue;
        }
        $cleanSql .= $line . "\n";
    }
    
    // Pisahkan per statement SQL
    $statements = array_filter(array_map('trim', explode(';', $cleanSql)));
    
    $successCount = 0;
    $errorCount = 0;
    
    // Kelompokkan statement berdasarkan tipe
    $createStatements = [];
    $insertStatements = [];
    $alterStatements = [];
    $otherStatements = [];
    
    foreach ($statements as $statement) {
        if (empty($statement)) {
            continue;
        }
        
        $upperStatement = strtoupper($statement);
        if (strpos($upperStatement, 'CREATE TABLE') !== false) {
            $createStatements[] = $statement;
        } elseif (strpos($upperStatement, 'INSERT INTO') !== false) {
            $insertStatements[] = $statement;
        } elseif (strpos($upperStatement, 'ALTER TABLE') !== false) {
            $alterStatements[] = $statement;
        } else {
            $otherStatements[] = $statement;
        }
    }
    
    // Eksekusi dalam urutan yang benar: OTHER -> CREATE -> INSERT -> ALTER
    echo "   - Eksekusi statement awal...\n";
    foreach ($otherStatements as $index => $statement) {
        try {
            $pdo->exec($statement);
            $successCount++;
        } catch (PDOException $e) {
            $errorCount++;
            echo "   ✗ Statement awal " . ($index + 1) . " gagal: " . $e->getMessage() . "\n";
        }
    }
    
    echo "   - Membuat tabel...\n";
    foreach ($createStatements as $index => $statement) {
        try {
            $pdo->exec($statement);
            $successCount++;
            echo "   ✓ CREATE TABLE berhasil\n";
        } catch (PDOException $e) {
            $errorCount++;
            echo "   ✗ CREATE TABLE gagal: " . $e->getMessage() . "\n";
        }
    }
    
    echo "   - Menambah data default...\n";
    foreach ($insertStatements as $index => $statement) {
        try {
            $pdo->exec($statement);
            $successCount++;
            echo "   ✓ INSERT berhasil\n";
        } catch (PDOException $e) {
            $errorCount++;
            echo "   ✗ INSERT gagal: " . $e->getMessage() . "\n";
        }
    }
    
    echo "   - Menambah constraint...\n";
    foreach ($alterStatements as $index => $statement) {
        try {
            $pdo->exec($statement);
            $successCount++;
            echo "   ✓ ALTER TABLE berhasil\n";
        } catch (PDOException $e) {
            $errorCount++;
            echo "   ✗ ALTER TABLE gagal: " . $e->getMessage() . "\n";
        }
    }
    
    echo "\n6. Ringkasan hasil:\n";
    echo "   - Total statement berhasil: $successCount\n";
    echo "   - Total statement gagal: $errorCount\n";
    
    if ($errorCount > 0) {
        echo "   ! Beberapa statement mengalami kesalahan, silakan cek log di atas\n";
    } else {
        echo "   ✓ Semua statement berhasil dieksekusi\n";
    }

    // Verifikasi tabel yang dibuat
    echo "\n7. Memverifikasi tabel yang dibuat...\n";
    $tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
    
    echo "   Tabel yang berhasil dibuat:\n";
    foreach ($tables as $table) {
        echo "   - $table\n";
    }
    
    echo "\n=== Instalasi Selesai ===\n";
    echo "Database '$database' berhasil diinstal dengan " . count($tables) . " tabel.\n";
    echo "Anda sekarang dapat menggunakan aplikasi KSPPS PMA.\n";
    echo "\nDefault login:\n";
    echo "Username: admin\n";
    echo "Password: password\n";

} catch (PDOException $e) {
    echo "\n✗ Error: " . $e->getMessage() . "\n";
    echo "\nPastikan:\n";
    echo "- MySQL server sedang berjalan\n";
    echo "- Username dan password MySQL benar\n";
    echo "- Port MySQL benar (default: 3306)\n";
    exit(1);
} catch (Exception $e) {
    echo "\n✗ Error: " . $e->getMessage() . "\n";
    exit(1);
}
?>