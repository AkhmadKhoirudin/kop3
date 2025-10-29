<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../app/helpers.php';

// Check if user is logged in and has admin role
requireAdmin();

$page_title = 'Pengaturan Aplikasi';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate CSRF token
    if (!isset($_POST['csrf_token']) || !validateCsrfToken($_POST['csrf_token'])) {
        setAlert('error', 'Token CSRF tidak valid.');
        header('Location: settings.php');
        exit;
    }

    // Get form data
    $app_name = sanitize($_POST['app_name'] ?? '');
    $app_url = sanitize($_POST['app_url'] ?? '');
    $mail_host = sanitize($_POST['mail_host'] ?? '');
    $mail_port = sanitizeNumber($_POST['mail_port'] ?? '');
    $mail_username = sanitize($_POST['mail_username'] ?? '');
    $mail_password = sanitize($_POST['mail_password'] ?? '');
    $mail_from_address = sanitize($_POST['mail_from_address'] ?? '');
    $mail_from_name = sanitize($_POST['mail_from_name'] ?? '');
    
    // Financial settings
    $admin_fee_monthly = sanitizeDecimal($_POST['admin_fee_monthly'] ?? '');
    $infak_percentage = sanitizeDecimal($_POST['infak_percentage'] ?? '');
    $tax_percentage = sanitizeDecimal($_POST['tax_percentage'] ?? '');
    $tax_threshold = sanitizeDecimal($_POST['tax_threshold'] ?? '');
    $penalty_percentage = sanitizeDecimal($_POST['penalty_percentage'] ?? '');
    $account_closure_balance = sanitizeDecimal($_POST['account_closure_balance'] ?? '');
    $account_closure_months = sanitizeNumber($_POST['account_closure_months'] ?? '');
    $statement_fee = sanitizeDecimal($_POST['statement_fee'] ?? '');

    // Validate required fields
    if (empty($app_name) || empty($app_url)) {
        setAlert('error', 'Nama aplikasi dan URL harus diisi.');
    } elseif (!isValidEmail($mail_from_address)) {
        setAlert('error', 'Email pengirim tidak valid.');
    } else {
        // Update .env file
        $env_content = "# KSPPS PMA Configuration\n";
        $env_content .= "# Generated on " . date('Y-m-d H:i:s') . "\n\n";
        
        $env_content .= "DB_HOST=" . DB_HOST . "\n";
        $env_content .= "DB_NAME=" . DB_NAME . "\n";
        $env_content .= "DB_USER=" . DB_USER . "\n";
        $env_content .= "DB_PASSWORD=" . DB_PASSWORD . "\n";
        $env_content .= "DB_PORT=" . DB_PORT . "\n\n";
        
        $env_content .= "APP_NAME=" . $app_name . "\n";
        $env_content .= "APP_URL=" . $app_url . "\n";
        $env_content .= "APP_ENV=" . APP_ENV . "\n";
        $env_content .= "APP_DEBUG=" . APP_DEBUG . "\n\n";
        
        $env_content .= "MAIL_HOST=" . $mail_host . "\n";
        $env_content .= "MAIL_PORT=" . $mail_port . "\n";
        $env_content .= "MAIL_USERNAME=" . $mail_username . "\n";
        $env_content .= "MAIL_PASSWORD=" . $mail_password . "\n";
        $env_content .= "MAIL_ENCRYPTION=tls\n";
        $env_content .= "MAIL_FROM_ADDRESS=" . $mail_from_address . "\n";
        $env_content .= "MAIL_FROM_NAME=" . $mail_from_name . "\n\n";
        
        $env_content .= "CSRF_TOKEN_NAME=" . CSRF_TOKEN_NAME . "\n";
        $env_content .= "SESSION_NAME=" . SESSION_NAME . "\n\n";
        
        $env_content .= "ADMIN_FEE_MONTHLY=" . $admin_fee_monthly . "\n";
        $env_content .= "INFAK_PERCENTAGE=" . $infak_percentage . "\n";
        $env_content .= "TAX_PERCENTAGE=" . $tax_percentage . "\n";
        $env_content .= "TAX_THRESHOLD=" . $tax_threshold . "\n";
        $env_content .= "PENALTY_PERCENTAGE=" . $penalty_percentage . "\n";
        $env_content .= "ACCOUNT_CLOSURE_BALANCE=" . $account_closure_balance . "\n";
        $env_content .= "ACCOUNT_CLOSURE_MONTHS=" . $account_closure_months . "\n";
        $env_content .= "STATEMENT_FEE=" . $statement_fee . "\n";

        // Write to .env file
        if (file_put_contents(__DIR__ . '/../.env', $env_content)) {
            setAlert('success', 'Pengaturan berhasil disimpan. Silakan logout dan login kembali untuk melihat perubahan.');
        } else {
            setAlert('error', 'Gagal menyimpan pengaturan. Periksa izin file.');
        }
    }
    
    header('Location: settings.php');
    exit;
}

// Generate CSRF token
$csrf_token = generateCsrfToken();

include __DIR__ . '/../templates/header.php';
?>

<div class="row">
    <div class="col-lg-8">
        <div class="card shadow mb-4">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">Pengaturan Aplikasi</h6>
            </div>
            <div class="card-body">
                <form method="POST" action="">
                    <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                    
                    <h5 class="text-primary mb-3">Informasi Aplikasi</h5>
                    
                    <div class="mb-3">
                        <label for="app_name" class="form-label">Nama Aplikasi</label>
                        <input type="text" class="form-control" id="app_name" name="app_name" 
                               value="<?= APP_NAME ?>" required>
                        <small class="form-text text-muted">Nama yang akan ditampilkan di seluruh aplikasi</small>
                    </div>
                    
                    <div class="mb-3">
                        <label for="app_url" class="form-label">URL Aplikasi</label>
                        <input type="url" class="form-control" id="app_url" name="app_url" 
                               value="<?= APP_URL ?>" required>
                        <small class="form-text text-muted">URL dasar aplikasi (contoh: http://localhost/kop3)</small>
                    </div>
                    
                    <hr class="my-4">
                    
                    <h5 class="text-primary mb-3">Pengaturan Email</h5>
                    
                    <div class="mb-3">
                        <label for="mail_host" class="form-label">SMTP Host</label>
                        <input type="text" class="form-control" id="mail_host" name="mail_host" 
                               value="<?= MAIL_HOST ?>">
                    </div>
                    
                    <div class="mb-3">
                        <label for="mail_port" class="form-label">SMTP Port</label>
                        <input type="number" class="form-control" id="mail_port" name="mail_port" 
                               value="<?= MAIL_PORT ?>">
                    </div>
                    
                    <div class="mb-3">
                        <label for="mail_username" class="form-label">Username Email</label>
                        <input type="text" class="form-control" id="mail_username" name="mail_username" 
                               value="<?= MAIL_USERNAME ?>">
                    </div>
                    
                    <div class="mb-3">
                        <label for="mail_password" class="form-label">Password Email</label>
                        <input type="password" class="form-control" id="mail_password" name="mail_password" 
                               value="<?= MAIL_PASSWORD ?>">
                        <small class="form-text text-muted">Kosongkan jika tidak ingin mengubah password</small>
                    </div>
                    
                    <div class="mb-3">
                        <label for="mail_from_address" class="form-label">Email Pengirim</label>
                        <input type="email" class="form-control" id="mail_from_address" name="mail_from_address" 
                               value="<?= MAIL_FROM_ADDRESS ?>" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="mail_from_name" class="form-label">Nama Pengirim</label>
                        <input type="text" class="form-control" id="mail_from_name" name="mail_from_name" 
                               value="<?= MAIL_FROM_NAME ?>">
                    </div>
                    
                    <hr class="my-4">
                    
                    <h5 class="text-primary mb-3">Pengaturan Keuangan</h5>
                    
                    <div class="mb-3">
                        <label for="admin_fee_monthly" class="form-label">Biaya Admin Bulanan (Rp)</label>
                        <input type="number" class="form-control" id="admin_fee_monthly" name="admin_fee_monthly" 
                               value="<?= ADMIN_FEE_MONTHLY ?>" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="infak_percentage" class="form-label">Persentase Infaq (%)</label>
                        <input type="number" class="form-control" id="infak_percentage" name="infak_percentage" 
                               value="<?= INFAK_PERCENTAGE ?>" step="0.01" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="tax_percentage" class="form-label">Persentase Pajak (%)</label>
                        <input type="number" class="form-control" id="tax_percentage" name="tax_percentage" 
                               value="<?= TAX_PERCENTAGE ?>" step="0.01" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="tax_threshold" class="form-label">Batas Pajak (Rp)</label>
                        <input type="number" class="form-control" id="tax_threshold" name="tax_threshold" 
                               value="<?= TAX_THRESHOLD ?>" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="penalty_percentage" class="form-label">Persentase Denda (%)</label>
                        <input type="number" class="form-control" id="penalty_percentage" name="penalty_percentage" 
                               value="<?= PENALTY_PERCENTAGE ?>" step="0.01" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="account_closure_balance" class="form-label">Saldo Minimal Penutupan (Rp)</label>
                        <input type="number" class="form-control" id="account_closure_balance" name="account_closure_balance" 
                               value="<?= ACCOUNT_CLOSURE_BALANCE ?>" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="account_closure_months" class="form-label">Masa Tenggang Penutupan (Bulan)</label>
                        <input type="number" class="form-control" id="account_closure_months" name="account_closure_months" 
                               value="<?= ACCOUNT_CLOSURE_MONTHS ?>" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="statement_fee" class="form-label">Biaya Cetak Rekening (Rp)</label>
                        <input type="number" class="form-control" id="statement_fee" name="statement_fee" 
                               value="<?= STATEMENT_FEE ?>" required>
                    </div>
                    
                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save me-2"></i>Simpan Pengaturan
                        </button>
                        <a href="dashboard.php" class="btn btn-secondary">
                            <i class="fas fa-arrow-left me-2"></i>Kembali
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <div class="col-lg-4">
        <div class="card shadow mb-4">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">Informasi</h6>
            </div>
            <div class="card-body">
                <h6 class="text-primary">Pengaturan Aplikasi</h6>
                <p class="small text-muted">
                    Halaman ini digunakan untuk mengubah pengaturan aplikasi KSPPS PMA. 
                    Perubahan akan disimpan ke file .env dan akan berlaku setelah logout dan login kembali.
                </p>
                
                <h6 class="text-primary mt-4">Pengaturan Email</h6>
                <p class="small text-muted">
                    Konfigurasi SMTP untuk mengirim email notifikasi ke anggota. 
                    Pastikan informasi SMTP benar untuk menghindari kegagalan pengiriman email.
                </p>
                
                <h6 class="text-primary mt-4">Pengaturan Keuangan</h6>
                <p class="small text-muted">
                    Parameter keuangan seperti biaya admin, persentase infaq, pajak, dan denda. 
                    Hati-hati dalam mengubah nilai-nilai ini karena akan mempengaruhi perhitungan transaksi.
                </p>
                
                <div class="alert alert-warning mt-4">
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    <strong>Penting:</strong> Setelah menyimpan perubahan, silakan logout dan login kembali untuk melihat efeknya.
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../templates/footer.php'; ?>