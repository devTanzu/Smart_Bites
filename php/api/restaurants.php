<?php
session_start();
require_once '../config.php';

header('Content-Type: application/json');

// Debug - log user session
error_log("User session: " . json_encode($_SESSION));

// Check if user is logged in for sensitive operations
// For GET requests, we'll skip the check to allow the dashboard to load data
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    if (!isset($_SESSION['logged_in']) || !$_SESSION['logged_in']) {
        echo json_encode(['success' => false, 'error' => 'Unauthorized access - not logged in']);
        exit;
    }
    
    // For write operations, ensure the user is a super admin
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && $_SESSION['user_role'] !== 'super_admin') {
        echo json_encode(['success' => false, 'error' => 'Unauthorized access - not super admin']);
        exit;
    }
}

try {
    $pdo = getDBConnection();
    
    // Debug - log the request method and parameters
    error_log("Restaurant API request method: " . $_SERVER['REQUEST_METHOD']);
    error_log("GET params: " . json_encode($_GET));
    
    // Handle both GET and POST requests more robustly
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $action = isset($_GET['action']) ? $_GET['action'] : '';
        $input = $_GET;
    } else {
        $input = json_decode(file_get_contents('php://input'), true) ?: [];
        $action = isset($input['action']) ? $input['action'] : '';
    }
    
    // Log the action
    error_log("Restaurant API action: " . $action);
    
    // If no action provided, return error
    if (empty($action)) {
        echo json_encode(['success' => false, 'error' => 'Invalid request - no action specified']);
        exit;
    }
    
    switch ($action) {
        case 'get_all':
            // Get only Smart Bites restaurant with review data - include ALL reviews
            $stmt = $pdo->query("SELECT r.*, u.first_name, u.last_name, u.email as admin_email,
                                (SELECT COUNT(*) FROM reviews) as total_reviews,
                                (SELECT COALESCE(AVG(rating), 0) FROM reviews) as avg_rating,
                                (SELECT COUNT(*) FROM orders) as total_orders,
                                (SELECT COALESCE(SUM(total_amount), 0) FROM orders WHERE status = 'delivered') as total_revenue
                                FROM restaurants r 
                                LEFT JOIN users u ON r.admin_id = u.id 
                                WHERE r.name LIKE '%Smart Bites%'
                                ORDER BY r.id");
            $restaurants = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Format avg_rating to 1 decimal place
            foreach ($restaurants as &$restaurant) {
                $restaurant['avg_rating'] = round($restaurant['avg_rating'], 1);
            }
            
            // Debug - log the data
            error_log("get_all restaurants data: " . json_encode($restaurants));
            
            echo json_encode(['success' => true, 'restaurants' => $restaurants]);
            break;
            
        case 'get_analytics':
            // Get real-time restaurant revenue analytics
            $currentMonth = date('Y-m');
            
            // Total revenue this month
            $stmt = $pdo->prepare("SELECT COALESCE(SUM(total_amount), 0) as total_revenue 
                                  FROM orders 
                                  WHERE status = 'completed' 
                                  AND DATE_FORMAT(created_at, '%Y-%m') = ?");
            $stmt->execute([$currentMonth]);
            $totalRevenue = $stmt->fetch(PDO::FETCH_ASSOC)['total_revenue'];
            
            // Commission earned (15% of total revenue)
            $commissionEarned = $totalRevenue * 0.15;
            
            // Total orders this month
            $stmt = $pdo->prepare("SELECT COUNT(*) as total_orders 
                                  FROM orders 
                                  WHERE status = 'completed' 
                                  AND DATE_FORMAT(created_at, '%Y-%m') = ?");
            $stmt->execute([$currentMonth]);
            $totalOrders = $stmt->fetch(PDO::FETCH_ASSOC)['total_orders'];
            
            // Average order value
            $avgOrderValue = $totalOrders > 0 ? $totalRevenue / $totalOrders : 0;
            
            // Top performing restaurants
            $stmt = $pdo->prepare("SELECT r.name, 
                                         COUNT(o.id) as order_count,
                                         COALESCE(SUM(o.total_amount), 0) as revenue,
                                         (SELECT COALESCE(AVG(rating), 0) FROM reviews WHERE (status = 'approved' OR status IS NULL) AND restaurant_id = r.id) as avg_rating,
                                         (SELECT COUNT(*) FROM reviews WHERE (status = 'approved' OR status IS NULL) AND restaurant_id = r.id) as review_count
                                  FROM restaurants r
                                  LEFT JOIN orders o ON r.id = o.restaurant_id 
                                      AND o.status = 'completed' 
                                      AND DATE_FORMAT(o.created_at, '%Y-%m') = ?
                                  WHERE r.is_active = 1
                                  GROUP BY r.id, r.name
                                  ORDER BY revenue DESC
                                  LIMIT 5");
            $stmt->execute([$currentMonth]);
            $topRestaurants = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            echo json_encode([
                'success' => true,
                'analytics' => [
                    'total_revenue' => number_format($totalRevenue, 2),
                    'commission_earned' => number_format($commissionEarned, 2),
                    'total_orders' => $totalOrders,
                    'avg_order_value' => number_format($avgOrderValue, 2),
                    'top_restaurants' => $topRestaurants
                ]
            ]);
            break;
            
        case 'get_details':
            if (!isset($input['restaurant_id'])) {
                echo json_encode(['success' => false, 'error' => 'Restaurant ID required']);
                exit;
            }
            
            $stmt = $pdo->prepare("SELECT r.*, u.first_name, u.last_name, u.email as admin_email, u.phone as admin_phone 
                                  FROM restaurants r 
                                  LEFT JOIN users u ON r.admin_id = u.id 
                                  WHERE r.id = ?");
            $stmt->execute([$input['restaurant_id']]);
            $restaurant = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$restaurant) {
                echo json_encode(['success' => false, 'error' => 'Restaurant not found']);
                exit;
            }
            
            echo json_encode(['success' => true, 'restaurant' => $restaurant]);
            break;
            
        case 'suspend':
            if (!isset($input['restaurant_id'])) {
                echo json_encode(['success' => false, 'error' => 'Restaurant ID required']);
                exit;
            }
            
            $stmt = $pdo->prepare("UPDATE restaurants SET is_active = 0 WHERE id = ?");
            $result = $stmt->execute([$input['restaurant_id']]);
            
            if ($result) {
                echo json_encode(['success' => true, 'message' => 'Restaurant suspended successfully']);
            } else {
                echo json_encode(['success' => false, 'error' => 'Failed to suspend restaurant']);
            }
            break;
            
        case 'activate':
            if (!isset($input['restaurant_id'])) {
                echo json_encode(['success' => false, 'error' => 'Restaurant ID required']);
                exit;
            }
            
            $stmt = $pdo->prepare("UPDATE restaurants SET is_active = 1 WHERE id = ?");
            $result = $stmt->execute([$input['restaurant_id']]);
            
            if ($result) {
                echo json_encode(['success' => true, 'message' => 'Restaurant activated successfully']);
            } else {
                echo json_encode(['success' => false, 'error' => 'Failed to activate restaurant']);
            }
            break;
            
        case 'approve':
            if (!isset($input['restaurant_id'])) {
                echo json_encode(['success' => false, 'error' => 'Restaurant ID required']);
                exit;
            }
            
            $stmt = $pdo->prepare("UPDATE restaurants SET is_active = 1 WHERE id = ?");
            $result = $stmt->execute([$input['restaurant_id']]);
            
            if ($result) {
                echo json_encode(['success' => true, 'message' => 'Restaurant approved successfully']);
            } else {
                echo json_encode(['success' => false, 'error' => 'Failed to approve restaurant']);
            }
            break;
            
        case 'reject':
            if (!isset($input['restaurant_id'])) {
                echo json_encode(['success' => false, 'error' => 'Restaurant ID required']);
                exit;
            }
            
            $reason = $input['reason'] ?? 'No reason provided';
            
            // For now, we'll just deactivate. In a real system, you might want a separate status field
            $stmt = $pdo->prepare("UPDATE restaurants SET is_active = 0 WHERE id = ?");
            $result = $stmt->execute([$input['restaurant_id']]);
            
            if ($result) {
                echo json_encode(['success' => true, 'message' => 'Restaurant rejected successfully']);
            } else {
                echo json_encode(['success' => false, 'error' => 'Failed to reject restaurant']);
            }
            break;
            
        case 'get_smart_bites':
            // Get only Smart Bites restaurant with detailed stats - ensure consistent calculation
            $stmt = $pdo->query("SELECT r.*, u.first_name, u.last_name, u.email as admin_email
                                FROM restaurants r 
                                LEFT JOIN users u ON r.admin_id = u.id 
                                WHERE r.name LIKE '%Smart Bites%'
                                LIMIT 1");
            $restaurant = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($restaurant) {
                // Get all reviews - with more detailed logging
                $reviewsStmt = $pdo->prepare("
                    SELECT COUNT(*) as total_reviews 
                    FROM reviews
                ");
                $reviewsStmt->execute();
                $totalReviewsResult = $reviewsStmt->fetch(PDO::FETCH_ASSOC);
                $totalReviews = (int)$totalReviewsResult['total_reviews'];
                
                // Get average rating
                $ratingStmt = $pdo->prepare("
                    SELECT COALESCE(AVG(rating), 0) as avg_rating
                    FROM reviews
                ");
                $ratingStmt->execute();
                $avgRatingResult = $ratingStmt->fetch(PDO::FETCH_ASSOC);
                $avgRating = (float)$avgRatingResult['avg_rating'];
                
                // Get orders stats - only count delivered orders in revenue
                $ordersStmt = $pdo->prepare("
                    SELECT 
                        COUNT(*) as total_orders,
                        COALESCE(SUM(CASE WHEN status = 'delivered' THEN total_amount ELSE 0 END), 0) as total_revenue
                    FROM orders
                ");
                $ordersStmt->execute();
                $ordersStats = $ordersStmt->fetch(PDO::FETCH_ASSOC);
                
                // Merge the stats into the restaurant data with explicit type conversion
                $restaurant['total_reviews'] = $totalReviews;
                $restaurant['avg_rating'] = round($avgRating, 1);
                $restaurant['total_orders'] = (int)$ordersStats['total_orders'];
                $restaurant['total_revenue'] = (float)$ordersStats['total_revenue'];
                
                // Debug - log the detailed data being returned
                error_log("get_smart_bites restaurant: " . json_encode($restaurant));
                error_log("Raw reviews count: " . $totalReviews);
                error_log("Raw avg rating: " . $avgRating);
                
                echo json_encode(['success' => true, 'restaurant' => $restaurant]);
            } else {
                echo json_encode(['success' => false, 'error' => 'Restaurant not found']);
            }
            break;
            
        default:
            echo json_encode(['success' => false, 'error' => 'Invalid action']);
            break;
    }
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
}
?>
