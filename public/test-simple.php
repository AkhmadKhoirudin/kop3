<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "Test started<br>";

// Test file exists
if (file_exists(__DIR__ . '/../.env')) {
    echo ".env file exists<br>";
} else {
    echo ".env file NOT found<br>";
}

// Test config file
if (file_exists(__DIR__ . '/../config/config.php')) {
    echo "config.php file exists<br>";
} else {
    echo "config.php file NOT found<br>";
}

// Test helpers file
if (file_exists(__DIR__ . '/../app/helpers.php')) {
    echo "helpers.php file exists<br>";
} else {
    echo "helpers.php file NOT found<br>";
}

echo "Test completed";