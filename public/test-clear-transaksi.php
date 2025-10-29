<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../app/helpers.php';

// Simulasi parameter action = clear
$_GET['action'] = 'clear';

// Include file clear-transaksi-saksi.php
require_once __DIR__ . '/clear-transaksi-saksi.php';
?>