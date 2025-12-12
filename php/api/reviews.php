<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

require_once '../config.php';

try {
    $input = json_decode(file_get_contents('php://input'), true);
    $action = $input['action'] ?? $_GET['action'] ?? '';
    
    // Debug - log request data
    error_log("Reviews API called with action: " . $action);

    switch ($action) {
        case 'get_average_rating':
            getAverageRating();
            break;
        case 'get_dashboard_stats':
            getDashboardStats();
            break;
        case 'get_reviews':
            getReviews();
            break;
        case 'submit_review':
            submitReview($input);
            break;
        case 'update_status':
            updateReviewStatus($input);
            break;
        case 'get_review_details':
            getReviewDetails($input);
            break;
        default:
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

function getAverageRating() {
    global $pdo;
    
    try {
        // Debug - log function call
        error_log("getAverageRating function called");
        
        // Get average rating and total count
        // Include all reviews regardless of status - we want to include ALL reviews now
        $stmt = $pdo->query("
            SELECT 
                COALESCE(AVG(rating), 0) as avg_rating,
                COUNT(*) as total_reviews
            FROM reviews
        ");
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Debug - log results
        error_log("Average rating query results: " . json_encode($result));
        
        echo json_encode([
            'success' => true,
            'avg_rating' => round($result['avg_rating'], 1),
            'total_reviews' => (int)$result['total_reviews']
        ]);
    } catch (Exception $e) {
        error_log("Error in getAverageRating: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

// New function specifically for the dashboard
function getDashboardStats() {
    global $pdo;
    
    try {
        error_log("getDashboardStats function called");
        
        // Get comprehensive restaurant stats
        $stmt = $pdo->query("
            SELECT 
                COALESCE(AVG(r.rating), 0) as avg_rating,
                COUNT(r.id) as total_reviews,
                (SELECT COUNT(*) FROM orders) as total_orders,
                (SELECT COALESCE(SUM(total_amount), 0) FROM orders WHERE status = 'delivered') as total_revenue
            FROM reviews r
        ");
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        error_log("Dashboard stats results: " . json_encode($result));
        
        echo json_encode([
            'success' => true,
            'stats' => [
                'avg_rating' => round($result['avg_rating'], 1),
                'total_reviews' => (int)$result['total_reviews'],
                'total_orders' => (int)$result['total_orders'],
                'total_revenue' => (float)$result['total_revenue']
            ]
        ]);
    } catch (Exception $e) {
        error_log("Error in getDashboardStats: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

function getReviews() {
    global $pdo;
    
    try {
        $stmt = $pdo->prepare("
            SELECT 
                r.*,
                CONCAT(u.first_name, ' ', u.last_name) as user_name
            FROM reviews r
            LEFT JOIN users u ON r.user_id = u.id
            WHERE r.is_approved = TRUE OR r.status = 'approved'
            ORDER BY r.created_at DESC
            LIMIT 50
        ");
        $stmt->execute();
        $reviews = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo json_encode([
            'success' => true,
            'reviews' => $reviews
        ]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

function submitReview($data) {
    global $pdo;
    
    // Check if user is logged in
    if (!isset($_SESSION['user_id'])) {
        echo json_encode(['success' => false, 'message' => 'You must be logged in to submit a review']);
        return;
    }
    
    $userId = $_SESSION['user_id'];
    
    try {
        // Check if the table has the 'status' column (newer schema) or 'is_approved' (older schema)
        $tableInfo = $pdo->query("DESCRIBE reviews");
        $columns = $tableInfo->fetchAll(PDO::FETCH_COLUMN);
        $hasStatus = in_array('status', $columns);
        
        if ($hasStatus) {
            $stmt = $pdo->prepare("
                INSERT INTO reviews (user_id, rating, title, review_text, review_type, order_id, status, created_at)
                VALUES (?, ?, ?, ?, ?, ?, 'approved', NOW())
            ");
        } else {
            $stmt = $pdo->prepare("
                INSERT INTO reviews (user_id, rating, review_text, review_type, order_id, is_approved, created_at)
                VALUES (?, ?, ?, ?, ?, TRUE, NOW())
            ");
        }
        
        // Handle multiple review types
        $reviewType = $data['type'] ?? 'restaurant';
        
        // If we got an array, join with commas
        if (is_array($reviewType)) {
            $reviewType = implode(',', $reviewType);
        }
        
        if ($hasStatus) {
            $stmt->execute([
                $userId,
                $data['rating'],
                $data['title'] ?? '',
                $data['text'],
                $reviewType,
                $data['order_id'] ?? null
            ]);
        } else {
            $stmt->execute([
                $userId,
                $data['rating'],
                $data['text'],
                $reviewType,
                $data['order_id'] ?? null
            ]);
        }
        
        echo json_encode([
            'success' => true,
            'message' => 'Review submitted successfully'
        ]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

function updateReviewStatus($data) {
    global $pdo;
    
    // Check if user is admin
    if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'restaurant_admin' && $_SESSION['user_role'] !== 'super_admin') {
        echo json_encode(['success' => false, 'message' => 'You must be an admin to update review status']);
        return;
    }
    
    // Validate inputs
    if (!isset($data['review_id']) || !isset($data['status'])) {
        echo json_encode(['success' => false, 'message' => 'Missing required parameters']);
        return;
    }
    
    // Ensure status is valid
    $validStatuses = ['pending', 'approved', 'rejected'];
    if (!in_array($data['status'], $validStatuses)) {
        echo json_encode(['success' => false, 'message' => 'Invalid status value']);
        return;
    }
    
    try {
        $stmt = $pdo->prepare("UPDATE reviews SET status = ?, updated_at = NOW() WHERE id = ?");
        $stmt->execute([$data['status'], $data['review_id']]);
        
        if ($stmt->rowCount() > 0) {
            echo json_encode([
                'success' => true,
                'message' => 'Review status updated successfully'
            ]);
        } else {
            echo json_encode([
                'success' => false,
                'message' => 'Review not found or status not changed'
            ]);
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

function getReviewDetails($data) {
    global $pdo;
    
    // Validate inputs
    if (!isset($data['review_id'])) {
        echo json_encode(['success' => false, 'message' => 'Missing review ID']);
        return;
    }
    
    try {
        $stmt = $pdo->prepare("
            SELECT 
                r.*, 
                CONCAT(u.first_name, ' ', u.last_name) as user_name,
                o.id as order_number,
                o.created_at as order_date
            FROM reviews r
            LEFT JOIN users u ON r.user_id = u.id
            LEFT JOIN orders o ON r.order_id = o.id
            WHERE r.id = ?
        ");
        $stmt->execute([$data['review_id']]);
        $review = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($review) {
            echo json_encode([
                'success' => true,
                'review' => $review
            ]);
        } else {
            echo json_encode([
                'success' => false,
                'message' => 'Review not found'
            ]);
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}
?>
