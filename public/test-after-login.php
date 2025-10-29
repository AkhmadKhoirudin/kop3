<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../app/helpers.php';

echo "<h2>Test After Login</h2>";

echo "<h3>Session Data:</h3>";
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
echo "<p><a href='dashboard.php' class='btn btn-secondary'>Go to Dashboard</a></p>";
echo "<p><a href='logout.php' class='btn btn-danger'>Logout</a></p>";
?>