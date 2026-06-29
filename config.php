<?php
// Database Configuration
define('DB_HOST', 'localhost');
define('DB_USERNAME', 'root');
define('DB_PASSWORD', '');
define('DB_NAME', 'eastcso_db');

// Site Configuration
define('SITE_NAME', 'EASTCSO');
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'http://';
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$scriptDir = dirname($_SERVER['SCRIPT_NAME']);
define('SITE_URL', $protocol . $host . rtrim($scriptDir, '/'));

// Start session for admin and student authentication
session_start();

// CSRF Token Management
function csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

// Database connection
function getConnection() {
    $conn = new mysqli(DB_HOST, DB_USERNAME, DB_PASSWORD, DB_NAME);
    
    if ($conn->connect_error) {
        // Don't try to connect again if already in error mode
        if (!isset($GLOBALS['db_connection_failed'])) {
            $GLOBALS['db_connection_failed'] = true;
            error_log("Database connection failed: " . $conn->connect_error);
        }
        // Return null to indicate failure - calling code should handle this
        return null;
    }
    
    if (!$conn->set_charset("utf8mb4")) {
        error_log("Error setting charset: " . $conn->error);
    }
    
    return $conn;
}

// Helper function to sanitize input
function sanitize($data) {
    global $conn;
    return htmlspecialchars(stripslashes(trim($data)), ENT_QUOTES, 'UTF-8');
}

// Generate CSRF hidden input field
function csrf_input() {
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrf_token()) . '">';
}

// Check if admin is logged in
function isAdminLoggedIn() {
    return isset($_SESSION['admin_id']);
}

// Redirect if not admin
function requireAdmin() {
    if (!isAdminLoggedIn()) {
        header('Location: ../login.html');
        exit();
    }
}

// Check if student is logged in
function isStudentLoggedIn() {
    return isset($_SESSION['student_id']);
}

// Redirect if not student
function requireStudent() {
    if (!isStudentLoggedIn()) {
        header('Location: ../student-login.html');
        exit();
    }
}

// Handle AJAX responses
function jsonResponse($data, $status = 'success') {
    header('Content-Type: application/json');
    echo json_encode(array_merge(['status' => $status], is_array($data) ? $data : ['message' => $data]));
    exit();
}

function jsonError($message) {
    header('Content-Type: application/json');
    echo json_encode(['status' => 'error', 'message' => $message]);
    exit();
}

// Check admin auth for API calls
function checkAdminAuth() {
    if (!isAdminLoggedIn()) {
        jsonError('Unauthorized access');
    }
}

// Handle image file uploads
function handleImageUpload($file, $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'], $maxSize = 5242880) {
    $uploadDir = dirname(__DIR__) . '/uploads/';

    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        return false;
    }

    if ($file['size'] > $maxSize) {
        return false;
    }

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);

    if (!in_array($mimeType, $allowedTypes)) {
        return false;
    }

    $ext = [
        'image/jpeg' => '.jpg',
        'image/png' => '.png',
        'image/gif' => '.gif',
        'image/webp' => '.webp'
    ][$mimeType] ?? '.bin';

    $filename = uniqid() . $ext;
    $destination = $uploadDir . $filename;

    if (move_uploaded_file($file['tmp_name'], $destination)) {
        return 'uploads/' . $filename;
    }

    return false;
}

// Delete image file from filesystem
function deleteImageFile($path) {
    if ($path && file_exists(dirname(__DIR__) . '/' . $path)) {
        @unlink(dirname(__DIR__) . '/' . $path);
    }
}
