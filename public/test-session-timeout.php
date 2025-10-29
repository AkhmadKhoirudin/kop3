<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../app/helpers.php';

echo "<h2>Session Timeout Test</h2>";

// Cek session configuration
echo "<h3>Session Configuration:</h3>";
echo "<ul>";
echo "<li>Session Name: " . session_name() . "</li>";
echo "<li>Session ID: " . session_id() . "</li>";
echo "<li>Session Status: " . session_status() . "</li>";
echo "<li>Session Save Path: " . session_save_path() . "</li>";
echo "<li>Session Cookie Lifetime: " . ini_get('session.cookie_lifetime') . "</li>";
echo "<li>Session GC Maxlifetime: " . ini_get('session.gc_maxlifetime') . "</li>";
echo "<li>Session Cookie Path: " . ini_get('session.cookie_path') . "</li>";
echo "<li>Session Cookie Domain: " . ini_get('session.cookie_domain') . "</li>";
echo "<li>Session Cookie Secure: " . ini_get('session.cookie_secure') . "</li>";
echo "<li>Session Cookie HttpOnly: " . ini_get('session.cookie_httponly') . "</li>";
echo "</ul>";

echo "<h3>Current Session Data:</h3>";
echo "<pre>";
print_r($_SESSION);
echo "</pre>";

echo "<h3>Test Functions:</h3>";
echo "<ul>";
echo "<li>isLoggedIn(): " . (isLoggedIn() ? "✅ YES" : "❌ NO") . "</li>";
echo "<li>isAdmin(): " . (isAdmin() ? "✅ YES" : "❌ NO") . "</li>";
echo "<li>hasRole(['admin']): " . (hasRole(['admin']) ? "✅ YES" : "❌ NO") . "</li>";
echo "</ul>";

echo "<p><a href='users-list.php' class='btn btn-primary'>Test Users List</a></p>";
?>