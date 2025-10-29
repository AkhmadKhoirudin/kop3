<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../app/helpers.php';

// session_start();
$_SESSION['username'] = 'admin';
$_SESSION['role'] = 'admin';

$page_title = 'Status Data Penarikan';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title><?= $page_title ?> - <?= APP_NAME ?></title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    
    <style>
        .status-card {
            border: 1px solid #dee2e6;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
            background: white;
        }
        .status-ok {
            border-color: #28a745;
            background-color: #d4edda;
        }
        .status-info {
            border-color: #17a2b8;
            background-color: #d1ecf1;
        }
        .feature-list {
            list-style: none;
            padding: 0;
        }
        .feature-list li {
            padding: 8px 0;
            border-bottom: 1px solid #f8f9fa;
        }
        .feature-list li:last-child {
            border-bottom: none;
        }
        .feature-list li i {
            margin-right: 10px;
        }
    </style>
</head>
<body>
    <div class="container mt-5">
        <div class="row">
            <div class="col-12">
                <h1 class="text-center mb-4">
                    <i class="fas fa-info-circle text-info"></i> 
                    Status Data Penarikan
                </h1>
                
                <div class="status-card status-ok">
                    <h4><i class="fas fa-check-circle text-success"></i> ✅ Fitur Penarikan Sudah Tersedia</h4>
                    <p class="mb-3">Sistem sudah memiliki fitur penarikan tunai yang lengkap:</p>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <h5>Menu Penarikan di Sidebar:</h5>
                            <ul class="feature-list">
                                <li><i class="fas fa-wallet text-warning"></i> <strong>Simpanan → Tarik Tunai</strong></li>
                                <li><i class="fas fa-chart-bar text-info"></i> <strong>Laporan → Laporan Simpanan</strong></li>
                                <li><i class="fas fa-tachometer-alt text-primary"></i> <strong>Dashboard → Statistik Penarikan</strong></li>
                            </ul>
                        </div>
                        <div class="col-md-6">
                            <h5>Fitur yang Tersedia:</h5>
                            <ul class="feature-list">
                                <li><i class="fas fa-user text-primary"></i> Form penarikan dengan pilihan anggota</li>
                                <li><i class="fas fa-credit-card text-success"></i> Pilih rekening simpanan otomatis</li>
                                <li><i class="fas fa-calculator text-warning"></i> Validasi saldo sebelum penarikan</li>
                                <li><i class="fas fa-calendar text-info"></i> Tanggal transaksi otomatis</li>
                                <li><i class="fas fa-file-alt text-secondary"></i> Keterangan transaksi</li>
                            </ul>
                        </div>
                    </div>
                </div>
                
                <div class="status-card status-info">
                    <h4><i class="fas fa-chart-line text-info"></i> 📊 Data Penarikan di Laporan</h4>
                    <p>Data penarikan tersedia di berbagai laporan:</p>
                    <ul>
                        <li><strong>Laporan Simpanan:</strong> Menampilkan total penarikan per rekening</li>
                        <li><strong>Laporan Transaksi:</strong> Menampilkan detail transaksi penarikan</li>
                        <li><strong>Laporan Dashboard:</strong> Menampilkan statistik penarikan harian/bulanan</li>
                    </ul>
                </div>
                
                <div class="status-card">
                    <h4><i class="fas fa-link text-primary"></i> 🔗 Link Menu Penarikan</h4>
                    <div class="alert alert-success">
                        <strong>Menu Utama:</strong> 
                        <code>transaksi-tarik.php</code> - Form penarikan tunai
                    </div>
                    <div class="alert alert-info">
                        <strong>API Pendukung:</strong> 
                        <code>api/get-rekening.php</code> - Mengambil data rekening berdasarkan anggota
                    </div>
                </div>
                
                <div class="text-center mt-4">
                    <a href="transaksi-tarik.php" class="btn btn-warning btn-lg">
                        <i class="fas fa-minus-circle"></i> Buka Form Penarikan
                    </a>
                    <a href="laporan-simpanan.php" class="btn btn-info btn-lg ms-2">
                        <i class="fas fa-chart-bar"></i> Lihat Laporan Penarikan
                    </a>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>