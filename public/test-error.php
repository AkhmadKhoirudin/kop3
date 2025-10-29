<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

try {
    require_once __DIR__ . '/../config/config.php';
    echo "Config loaded successfully<br>";
    
// session_start();
    echo "Session started successfully<br>";
    
    require_once __DIR__ . '/../app/helpers.php';
    echo "Helpers loaded successfully<br>";
    
    echo "CSRF_TOKEN_NAME: " . CSRF_TOKEN_NAME . "<br>";
    echo "SESSION_NAME: " . SESSION_NAME . "<br>";
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
} catch (Error $e) {
    echo "Fatal Error: " . $e->getMessage();
}