<?php
session_start();
require_once '../config.php';

header('Content-Type: application/json');

echo json_encode([
    'success' => true,
    'message' => 'API is working',
    'session' => $_SESSION,
    'timestamp' => date('Y-m-d H:i:s')
]);
?>
