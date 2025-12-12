<?php
session_start();
require_once '../config.php';

header('Content-Type: application/json');

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

try {
    $pdo = getDBConnection();
    
    // Test database connection
    $stmt = $pdo->query("SELECT 1");
    $result = $stmt->fetch();
    
    echo json_encode([
        'success' => true,
        'message' => 'Database connection successful',
        'session' => [
            'user_id' => $_SESSION['user_id'] ?? null,
            'logged_in' => $_SESSION['logged_in'] ?? false,
            'user_name' => $_SESSION['user_name'] ?? null
        ],
        'php_version' => PHP_VERSION,
        'pdo_drivers' => PDO::getAvailableDrivers()
    ]);
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Database connection failed',
        'error' => $e->getMessage(),
        'code' => $e->getCode()
    ]);
}
?>