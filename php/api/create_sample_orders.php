<?php
header('Content-Type: application/json');
require_once '../config.php';

try {
    $pdo = getDBConnection();
    
    // Check if we already have sample data
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM orders");
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($result['count'] > 0) {
        echo json_encode(['success' => true, 'message' => 'Sample data already exists']);
        exit;
    }
    
    // Insert sample orders
    $pdo->beginTransaction();
    
    // Get a restaurant ID
    $stmt = $pdo->query("SELECT id FROM restaurants WHERE name LIKE '%Smart Bites%' LIMIT 1");
    $restaurant = $stmt->fetch(PDO::FETCH_ASSOC);
    $restaurantId = $restaurant ? $restaurant['id'] : 1;
    
    // Get some user IDs with role 'customer'
    $stmt = $pdo->query("SELECT id FROM users WHERE role = 'customer' LIMIT 3");
    $customers = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    // If no customers exist, create at least one ID
    if (empty($customers)) {
        $customers = [1];
    }
    
    // Create sample orders with different dates and amounts
    $orderData = [
        ['customer_id' => $customers[0], 'amount' => 25.50, 'days_ago' => 2],
        ['customer_id' => $customers[0], 'amount' => 32.75, 'days_ago' => 7],
        ['customer_id' => count($customers) > 1 ? $customers[1] : $customers[0], 'amount' => 18.99, 'days_ago' => 14],
        ['customer_id' => count($customers) > 2 ? $customers[2] : $customers[0], 'amount' => 45.25, 'days_ago' => 20]
    ];
    
    $orderCount = 0;
    foreach ($orderData as $order) {
        $date = date('Y-m-d H:i:s', strtotime('-' . $order['days_ago'] . ' days'));
        $stmt = $pdo->prepare("
            INSERT INTO orders (user_id, restaurant_id, order_date, total_amount, status, created_at) 
            VALUES (?, ?, ?, ?, 'completed', ?)
        ");
        $stmt->execute([
            $order['customer_id'],
            $restaurantId,
            $date,
            $order['amount'],
            $date
        ]);
        $orderCount++;
    }
    
    $pdo->commit();
    
    echo json_encode([
        'success' => true,
        'message' => "Successfully created $orderCount sample orders"
    ]);
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>