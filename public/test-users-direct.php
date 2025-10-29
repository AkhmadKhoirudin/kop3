<?php
// Test langsung users-list.php dengan session admin
// session_start();
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../app/helpers.php';

// Set session sebagai admin
$_SESSION['user_id'] = 1;
$_SESSION['username'] = 'admin';
$_SESSION['role'] = 'admin';

// Include langsung users-list.php
require_once 'users-list.php';
?>