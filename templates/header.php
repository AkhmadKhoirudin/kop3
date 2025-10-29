<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <meta name="description" content="KSPPS Perambabulan Makmur Abadi - Sistem Simpan Pinjam">
    <meta name="author" content="KSPPS PMA">
    
    <title><?= isset($page_title) ? $page_title . ' - ' : '' ?><?= APP_NAME ?></title>
    
    <!-- Custom fonts for this template-->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet" type="text/css">
    <link href="https://fonts.googleapis.com/css?family=Nunito:200,200i,300,300i,400,400i,600,600i,700,700i,800,800i,900,900i" rel="stylesheet">
    
    <!-- Custom styles for this template-->
    <link href="https://cdn.jsdelivr.net/npm/startbootstrap-sb-admin-2@4.1.4/css/sb-admin-2.min.css" rel="stylesheet">
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- DataTables CSS -->
    <link href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    
    <!-- Custom CSS -->
    <style>
        .sidebar-dark .nav-item .nav-link {
            color: rgba(255,255,255,.8);
        }
        .sidebar-dark .nav-item .nav-link:hover {
            color: #fff;
        }
        .bg-gradient-primary {
            background-color: #4e73df;
            background-image: linear-gradient(180deg,#4e73df 10%,#224abe 100%);
            background-size: cover;
        }
        .card-header {
            background-color: #f8f9fc;
            border-bottom: 1px solid #e3e6f0;
        }
        .table-responsive {
            border-radius: 0.35rem;
        }
        .btn-group-sm > .btn, .btn-sm {
            padding: 0.25rem 0.5rem;
            font-size: 0.875rem;
            line-height: 1.5;
            border-radius: 0.2rem;
        }
        .badge {
            font-size: 0.75rem;
            font-weight: 600;
        }
        .form-control:focus {
            border-color: #4e73df;
            box-shadow: 0 0 0 0.2rem rgba(78, 115, 223, 0.25);
        }
        .alert {
            border-radius: 0.5rem;
        }
    </style>
</head>

<body id="page-top">
    <!-- Page Wrapper -->
    <div id="wrapper">

        <!-- Sidebar -->
        <ul class="navbar-nav bg-gradient-primary sidebar sidebar-dark accordion" id="accordionSidebar">

            <!-- Sidebar - Brand -->
            <a class="sidebar-brand d-flex align-items-center justify-content-center" href="dashboard.php">
                <div class="sidebar-brand-icon">
                    <!-- <img src="images/logo-koperasi.png" alt="Logo Koperasi" style="width: 40px; height: 40px; object-fit: contain;"> -->
                </div>
                <div class="sidebar-brand-text mx-3">KSPPS PMA</div>
            </a>

            <!-- Divider -->
            <hr class="sidebar-divider my-0">

            <!-- Nav Item - Dashboard -->
            <li class="nav-item <?= basename($_SERVER['PHP_SELF']) === 'dashboard.php' ? 'active' : '' ?>">
                <a class="nav-link" href="dashboard.php">
                    <i class="fas fa-fw fa-tachometer-alt"></i>
                    <span>Dashboard</span></a>
            </li>

            <!-- Divider -->
            <hr class="sidebar-divider">

            <!-- Heading -->
            <div class="sidebar-heading">
                Master Data
            </div>

            <!-- Nav Item - Anggota -->
            <li class="nav-item <?= strpos($_SERVER['PHP_SELF'], 'anggota') !== false ? 'active' : '' ?>">
                <a class="nav-link" href="anggota-list.php">
                    <i class="fas fa-fw fa-users"></i>
                    <span>Data Anggota</span></a>
            </li>

            <!-- Nav Item - Produk Simpanan -->
            <li class="nav-item <?= strpos($_SERVER['PHP_SELF'], 'produk-simpanan') !== false ? 'active' : '' ?>">
                <a class="nav-link" href="produk-simpanan-list.php">
                    <i class="fas fa-fw fa-piggy-bank"></i>
                    <span>Produk Simpanan</span></a>
            </li>

            <!-- Nav Item - Produk Pembiayaan -->
            <li class="nav-item <?= strpos($_SERVER['PHP_SELF'], 'produk-pembiayaan') !== false ? 'active' : '' ?>">
                <a class="nav-link" href="produk-pembiayaan-list.php">
                    <i class="fas fa-fw fa-hand-holding-usd"></i>
                    <span>Produk Pembiayaan</span></a>
            </li>

            <!-- Divider -->
            <hr class="sidebar-divider">

            <!-- Heading -->
            <div class="sidebar-heading">
                Transaksi
            </div>


            <!-- Nav Item - Simpanan -->
            <li class="nav-item <?= (strpos($_SERVER['PHP_SELF'], 'simpanan') !== false || strpos($_SERVER['PHP_SELF'], 'penarikan') !== false || strpos($_SERVER['PHP_SELF'], 'tarik') !== false) ? 'active' : '' ?>">
                <a class="nav-link collapsed" href="#" data-bs-toggle="collapse" data-bs-target="#collapseSimpanan"
                    aria-expanded="false">
                    <i class="fas fa-fw fa-wallet"></i>
                    <span>Simpanan</span>
                </a>
                <div id="collapseSimpanan" class="collapse" aria-labelledby="headingSimpanan" data-bs-parent="#accordionSidebar">
                    <div class="bg-white py-2 collapse-inner rounded">
                        <h6 class="collapse-header">Menu Simpanan:</h6>
                        <a class="collapse-item" href="simpanan-baru.php">Simpanan Baru</a>
                        <a class="collapse-item" href="transaksi-setor.php">Setor Tunai</a>
                        <a class="collapse-item" href="transaksi-tarik.php">Tarik Tunai</a>
                        <a class="collapse-item" href="transaksi-list.php">Daftar Transaksi</a>
                        <a class="collapse-item" href="data-penarikan.php">Data Penarikan</a>
                        <a class="collapse-item" href="simpanan-list.php">Data Simpanan</a>
                    </div>
                </div>
            </li>

            <!-- Nav Item - Pembiayaan -->
            <li class="nav-item <?= strpos($_SERVER['PHP_SELF'], 'pembiayaan') !== false ? 'active' : '' ?>">
                <a class="nav-link collapsed" href="#" data-bs-toggle="collapse" data-bs-target="#collapsePembiayaan"
                    aria-expanded="false">
                    <i class="fas fa-fw fa-hand-holding-usd"></i>
                    <span>Pembiayaan</span>
                </a>
                <div id="collapsePembiayaan" class="collapse" aria-labelledby="headingPembiayaan" data-bs-parent="#accordionSidebar">
                    <div class="bg-white py-2 collapse-inner rounded">
                        <h6 class="collapse-header">Menu Pembiayaan:</h6>
                        <a class="collapse-item" href="pembiayaan-tambah.php">Pembiayaan Baru</a>
                        <a class="collapse-item" href="pembiayaan-list.php">Data Pembiayaan</a>
                        <a class="collapse-item" href="angsuran-bayar.php">Bayar Angsuran</a>
                        <a class="collapse-item" href="angsuran-list.php">Data Angsuran</a>
                    </div>
                </div>
            </li>

            <!-- Divider -->
            <hr class="sidebar-divider">

            <!-- Heading -->
            <div class="sidebar-heading">
                Laporan
            </div>

            <!-- Nav Item - Laporan -->
            <li class="nav-item <?= strpos($_SERVER['PHP_SELF'], 'laporan') !== false ? 'active' : '' ?>">
                <a class="nav-link collapsed" href="#" data-bs-toggle="collapse" data-bs-target="#collapseLaporan"
                    aria-expanded="false">
                    <i class="fas fa-fw fa-chart-bar"></i>
                    <span>Laporan</span>
                </a>
                <div id="collapseLaporan" class="collapse" aria-labelledby="headingLaporan" data-bs-parent="#accordionSidebar">
                    <div class="bg-white py-2 collapse-inner rounded">
                        <h6 class="collapse-header">Menu Laporan:</h6>
                        <a class="collapse-item" href="laporan-dashboard.php">Dashboard Laporan</a>
                        <a class="collapse-item" href="laporan-transaksi.php">Laporan Transaksi</a>
                        <a class="collapse-item" href="laporan-simpanan.php">Laporan Simpanan</a>
                        <a class="collapse-item" href="laporan-pembiayaan.php">Laporan Pembiayaan</a>
                        <a class="collapse-item" href="laporan-anggota.php">Laporan Anggota</a>
                        <a class="collapse-item" href="laporan-jurnal.php">Laporan Jurnal</a>
                        <a class="collapse-item" href="laporan-shu.php">Laporan SHU</a>
                    </div>
                </div>
            </li>

            <!-- Nav Item - Akuntansi -->
            <li class="nav-item <?= (strpos($_SERVER['PHP_SELF'], 'kode-akun') !== false || strpos($_SERVER['PHP_SELF'], 'jurnal') !== false || strpos($_SERVER['PHP_SELF'], 'buku-besar') !== false || strpos($_SERVER['PHP_SELF'], 'neraca') !== false || strpos($_SERVER['PHP_SELF'], 'laba-rugi') !== false || strpos($_SERVER['PHP_SELF'], 'rekonsiliasi') !== false) ? 'active' : '' ?>">
                <a class="nav-link collapsed" href="#" data-bs-toggle="collapse" data-bs-target="#collapseAkuntansi"
                    aria-expanded="false">
                    <i class="fas fa-fw fa-calculator"></i>
                    <span>Akuntansi</span>
                </a>
                <div id="collapseAkuntansi" class="collapse" aria-labelledby="headingAkuntansi" data-bs-parent="#accordionSidebar">
                    <div class="bg-white py-2 collapse-inner rounded">
                        <h6 class="collapse-header">Menu Akuntansi:</h6>
                        <a class="collapse-item" href="kode-akun-list.php">Kode Akun</a>
                        <a class="collapse-item" href="jurnal-list.php">Jurnal Umum</a>
                        <a class="collapse-item" href="buku-besar.php">Buku Besar</a>
                        <a class="collapse-item" href="neraca.php">Neraca</a>
                        <a class="collapse-item" href="laba-rugi.php">Laba Rugi</a>
                        <a class="collapse-item" href="rekonsiliasi-akuntansi.php">
                            <i class="fas fa-sync-alt fa-sm fa-fw mr-2"></i>Rekonsiliasi
                        </a>
                    </div>
                </div>
            </li>

            <?php if (isAdmin()): ?>
            <!-- Divider -->
            <hr class="sidebar-divider">

            <!-- Heading -->
            <div class="sidebar-heading">
                Administrator
            </div>

            <!-- Nav Item - Users -->
            <li class="nav-item <?= strpos($_SERVER['PHP_SELF'], 'users') !== false ? 'active' : '' ?>">
                <a class="nav-link" href="users-list.php">
                    <i class="fas fa-fw fa-user-cog"></i>
                    <span>Manajemen User</span></a>
            </li>

            <!-- Nav Item - Settings -->
            <li class="nav-item <?= strpos($_SERVER['PHP_SELF'], 'settings') !== false ? 'active' : '' ?>">
                <a class="nav-link" href="settings.php">
                    <i class="fas fa-fw fa-cogs"></i>
                    <span>Pengaturan</span></a>
            </li>
            <?php endif; ?>

            <!-- Divider -->
            <hr class="sidebar-divider d-none d-md-block">

            <!-- Sidebar Toggler (Sidebar) -->
            <div class="text-center d-none d-md-inline">
                <button class="rounded-circle border-0" id="sidebarToggle"></button>
            </div>

        </ul>
        <!-- End of Sidebar -->

        <!-- Content Wrapper -->
        <div id="content-wrapper" class="d-flex flex-column">

            <!-- Main Content -->
            <div id="content">

                <!-- Topbar -->
                <nav class="navbar navbar-expand navbar-light bg-white topbar mb-4 static-top shadow">

                    <!-- Logo Koperasi di Topbar -->
                    <div class="d-flex align-items-center ms-3">
                        <img src="images/logo-koperasi-indonesia.jpg" alt="Logo Koperasi" style="width: 35px; height: 35px; object-fit: contain; margin-right: 10px;">
                        <span class="text-primary fw-bold d-none d-lg-inline">KSPPS Perambulan Makmur Abadi</span>
                    </div>

                    <!-- Sidebar Toggle (Topbar) -->
                    <button id="sidebarToggleTop" class="btn btn-link d-md-none rounded-circle me-3">
                        <i class="fa fa-bars"></i>
                    </button>

                    <!-- Topbar Navbar -->
                    <ul class="navbar-nav ms-auto">

                        <!-- Nav Item - Alerts -->
                        <li class="nav-item dropdown no-arrow mx-1">
                            <a class="nav-link dropdown-toggle" href="#" id="alertsDropdown" role="button"
                                data-bs-toggle="dropdown" aria-expanded="false">
                                <i class="fas fa-bell fa-fw"></i>
                                <!-- Counter - Alerts -->
                                <span class="badge badge-danger badge-counter">3+</span>
                            </a>
                            <!-- Dropdown - Alerts -->
                            <div class="dropdown-list dropdown-menu dropdown-menu-end shadow animated--grow-in"
                                aria-labelledby="alertsDropdown">
                                <h6 class="dropdown-header">
                                    Pemberitahuan
                                </h6>
                                <a class="dropdown-item d-flex align-items-center" href="#">
                                    <div class="me-3">
                                        <div class="icon-circle bg-primary">
                                            <i class="fas fa-file-alt text-white"></i>
                                        </div>
                                    </div>
                                    <div>
                                        <div class="small text-gray-500">Hari ini</div>
                                        <span class="fw-bold">3 anggota belum bayar simpanan wajib</span>
                                    </div>
                                </a>
                                <a class="dropdown-item text-center small text-gray-500" href="#">Lihat semua pemberitahuan</a>
                            </div>
                        </li>

                        <div class="topbar-divider d-none d-sm-block"></div>

                        <!-- Nav Item - User Information -->
                        <li class="nav-item dropdown no-arrow">
                            <a class="nav-link dropdown-toggle" href="#" id="userDropdown" role="button"
                                data-bs-toggle="dropdown" aria-expanded="false">
                                <span class="me-2 d-none d-lg-inline text-gray-600 small">
                                    <?= $_SESSION['username'] ?>
                                </span>
                                <img class="img-profile rounded-circle" src="https://ui-avatars.com/api/?name=<?= $_SESSION['username'] ?>&background=4e73df&color=fff">
                            </a>
                            <!-- Dropdown - User Information -->
                            <div class="dropdown-menu dropdown-menu-end shadow animated--grow-in"
                                aria-labelledby="userDropdown">
                                <a class="dropdown-item" href="profile.php">
                                    <i class="fas fa-user fa-sm fa-fw me-2 text-gray-400"></i>
                                    Profile
                                </a>
                                <a class="dropdown-item" href="settings.php">
                                    <i class="fas fa-cogs fa-sm fa-fw me-2 text-gray-400"></i>
                                    Settings
                                </a>
                                <div class="dropdown-divider"></div>
                                <a class="dropdown-item" href="#" data-bs-toggle="modal" data-bs-target="#logoutModal">
                                    <i class="fas fa-sign-out-alt fa-sm fa-fw me-2 text-gray-400"></i>
                                    Logout
                                </a>
                            </div>
                        </li>

                    </ul>

                </nav>
                <!-- End of Topbar -->

                <!-- Begin Page Content -->
                <div class="container-fluid">
                    
                    <!-- Alert Messages -->
                    <?php showAlert(); ?>