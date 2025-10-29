<?php
/**
 * Session Handler - Mengatasi masalah session di aplikasi
 */

// Set session configuration sebelum session_start()
ini_set('session.use_cookies', 1);
ini_set('session.use_only_cookies', 1);
ini_set('session.use_trans_sid', 0);
ini_set('session.cookie_lifetime', 86400); // 24 jam
ini_set('session.gc_maxlifetime', 86400);
ini_set('session.cookie_path', '/');
ini_set('session.cookie_domain', '');
ini_set('session.cookie_secure', 0);
ini_set('session.cookie_httponly', 1);

// Session name
$session_name = 'kspps_pma_session';

// Fungsi untuk memulai session dengan aman
function startSessionSafely() {
    global $session_name;
    
    // Cek jika session sudah aktif
    if (session_status() === PHP_SESSION_ACTIVE) {
        return true;
    }
    
    // Set session name
    session_name($session_name);
    
    // Mulai session
    session_start();
    
    return true;
}

// Fungsi untuk memastikan session aktif
function ensureSessionActive() {
    if (session_status() !== PHP_SESSION_ACTIVE) {
        startSessionSafely();
    }
}

// Fungsi untuk login user
function loginUser($user_id, $username, $role) {
    ensureSessionActive();
    
    $_SESSION['user_id'] = $user_id;
    $_SESSION['username'] = $username;
    $_SESSION['role'] = $role;
    $_SESSION['login_time'] = time();
    
    return true;
}

// Fungsi untuk cek session valid
function isSessionValid() {
    if (session_status() !== PHP_SESSION_ACTIVE) {
        return false;
    }
    
    return isset($_SESSION['user_id']) && isset($_SESSION['username']) && isset($_SESSION['role']);
}

// Fungsi untuk regenerate session ID (security)
function regenerateSessionId() {
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_regenerate_id(true);
    }
}

// Mulai session jika belum aktif
startSessionSafely();
?>