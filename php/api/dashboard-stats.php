<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *'); // Allow cross-origin requests
header('Access-Control-Allow-Methods: GET, POST'); // Allow methods
require_once '../config.php';

try {
    $pdo = getDBConnection();
    
    // Get the restaurant ID (Smart Bites)
    $restaurantStmt = $pdo->query("SELECT id FROM restaurants WHERE name LIKE '%Smart Bites%' LIMIT 1");
    $restaurant = $restaurantStmt->fetch(PDO::FETCH_ASSOC);
    $restaurantId = $restaurant ? $restaurant['id'] : 1;
    
    // Log the restaurant ID
    error_log("Restaurant ID for dashboard stats: " . $restaurantId);
    
    // Get reviews stats - now explicitly linked to the restaurant
    $reviewsStmt = $pdo->prepare("
        SELECT 
            COUNT(*) as total_reviews, 
            COALESCE(AVG(rating), 0) as avg_rating 
        FROM reviews 
        WHERE restaurant_id = ? OR restaurant_id IS NULL
    ");
    $reviewsStmt->execute([$restaurantId]);
    $reviewsStats = $reviewsStmt->fetch(PDO::FETCH_ASSOC);
    
    // Get all reviews count (as a fallback)
    $allReviewsStmt = $pdo->query("SELECT COUNT(*) as count FROM reviews");
    $allReviewsCount = $allReviewsStmt->fetchColumn();
    
    // If we have no reviews for this restaurant but have reviews in general, get all reviews
    if ($reviewsStats['total_reviews'] == 0 && $allReviewsCount > 0) {
        $reviewsStmt = $pdo->query("SELECT COUNT(*) as total_reviews, COALESCE(AVG(rating), 0) as avg_rating FROM reviews");
        $reviewsStats = $reviewsStmt->fetch(PDO::FETCH_ASSOC);
    }
    
    // Get orders stats - only count delivered orders in revenue
    $ordersStmt = $pdo->prepare("
        SELECT 
            COUNT(*) as total_orders, 
            COALESCE(SUM(CASE WHEN status = 'delivered' THEN total_amount ELSE 0 END), 0) as total_revenue 
        FROM orders 
        WHERE restaurant_id = ? OR restaurant_id IS NULL
    ");
    $ordersStmt->execute([$restaurantId]);
    $ordersStats = $ordersStmt->fetch(PDO::FETCH_ASSOC);
    
    // If there are no orders, make sure we set default values
    if (!$ordersStats) {
        $ordersStats = [
            'total_orders' => 0,
            'total_revenue' => 0
        ];
    }
    
    // Combine stats
    $stats = [
        'avg_rating' => round($reviewsStats['avg_rating'], 1),
        'total_reviews' => (int)$reviewsStats['total_reviews'],
        'total_orders' => (int)$ordersStats['total_orders'],
        'total_revenue' => (float)$ordersStats['total_revenue']
    ];
    
    // Make sure we have at least default values and avoid NaN
    if (!isset($stats['total_revenue']) || $stats['total_revenue'] === null) {
        $stats['total_revenue'] = 0;
    }
    
    if (!isset($stats['total_orders']) || $stats['total_orders'] === null) {
        $stats['total_orders'] = 0;
    }
    
    // Log the stats
    error_log("Dashboard stats: " . json_encode($stats));
    
    echo json_encode([
        'success' => true,
        'stats' => $stats
    ]);
} catch (Exception $e) {
    error_log("Error in dashboard-stats.php: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>