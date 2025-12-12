<?php
header('Content-Type: application/json');
require_once '../config.php';

try {
    $pdo = getDBConnection();
    
    // Check if reviews exist
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM reviews");
    $reviewsCount = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    if ($reviewsCount < 1) {
        // Get a customer user ID
        $userStmt = $pdo->query("SELECT id FROM users WHERE role = 'customer' LIMIT 1");
        $userId = $userStmt->fetch(PDO::FETCH_ASSOC)['id'];
        
        if (!$userId) {
            // Create a sample user if none exists
            $stmt = $pdo->prepare("INSERT INTO users (first_name, last_name, email, password, role, created_at) 
                                  VALUES ('Sample', 'Customer', 'customer@example.com', 'sample123', 'customer', NOW())");
            $stmt->execute();
            $userId = $pdo->lastInsertId();
        }
        
        // Get restaurant ID
        $restaurantStmt = $pdo->query("SELECT id FROM restaurants WHERE name LIKE '%Smart Bites%' LIMIT 1");
        $restaurantId = $restaurantStmt->fetch(PDO::FETCH_ASSOC)['id'];
        
        if (!$restaurantId) {
            // Create a sample restaurant if none exists
            $stmt = $pdo->prepare("INSERT INTO restaurants (name, description, address, phone, email, is_active, created_at) 
                                  VALUES ('Smart Bites', 'Delicious healthy food', '123 Main St', '555-1234', 'info@smartbites.com', 1, NOW())");
            $stmt->execute();
            $restaurantId = $pdo->lastInsertId();
        }
        
        // Create 10 sample reviews with varied ratings
        $ratings = [3, 4, 4, 5, 5, 4, 5, 3, 4, 5]; // Average 4.2
        $results = [];
        
        foreach ($ratings as $rating) {
            $stmt = $pdo->prepare("INSERT INTO reviews (user_id, restaurant_id, rating, review_text, created_at) 
                                  VALUES (?, ?, ?, ?, DATE_SUB(NOW(), INTERVAL ? DAY))");
            $stmt->execute([
                $userId, 
                $restaurantId, 
                $rating, 
                'Sample review with ' . $rating . ' stars. The food was ' . ($rating >= 4 ? 'excellent' : 'good') . '!', 
                rand(1, 30) // Random date in the last 30 days
            ]);
            
            $results[] = [
                'id' => $pdo->lastInsertId(),
                'rating' => $rating
            ];
        }
        
        echo json_encode([
            'success' => true, 
            'message' => '10 sample reviews created successfully', 
            'reviews' => $results,
            'avg_rating' => array_sum($ratings) / count($ratings)
        ]);
    } else {
        // Make sure all reviews have restaurant_id
        $updateStmt = $pdo->prepare("UPDATE reviews SET restaurant_id = ? WHERE restaurant_id IS NULL");
        $restaurantStmt = $pdo->query("SELECT id FROM restaurants WHERE name LIKE '%Smart Bites%' LIMIT 1");
        $restaurantId = $restaurantStmt->fetch(PDO::FETCH_ASSOC)['id'];
        
        if ($restaurantId) {
            $updateStmt->execute([$restaurantId]);
            $updatedRows = $updateStmt->rowCount();
            
            echo json_encode([
                'success' => true, 
                'message' => $reviewsCount . ' reviews already exist', 
                'updated_reviews' => $updatedRows,
                'restaurant_id' => $restaurantId
            ]);
        } else {
            echo json_encode([
                'success' => false, 
                'message' => 'Restaurant not found'
            ]);
        }
    }
} catch (Exception $e) {
    echo json_encode([
        'success' => false, 
        'error' => $e->getMessage(),
        'error_trace' => $e->getTraceAsString()
    ]);
}
?>