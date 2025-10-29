<?php
// CSRF Token functions
function generateCsrfToken() {
    if (!isset($_SESSION[CSRF_TOKEN_NAME])) {
        $_SESSION[CSRF_TOKEN_NAME] = bin2hex(random_bytes(32));
    }
    return $_SESSION[CSRF_TOKEN_NAME];
}

function validateCsrfToken($token) {
    return isset($_SESSION[CSRF_TOKEN_NAME]) && $token === $_SESSION[CSRF_TOKEN_NAME];
}

// Sanitization functions
function sanitize($data) {
    return htmlspecialchars(strip_tags(trim($data)), ENT_QUOTES, 'UTF-8');
}

function sanitizeEmail($email) {
    return filter_var(sanitize($email), FILTER_SANITIZE_EMAIL);
}

function sanitizeNumber($number) {
    return filter_var($number, FILTER_SANITIZE_NUMBER_INT);
}

function sanitizeDecimal($number) {
    return filter_var($number, FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION);
}

// Validation functions
function isValidEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

function isValidPhone($phone) {
    return preg_match('/^[0-9]{10,15}$/', $phone);
}

function isValidNik($nik) {
    return preg_match('/^[0-9]{16}$/', $nik);
}

// Formatting functions
function formatRupiah($amount) {
    return 'Rp ' . number_format($amount, 0, ',', '.');
}

function formatDate($date, $format = 'd/m/Y') {
    return date($format, strtotime($date));
}

function formatDateTime($datetime, $format = 'd/m/Y H:i') {
    return date($format, strtotime($datetime));
}

// Security functions
function hashPassword($password) {
    return password_hash($password, PASSWORD_BCRYPT);
}

function verifyPassword($password, $hash) {
    return password_verify($password, $hash);
}

function generateRandomString($length = 10) {
    return bin2hex(random_bytes($length / 2));
}

// Database helper functions
function executeQuery($query, $params = []) {
    $db = getDbConnection();
    $stmt = $db->prepare($query);
    $stmt->execute($params);
    return $stmt;
}

function fetchAll($query, $params = []) {
    return executeQuery($query, $params)->fetchAll();
}

function fetchSingle($query, $params = []) {
    return executeQuery($query, $params)->fetch();
}

function insertData($table, $data) {
    $db = getDbConnection();
    $columns = implode(', ', array_keys($data));
    $values = ':' . implode(', :', array_keys($data));
    $query = "INSERT INTO $table ($columns) VALUES ($values)";
    $stmt = $db->prepare($query);
    return $stmt->execute($data);
}

function updateData($table, $data, $where, $whereParams) {
    $db = getDbConnection();
    $set = [];
    foreach ($data as $key => $value) {
        $set[] = "$key = :$key";
    }
    $setClause = implode(', ', $set);
    $query = "UPDATE $table SET $setClause WHERE $where";
    $stmt = $db->prepare($query);
    return $stmt->execute(array_merge($data, $whereParams));
}

// User authentication functions
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

function isMember() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'member';
}

function hasRole($roles) {
    if (!isLoggedIn()) {
        return false;
    }
    if (is_array($roles)) {
        return in_array($_SESSION['role'], $roles);
    }
    return $_SESSION['role'] === $roles;
}

function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: login.php');
        exit;
    }
}

function requireAdmin() {
    requireLogin();
    if (!isAdmin()) {
        header('Location: dashboard.php');
        exit;
    }
}

// Pagination functions
function getPagination($page, $perPage, $totalItems) {
    $totalPages = ceil($totalItems / $perPage);
    $offset = ($page - 1) * $perPage;
    
    return [
        'page' => $page,
        'per_page' => $perPage,
        'total_pages' => $totalPages,
        'total_items' => $totalItems,
        'offset' => $offset,
        'has_previous' => $page > 1,
        'has_next' => $page < $totalPages,
        'previous_page' => $page - 1,
        'next_page' => $page + 1
    ];
}

// Alert functions
function setAlert($type, $message) {
    $_SESSION['alert'] = [
        'type' => $type,
        'message' => $message
    ];
}

function getAlert() {
    if (isset($_SESSION['alert'])) {
        $alert = $_SESSION['alert'];
        unset($_SESSION['alert']);
        return $alert;
    }
    return null;
}

function showAlert() {
    $alert = getAlert();
    if ($alert) {
        $alertClass = $alert['type'] === 'error' ? 'danger' : $alert['type'];
        echo '<div class="alert alert-' . $alertClass . ' alert-dismissible fade show" role="alert">';
        echo $alert['message'];
        echo '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>';
        echo '</div>';
    }
}
?>