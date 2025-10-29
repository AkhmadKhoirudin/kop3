<?php
require_once '../config/config.php';
require_once '../app/helpers.php';

// session_start();
requireLogin();

// Cek role - hanya admin dan staff yang bisa input jurnal
if (!hasRole(['admin', 'staff'])) {
    header('Location: dashboard.php');
    exit;
}

$page_title = "Tambah Jurnal Umum";
include '../templates/header.php';

// Get kode akun list
$kode_akun = fetchAll("SELECT * FROM kode_akun WHERE is_active = 1 AND level = 3 ORDER BY kode_akun");

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $tanggal_jurnal = $_POST['tanggal_jurnal'];
    $keterangan = $_POST['keterangan'];
    $referensi = $_POST['referensi'] ?? '';
    $details = $_POST['details'] ?? [];
    
    // Validate total debit and kredit must be equal
    $total_debit = 0;
    $total_kredit = 0;
    
    foreach ($details as $detail) {
        $total_debit += $detail['debit'];
        $total_kredit += $detail['kredit'];
    }
    
    if ($total_debit != $total_kredit) {
        $error = "Total debit dan kredit harus sama!";
    } elseif ($total_debit == 0) {
        $error = "Jurnal tidak boleh kosong!";
    } else {
        // Generate kode jurnal
        $last_jurnal = fetchSingle("SELECT kode_jurnal FROM jurnal WHERE tanggal_jurnal = ? ORDER BY kode_jurnal DESC LIMIT 1", [$tanggal_jurnal]);
        $last_number = 1;
        if ($last_jurnal) {
            $last_number = intval(substr($last_jurnal['kode_jurnal'], -4)) + 1;
        }
        $kode_jurnal = 'JR-' . date('Ymd', strtotime($tanggal_jurnal)) . '-' . str_pad($last_number, 4, '0', STR_PAD_LEFT);
        
        // Insert jurnal header
        $jurnal_data = [
            'kode_jurnal' => $kode_jurnal,
            'tanggal_jurnal' => $tanggal_jurnal,
            'keterangan' => $keterangan,
            'referensi' => $referensi,
            'total_debit' => $total_debit,
            'total_kredit' => $total_kredit,
            'status' => 'Draft',
            'user_id' => $_SESSION['user_id']
        ];
        
        $jurnal_id = insertData('jurnal', $jurnal_data);
        
        if ($jurnal_id) {
            // Insert jurnal details
            foreach ($details as $detail) {
                if ($detail['kode_akun_id'] && ($detail['debit'] > 0 || $detail['kredit'] > 0)) {
                    $detail_data = [
                        'jurnal_id' => $jurnal_id,
                        'kode_akun_id' => $detail['kode_akun_id'],
                        'debit' => $detail['debit'],
                        'kredit' => $detail['kredit'],
                        'keterangan' => $detail['keterangan'] ?? '',
                        'referensi' => $detail['referensi'] ?? ''
                    ];
                    insertData('jurnal_detail', $detail_data);
                }
            }
            
            $_SESSION['success'] = "Jurnal berhasil ditambahkan dengan kode: $kode_jurnal";
            header('Location: jurnal-list.php');
            exit;
        } else {
            $error = "Gagal menyimpan jurnal!";
        }
    }
}
?>

<div class="row">
    <div class="col-12">
        <div class="card shadow">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">Tambah Jurnal Umum</h6>
            </div>
            <div class="card-body">
                <?php if (isset($error)): ?>
                    <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
                <?php endif; ?>
                
                <form method="POST" id="formJurnal">
                    <div class="row">
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label for="tanggal_jurnal" class="form-label">Tanggal Jurnal *</label>
                                <input type="date" class="form-control" id="tanggal_jurnal" name="tanggal_jurnal" 
                                       value="<?= htmlspecialchars($_POST['tanggal_jurnal'] ?? date('Y-m-d')) ?>" required>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label for="referensi" class="form-label">Referensi</label>
                                <input type="text" class="form-control" id="referensi" name="referensi" 
                                       value="<?= htmlspecialchars($_POST['referensi'] ?? '') ?>"
                                       placeholder="Contoh: INV-001, BKM-001">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label for="keterangan" class="form-label">Keterangan *</label>
                                <input type="text" class="form-control" id="keterangan" name="keterangan" 
                                       value="<?= htmlspecialchars($_POST['keterangan'] ?? '') ?>" required
                                       placeholder="Keterangan transaksi">
                            </div>
                        </div>
                    </div>
                    
                    <h6 class="mt-4 mb-3">Detail Jurnal</h6>
                    
                    <div class="table-responsive">
                        <table class="table table-bordered">
                            <thead class="table-light">
                                <tr>
                                    <th width="15%">Kode Akun</th>
                                    <th width="25%">Nama Akun</th>
                                    <th width="30%">Keterangan</th>
                                    <th width="15%">Debit (Rp)</th>
                                    <th width="15%">Kredit (Rp)</th>
                                    <th width="5%">Aksi</th>
                                </tr>
                            </thead>
                            <tbody id="jurnalDetails">
                                <tr class="jurnal-row">
                                    <td>
                                        <select name="details[0][kode_akun_id]" class="form-control" required>
                                            <option value="">Pilih Akun</option>
                                            <?php foreach ($kode_akun as $akun): ?>
                                                <option value="<?= htmlspecialchars($akun['id']) ?>">
                                                    <?= htmlspecialchars($akun['kode_akun']) ?> - <?= htmlspecialchars($akun['nama_akun']) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </td>
                                    <td>
                                        <input type="text" name="details[0][nama_akun_display]" class="form-control" readonly>
                                    </td>
                                    <td>
                                        <input type="text" name="details[0][keterangan]" class="form-control" 
                                               placeholder="Keterangan detail">
                                    </td>
                                    <td>
                                        <input type="number" name="details[0][debit]" class="form-control debit" 
                                               value="0" step="0.01" min="0" required>
                                    </td>
                                    <td>
                                        <input type="number" name="details[0][kredit]" class="form-control kredit" 
                                               value="0" step="0.01" min="0" required>
                                    </td>
                                    <td>
                                        <button type="button" class="btn btn-danger btn-sm" onclick="removeRow(this)">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </td>
                                </tr>
                            </tbody>
                            <tfoot>
                                <tr class="table-active">
                                    <th colspan="3" class="text-end">Total:</th>
                                    <th>
                                        <input type="number" id="totalDebit" class="form-control" value="0" readonly>
                                    </th>
                                    <th>
                                        <input type="number" id="totalKredit" class="form-control" value="0" readonly>
                                    </th>
                                    <th></th>
                                </tr>
                                <tr id="balanceRow" class="table-warning" style="display: none;">
                                    <th colspan="3" class="text-end">Selisih:</th>
                                    <th colspan="2">
                                        <input type="number" id="balance" class="form-control" value="0" readonly>
                                    </th>
                                    <th></th>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                    
                    <div class="mb-3">
                        <button type="button" class="btn btn-secondary" onclick="addRow()">
                            <i class="fas fa-plus"></i> Tambah Baris
                        </button>
                    </div>
                    
                    <div class="d-flex justify-content-between">
                        <a href="jurnal-list.php" class="btn btn-secondary">
                            <i class="fas fa-arrow-left"></i> Kembali
                        </a>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Simpan Jurnal
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
let rowIndex = 1;

function addRow() {
    const tbody = document.getElementById('jurnalDetails');
    const newRow = document.createElement('tr');
    newRow.className = 'jurnal-row';
    newRow.innerHTML = `
        <td>
            <select name="details[${rowIndex}][kode_akun_id]" class="form-control" required>
                <option value="">Pilih Akun</option>
                <?php foreach ($kode_akun as $akun): ?>
                    <option value="<?= htmlspecialchars($akun['id']) ?>">
                        <?= htmlspecialchars($akun['kode_akun']) ?> - <?= htmlspecialchars($akun['nama_akun']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </td>
        <td>
            <input type="text" name="details[${rowIndex}][nama_akun_display]" class="form-control" readonly>
        </td>
        <td>
            <input type="text" name="details[${rowIndex}][keterangan]" class="form-control" 
                   placeholder="Keterangan detail">
        </td>
        <td>
            <input type="number" name="details[${rowIndex}][debit]" class="form-control debit" 
                   value="0" step="0.01" min="0" required>
        </td>
        <td>
            <input type="number" name="details[${rowIndex}][kredit]" class="form-control kredit" 
                   value="0" step="0.01" min="0" required>
        </td>
        <td>
            <button type="button" class="btn btn-danger btn-sm" onclick="removeRow(this)">
                <i class="fas fa-trash"></i>
            </button>
        </td>
    `;
    tbody.appendChild(newRow);
    rowIndex++;
    
    // Add event listeners for new inputs
    addCalculationListeners();
}

function removeRow(button) {
    const row = button.closest('tr');
    if (document.querySelectorAll('.jurnal-row').length > 1) {
        row.remove();
        calculateTotals();
    } else {
        alert('Minimal harus ada 1 baris!');
    }
}

function addCalculationListeners() {
    // Add event listeners for debit and kredit inputs
    document.querySelectorAll('.debit, .kredit').forEach(input => {
        input.addEventListener('input', calculateTotals);
    });
    
    // Add event listeners for akun selection
    document.querySelectorAll('select[name$="[kode_akun_id]"]').forEach(select => {
        select.addEventListener('change', function() {
            const row = this.closest('tr');
            const namaAkunInput = row.querySelector('input[name$="[nama_akun_display]"]');
            const selectedOption = this.options[this.selectedIndex];
            if (selectedOption.value) {
                const parts = selectedOption.text.split(' - ');
                namaAkunInput.value = parts[1] || '';
            } else {
                namaAkunInput.value = '';
            }
        });
    });
}

function calculateTotals() {
    let totalDebit = 0;
    let totalKredit = 0;
    
    document.querySelectorAll('.debit').forEach(input => {
        totalDebit += parseFloat(input.value) || 0;
    });
    
    document.querySelectorAll('.kredit').forEach(input => {
        totalKredit += parseFloat(input.value) || 0;
    });
    
    document.getElementById('totalDebit').value = totalDebit.toFixed(2);
    document.getElementById('totalKredit').value = totalKredit.toFixed(2);
    
    const balance = totalDebit - totalKredit;
    document.getElementById('balance').value = balance.toFixed(2);
    
    // Show balance row if not balanced
    const balanceRow = document.getElementById('balanceRow');
    if (balance !== 0) {
        balanceRow.style.display = '';
    } else {
        balanceRow.style.display = 'none';
    }
}

// Initialize event listeners
document.addEventListener('DOMContentLoaded', function() {
    addCalculationListeners();
    
    // Form submission validation
    document.getElementById('formJurnal').addEventListener('submit', function(e) {
        const totalDebit = parseFloat(document.getElementById('totalDebit').value);
        const totalKredit = parseFloat(document.getElementById('totalKredit').value);
        
        if (totalDebit !== totalKredit) {
            e.preventDefault();
            alert('Total debit dan kredit harus sama!');
            return false;
        }
        
        if (totalDebit === 0) {
            e.preventDefault();
            alert('Jurnal tidak boleh kosong!');
            return false;
        }
    });
});
</script>

<?php include '../templates/footer.php'; ?>