<?php
session_start();
require_once '../config.php';

header('Content-Type: application/json');

try {
    $pdo = getDBConnection();
    
    // Test basic connection
    $stmt = $pdo->query("SELECT COUNT(*) as user_count FROM users");
    $userCount = $stmt->fetch(PDO::FETCH_ASSOC)['user_count'];
    
    // Get all users
    $stmt = $pdo->query("SELECT id, first_name, last_name, email, role FROM users LIMIT 5");
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'message' => 'Database connection successful',
        'user_count' => $userCount,
        'sample_users' => $users,
        'session' => $_SESSION
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage(),
        'session' => $_SESSION
    ]);
}
?>
