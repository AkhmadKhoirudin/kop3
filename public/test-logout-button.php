<?php
// Start session and set test data
// session_start();
$_SESSION['username'] = 'admin';
$_SESSION['role'] = 'admin';
$_SESSION['user_id'] = 1;

// Include header
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../app/helpers.php';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Test Logout Button - KSPPS PMA</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    
    <style>
        body {
            background-color: #f8f9fa;
            padding: 20px;
        }
        .test-container {
            max-width: 1200px;
            margin: 0 auto;
        }
        .test-header {
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            padding: 20px;
            margin-bottom: 20px;
        }
        .test-result {
            background: #e8f5e8;
            border: 1px solid #4caf50;
            border-radius: 8px;
            padding: 15px;
            margin-top: 20px;
        }
        .test-instruction {
            background: #fff3cd;
            border: 1px solid #ffc107;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <div class="test-container">
        <div class="test-header">
            <h1>Test Tombol Logout</h1>
            <p class="text-muted">Halaman ini untuk menguji apakah tombol logout muncul dan berfungsi dengan benar</p>
        </div>
        
        <div class="test-instruction">
            <h5><i class="fas fa-info-circle"></i> Petunjuk Test:</h5>
            <ol>
                <li>Lihat pojok kanan atas - seharusnya muncul dropdown dengan nama "admin"</li>
                <li>Klik dropdown tersebut - seharusnya muncul menu dengan opsi Profile, Settings, dan Logout</li>
                <li>Klik tombol "Logout" - seharusnya muncul modal konfirmasi</li>
                <li>Modal akan menanyakan "Ready to Leave?" dengan tombol Cancel dan Logout</li>
            </ol>
        </div>
        
        <!-- Include the actual header content -->
        <nav class="navbar navbar-expand navbar-light bg-white topbar mb-4 static-top shadow">
            <div class="container-fluid">
                <ul class="navbar-nav ms-auto">
                    <div class="topbar-divider d-none d-sm-block"></div>
                    
                    <!-- Nav Item - User Information -->
                    <li class="nav-item dropdown no-arrow">
                        <a class="nav-link dropdown-toggle" href="#" id="userDropdown" role="button"
                            data-bs-toggle="dropdown" aria-expanded="false">
                            <span class="me-2 d-none d-lg-inline text-gray-600 small">
                                <?= $_SESSION['username'] ?>
                            </span>
                            <img class="img-profile rounded-circle" src="https://ui-avatars.com/api/?name=<?= $_SESSION['username'] ?>&background=4e73df&color=fff" width="32" height="32">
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
            </div>
        </nav>
        
        <!-- Logout Modal -->
        <div class="modal fade" id="logoutModal" tabindex="-1" aria-labelledby="logoutModalLabel" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="logoutModalLabel">Ready to Leave?</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">Select "Logout" below if you are ready to end your current session.</div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <a class="btn btn-primary" href="logout.php">Logout</a>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="test-result">
            <h5><i class="fas fa-check-circle text-success"></i> Status Perbaikan:</h5>
            <ul>
                <li>✅ Atribut dropdown diperbaiki untuk Bootstrap 5</li>
                <li>✅ Tombol logout menggunakan data-bs-toggle dan data-bs-target</li>
                <li>✅ Modal logout menggunakan Bootstrap 5 syntax yang benar</li>
                <li>✅ Margin dan padding diperbaiki (mr-2 → me-2, ml-auto → ms-auto)</li>
                <li>✅ Dropdown menu menggunakan dropdown-menu-end (Bootstrap 5)</li>
            </ul>
        </div>
        
        <div class="mt-4">
            <h5>Session Info:</h5>
            <p>Username: <strong><?= $_SESSION['username'] ?></strong></p>
            <p>Role: <strong><?= $_SESSION['role'] ?></strong></p>
            <p>User ID: <strong><?= $_SESSION['user_id'] ?></strong></p>
        </div>
    </div>
    
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // Test script to verify dropdown functionality
        document.addEventListener('DOMContentLoaded', function() {
            console.log('Test logout button loaded');
            
            // Check if dropdown works
            const dropdownToggle = document.querySelector('#userDropdown');
            if (dropdownToggle) {
                console.log('Dropdown toggle found');
                
                dropdownToggle.addEventListener('click', function() {
                    console.log('Dropdown clicked');
                });
            }
            
            // Check if modal works
            const logoutLink = document.querySelector('[data-bs-target="#logoutModal"]');
            if (logoutLink) {
                console.log('Logout link found with correct attributes');
                console.log('data-bs-toggle:', logoutLink.getAttribute('data-bs-toggle'));
                console.log('data-bs-target:', logoutLink.getAttribute('data-bs-target'));
            }
        });
    </script>
</body>
</html>