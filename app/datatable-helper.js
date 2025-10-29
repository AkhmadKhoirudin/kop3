/**
 * DataTable Helper - Fungsi untuk inisialisasi DataTable dengan fallback
 * Mengatasi masalah jQuery tidak terdefinisi
 */

function initDataTable(tableId, options = {}) {
    // Tunggu sampai DOM loaded
    document.addEventListener('DOMContentLoaded', function() {
        // Cek apakah jQuery dan DataTable tersedia
        if (typeof $ !== 'undefined' && $.fn.DataTable) {
            // Gunakan jQuery DataTable
            var defaultOptions = {
                "language": {
                    "url": "//cdn.datatables.net/plug-ins/1.13.6/i18n/id.json"
                },
                "order": [[1, "asc"]],
                "pageLength": 25
            };
            
            // Merge dengan options yang diberikan
            var finalOptions = Object.assign(defaultOptions, options);
            
            $(tableId).DataTable(finalOptions);
            console.log('DataTable initialized with jQuery for: ' + tableId);
        } else {
            // Fallback: Tambahkan class untuk styling manual
            var table = document.querySelector(tableId);
            if (table) {
                table.classList.add('table-responsive');
                console.log('DataTable fallback applied for: ' + tableId + ' (jQuery not available)');
            }
        }
    });
}

// Fungsi untuk inisialisasi DataTable dengan pengecekan ganda
function safeInitDataTable(tableId, options = {}) {
    // Coba beberapa kali dengan delay
    var attempts = 0;
    var maxAttempts = 5;
    
    function tryInit() {
        attempts++;
        
        if (typeof $ !== 'undefined' && $.fn.DataTable) {
            // jQuery dan DataTable tersedia
            var defaultOptions = {
                "language": {
                    "url": "//cdn.datatables.net/plug-ins/1.13.6/i18n/id.json"
                },
                "order": [[1, "asc"]],
                "pageLength": 25
            };
            
            var finalOptions = Object.assign(defaultOptions, options);
            $(tableId).DataTable(finalOptions);
            console.log('DataTable initialized successfully for: ' + tableId);
        } else if (attempts < maxAttempts) {
            // Coba lagi setelah delay
            setTimeout(tryInit, 500);
        } else {
            // Max attempts reached, use fallback
            var table = document.querySelector(tableId);
            if (table) {
                table.classList.add('table-responsive');
                console.log('DataTable fallback applied after ' + attempts + ' attempts for: ' + tableId);
            }
        }
    }
    
    // Mulai pengecekan
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', tryInit);
    } else {
        tryInit();
    }
}

// Fungsi untuk inisialisasi dengan kondisi khusus
function initConditionalDataTable(tableId, condition = true, options = {}) {
    if (!condition) {
        console.log('DataTable skipped for: ' + tableId + ' (condition false)');
        return;
    }
    
    safeInitDataTable(tableId, options);
}

// Fungsi untuk membuat tabel responsive tanpa DataTable
function makeTableResponsive(tableId) {
    var table = document.querySelector(tableId);
    if (table) {
        table.classList.add('table-responsive');
        
        // Tambahkan wrapper jika belum ada
        if (!table.parentElement.classList.contains('table-responsive')) {
            var wrapper = document.createElement('div');
            wrapper.className = 'table-responsive';
            table.parentNode.insertBefore(wrapper, table);
            wrapper.appendChild(table);
        }
    }
}