<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../app/helpers.php';

echo "Session Status: " . session_status() . "<br>";
echo "Session ID: " . session_id() . "<br>";
echo "Session Name: " . session_name() . "<br>";

echo "<h3>Session Data:</h3>";
echo "<pre>";
print_r($_SESSION);
echo "</pre>";

echo "<h3>Test Functions:</h3>";
echo "isLoggedIn(): " . (isLoggedIn() ? "YES" : "NO") . "<br>";
echo "isAdmin(): " . (isAdmin() ? "YES" : "NO") . "<br>";
echo "hasRole(['admin']): " . (hasRole(['admin']) ? "YES" : "NO") . "<br>";

echo "<h3>User Agent:</h3>";
echo $_SERVER['HTTP_USER_AGENT'] . "<br>";

echo "<h3>Current URL:</h3>";
echo $_SERVER['REQUEST_URI'] . "<br>";
?>