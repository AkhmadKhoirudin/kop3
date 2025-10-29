# KSPPS Perambabulan Makmur Abadi (PMA)
## Aplikasi Sistem Simpan Pinjam

Aplikasi web untuk mengelola sistem simpan pinjam KSPPS (Koperasi Simpan Pinjam Pembiayaan Syariah) Perambabulan Makmur Abadi menggunakan PHP native, MySQL, dan Bootstrap.

### Fitur Utama

#### 1. Manajemen Anggota
- ✅ CRUD anggota dengan nomor anggota otomatis
- ✅ Data lengkap anggota (NIK, alamat, kontak, keluarga)
- ✅ Simpanan pokok & wajib standar
- ✅ Status keanggotaan (Aktif/Tidak Aktif/Keluar)

#### 2. Produk Simpanan
- ✅ TAMASKOP (Tabungan Masyarakat Koperasi)
- ✅ TAKOPNAS (Tabungan Koperasi Nasional)
- ✅ TAQORUB (Tabungan Qorban)
- ✅ TAHARA (Tabungan Haji dan Umrah)
- ✅ TAJIMROH (Tabungan Jemaah Haji dan Umrah)
- ✅ SIRATA (Simpanan Hari Tua)
- ✅ WADIAH YAD DHAMANAH
- ✅ WADIAH YAD AMANAH
- ✅ SIMJAKOP (Simpanan Jangka Panjang Koperasi)

#### 3. Produk Pembiayaan
- ✅ MURABAHAH (angsuran pokok + margin)
- ✅ MUSYARAKAH (nisbah/bagi hasil bulanan)

#### 4. Transaksi
- ✅ Setor tunai
- ✅ Tarik tunai
- ✅ Transfer internal
- ✅ Pembayaran angsuran
- ✅ Bagi hasil otomatis

#### 5. Potongan & Aturan
- ✅ Biaya admin Rp1.000/bulan (kecuali Wadiah & Berjangka)
- ✅ Infak 2% dari bagi hasil → dana_baitul_mal
- ✅ Pajak 10% atas bagi hasil ≥ Rp240.000 per bulan
- ✅ Penalti berjangka 0,5% bila cair sebelum jatuh tempo
- ✅ Tutup rekening: saldo ≤ Rp20.000 & tidak aktif 6 bulan
- ✅ Cetak rekening = Rp1.000/lembar (pendapatan)

#### 6. Autodebet & Cron Job
- ✅ Hitung & posting bagi hasil bulanan
- ✅ Potong infak & pajak otomatis
- ✅ Transfer neto ke rekening anggota
- ✅ Potong biaya admin bulanan otomatis
- ✅ Generate tagihan simpanan wajib
- ✅ Notifikasi email/file log

#### 7. Akuntansi
- ✅ Jurnal otomatis untuk setiap transaksi
- ✅ Mapping jurnal per transaksi
- ✅ Buku besar
- ✅ Neraca
- ✅ Laba rugi
- ✅ SHU tahunan

#### 8. Reporting
- ✅ Dashboard admin
- ✅ Laporan bulanan
- ✅ Laporan simpanan wajib belum bayar
- ✅ Laporan SHU tahunan (Simata)

#### 9. Keamanan
- ✅ Password bcrypt
- ✅ CSRF token
- ✅ Prepared statements
- ✅ Session management
- ✅ Input sanitization

### Persyaratan Sistem

- PHP 8.0 atau lebih baru
- MySQL 5.7 atau lebih baru
- Web Server (Apache/Nginx)
- Composer (opsional)
- Git (opsional)

### Instalasi

#### 1. Clone Repository
```bash
git clone https://github.com/username/kspps-pma.git
cd kspps-pma
```

#### 2. Copy File Environment
```bash
cp .env.example .env
```

#### 3. Konfigurasi Database
Edit file `.env` dan sesuaikan dengan konfigurasi database Anda:
```env
DB_HOST=localhost
DB_NAME=kspps_pma
DB_USER=root
DB_PASSWORD=your_password
DB_PORT=3306
```

#### 4. Buat Database
```sql
CREATE DATABASE kspps_pma CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

#### 5. Import Skema Database
```bash
mysql -u root -p kspps_pma < sql/schema.sql
```

#### 6. Konfigurasi Web Server
Untuk Apache, pastikan mod_rewrite diaktifkan dan buat virtual host:
```apache
<VirtualHost *:80>
    ServerName kspps-pma.local
    DocumentRoot /path/to/kspps-pma/public
    
    <Directory /path/to/kspps-pma/public>
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
```

Untuk Nginx:
```nginx
server {
    listen 80;
    server_name kspps-pma.local;
    root /path/to/kspps-pma/public;
    
    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }
    
    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.0-fpm.sock;
        fastcgi_index index.php;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        include fastcgi_params;
    }
}
```

#### 7. Set Permissions
```bash
chmod 755 -R .
chmod 777 logs/ cache/ uploads/ (jika ada)
```

#### 8. Setup Cron Job
Tambahkan ke crontab untuk menjalankan job bulanan:
```bash
# Jalankan setiap tanggal 1 pukul 00:01
1 0 1 * * /usr/bin/php /path/to/kspps-pma/cron/monthly-job.php >> /path/to/kspps-pma/logs/cron.log 2>&1

# Jalankan setiap hari pukul 00:01 untuk autodebet
1 0 * * * /usr/bin/php /path/to/kspps-pma/cron/daily-autodebet.php >> /path/to/kspps-pma/logs/cron.log 2>&1
```

### Struktur Folder

```
kspps-pma/
├── public/                 # Public files (web root)
│   ├── index.php          # Homepage
│   ├── login.php          # Login page
│   ├── dashboard.php      # Dashboard
│   ├── logout.php         # Logout
│   └── ...               # Other public pages
├── app/                   # Application logic
│   ├── helpers.php        # Helper functions
│   └── ...               # Other app files
├── config/                # Configuration files
│   ├── config.php         # Main configuration
│   └── ...               # Other config files
├── templates/             # Template files
│   ├── header.php         # Header template
│   └── footer.php         # Footer template
├── sql/                   # SQL files
│   └── schema.sql         # Database schema
├── cron/                  # Cron job files
│   ├── monthly-job.php    # Monthly job
│   └── daily-autodebet.php # Daily autodebet
├── logs/                  # Log files
└── README.md             # This file
```

### Akun Default

Setelah instalasi, Anda dapat login dengan akun default:

- **Username:** admin
- **Password:** password

**⚠️ Penting:** Ganti password default segera setelah login!

### Konfigurasi Email

Untuk mengaktifkan notifikasi email, edit file `.env`:

```env
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=your-email@gmail.com
MAIL_PASSWORD=your-app-password
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS=noreply@ksppspma.com
MAIL_FROM_NAME=KSPPS PMA
```

### Backup Database

Untuk backup database secara berkala:
```bash
mysqldump -u root -p kspps_pma > backup_kspps_pma_$(date +%Y%m%d_%H%M%S).sql
```

### Troubleshooting

#### Error: "Connection failed"
- Pastikan MySQL berjalan
- Cek konfigurasi database di file `.env`
- Pastikan user dan password database benar

#### Error: "Permission denied"
- Set permission folder `logs/` dan `cache/` ke 777
- Pastikan web server punya akses ke folder project

#### Error: "CSRF token invalid"
- Clear browser cache dan cookies
- Pastikan session berjalan dengan baik

### Pengembangan

Untuk kontribusi atau pengembangan lebih lanjut:

1. Fork repository
2. Buat branch fitur baru
3. Commit perubahan
4. Push ke branch
5. Buat Pull Request

### Lisensi

Aplikasi ini dikembangkan untuk KSPPS Perambabulan Makmur Abadi dan dapat digunakan secara gratis.

### Kontak

Untuk pertanyaan atau bantuan:
- Email: support@ksppspma.com
- WhatsApp: +62 8xx-xxxx-xxxx

### Changelog

#### v1.0.0 (2024-01-01)
- Initial release
- Fitur dasar simpan pinjam
- Sistem akuntansi
- Reporting

---

**KSPPS Perambabulan Makmur Abadi**  
*Melayani dengan Ihsan, Berkah untuk Semua*




run 
php -S localhost:8000 -t public