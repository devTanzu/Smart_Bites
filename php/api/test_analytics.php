<?php
header('Content-Type: application/json');
require_once '../config.php';

try {
    $pdo = getDBConnection();
    
    // Test query - get count of orders
    $stmt = $pdo->query("SELECT COUNT(*) as order_count FROM orders");
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'status' => 'success',
        'message' => 'Database connection successful',
        'data' => [
            'order_count' => $result['order_count']
        ]
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Database connection error: ' . $e->getMessage()
    ]);
}
?>