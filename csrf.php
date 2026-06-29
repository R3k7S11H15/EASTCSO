<?php
require_once 'config.php';
header('Content-Type: application/json');
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
echo json_encode(['csrf_token' => csrf_token()]);
?>
