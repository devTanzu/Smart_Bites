<?php
header('Content-Type: application/json');
require_once '../config.php';

try {
    $pdo = getDBConnection();
    
    // Check if we already have sample reviews
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM reviews");
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($result['count'] > 0) {
        echo json_encode(['success' => true, 'message' => 'Sample reviews already exist', 'count' => $result['count']]);
        exit;
    }
    
    // Insert sample reviews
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
    
    // Create sample reviews with different ratings and dates
    $reviewData = [
        [
            'user_id' => $customers[0], 
            'rating' => 5, 
            'title' => 'Excellent food!',
            'review_text' => 'The food was amazing and the service was excellent. Highly recommended!',
            'days_ago' => 5
        ],
        [
            'user_id' => $customers[0], 
            'rating' => 4, 
            'title' => 'Great experience',
            'review_text' => 'Good food, reasonable prices, and friendly staff.',
            'days_ago' => 10
        ],
        [
            'user_id' => count($customers) > 1 ? $customers[1] : $customers[0], 
            'rating' => 5, 
            'title' => 'Best burger in town',
            'review_text' => 'Their burgers are absolutely fantastic. Will definitely come back!',
            'days_ago' => 15
        ],
        [
            'user_id' => count($customers) > 2 ? $customers[2] : $customers[0], 
            'rating' => 4, 
            'title' => 'Quick delivery',
            'review_text' => 'Food arrived hot and on time. Good portion sizes too.',
            'days_ago' => 20
        ]
    ];
    
    $reviewCount = 0;
    
    // Check if the reviews table has the title column
    $stmt = $pdo->query("DESCRIBE reviews");
    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
    $hasTitle = in_array('title', $columns);
    $hasStatus = in_array('status', $columns);
    
    foreach ($reviewData as $review) {
        $date = date('Y-m-d H:i:s', strtotime('-' . $review['days_ago'] . ' days'));
        
        if ($hasTitle && $hasStatus) {
            $stmt = $pdo->prepare("
                INSERT INTO reviews (user_id, restaurant_id, rating, title, review_text, review_type, created_at, status) 
                VALUES (?, ?, ?, ?, ?, 'restaurant', ?, 'approved')
            ");
            $stmt->execute([
                $review['user_id'],
                $restaurantId,
                $review['rating'],
                $review['title'],
                $review['review_text'],
                $date
            ]);
        } elseif ($hasTitle) {
            $stmt = $pdo->prepare("
                INSERT INTO reviews (user_id, restaurant_id, rating, title, review_text, review_type, created_at) 
                VALUES (?, ?, ?, ?, ?, 'restaurant', ?)
            ");
            $stmt->execute([
                $review['user_id'],
                $restaurantId,
                $review['rating'],
                $review['title'],
                $review['review_text'],
                $date
            ]);
        } else {
            $stmt = $pdo->prepare("
                INSERT INTO reviews (user_id, restaurant_id, rating, review_text, review_type, created_at) 
                VALUES (?, ?, ?, ?, 'restaurant', ?)
            ");
            $stmt->execute([
                $review['user_id'],
                $restaurantId,
                $review['rating'],
                $review['review_text'],
                $date
            ]);
        }
        
        $reviewCount++;
    }
    
    $pdo->commit();
    
    echo json_encode([
        'success' => true,
        'message' => "Successfully created $reviewCount sample reviews"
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