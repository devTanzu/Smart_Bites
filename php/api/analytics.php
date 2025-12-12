<?php
header('Content-Type: application/json');
require_once '../config.php';

try {
    $pdo = getDBConnection();
    
    // Get the current month for analytics
    $currentMonth = date('Y-m');
    
    // Total revenue this month - only count delivered orders in revenue
    $stmt = $pdo->prepare("SELECT 
                             COALESCE(SUM(CASE WHEN status = 'delivered' THEN total_amount ELSE 0 END), 0) as total_revenue,
                             COUNT(*) as total_orders
                           FROM orders 
                           WHERE DATE_FORMAT(created_at, '%Y-%m') = ?");
    $stmt->execute([$currentMonth]);
    $results = $stmt->fetch(PDO::FETCH_ASSOC);
    
    $totalRevenue = $results['total_revenue'];
    $totalOrders = $results['total_orders'];
    
    // Commission earned (15% of total revenue)
    $commissionEarned = $totalRevenue * 0.15;
    
    // Average order value
    $avgOrderValue = $totalOrders > 0 ? $totalRevenue / $totalOrders : 0;
    
    echo json_encode([
        'status' => 'success',
        'data' => [
            'total_revenue' => number_format($totalRevenue, 2),
            'commission_earned' => number_format($commissionEarned, 2),
            'total_orders' => $totalOrders,
            'avg_order_value' => number_format($avgOrderValue, 2)
        ]
    ]);
    
} catch (Exception $e) {
    error_log("Error in analytics.php: " . $e->getMessage());
    echo json_encode([
        'status' => 'error',
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
?>