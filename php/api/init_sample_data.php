<?php
header('Content-Type: application/json');
require_once '../config.php';

try {
    $pdo = getDBConnection();
    
    // First, check the restaurant table
    $restaurantStmt = $pdo->query("SELECT COUNT(*) as count FROM restaurants WHERE name LIKE '%Smart Bites%'");
    $restaurantCount = $restaurantStmt->fetchColumn();
    
    if ($restaurantCount == 0) {
        // Create a Smart Bites restaurant if it doesn't exist
        $stmt = $pdo->prepare("
            INSERT INTO restaurants (name, description, address, phone, email, is_active) 
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            'Smart Bites',
            'Delicious food delivered to your doorstep',
            '123 Main Street',
            '+1234567890',
            'info@smartbites.com',
            1
        ]);
        $restaurantId = $pdo->lastInsertId();
    } else {
        // Get the existing restaurant ID
        $stmt = $pdo->query("SELECT id FROM restaurants WHERE name LIKE '%Smart Bites%' LIMIT 1");
        $restaurantId = $stmt->fetchColumn();
    }
    
    // Check if we have users
    $userStmt = $pdo->query("SELECT COUNT(*) as count FROM users");
    $userCount = $userStmt->fetchColumn();
    
    if ($userCount == 0) {
        // Create some sample users
        $users = [
            ['John', 'Doe', 'john@example.com', 'customer'],
            ['Jane', 'Smith', 'jane@example.com', 'customer'],
            ['Admin', 'User', 'admin@smartbites.com', 'restaurant_admin']
        ];
        
        foreach ($users as $user) {
            $stmt = $pdo->prepare("
                INSERT INTO users (first_name, last_name, email, password, role, created_at)
                VALUES (?, ?, ?, ?, ?, NOW())
            ");
            $stmt->execute([
                $user[0],
                $user[1],
                $user[2],
                password_hash('password123', PASSWORD_DEFAULT),
                $user[3]
            ]);
        }
    }
    
    // Get customers
    $stmt = $pdo->query("SELECT id FROM users WHERE role = 'customer' LIMIT 3");
    $customers = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    if (empty($customers)) {
        $customers = [1]; // Fallback
    }
    
    // Check if we have orders
    $orderStmt = $pdo->query("SELECT COUNT(*) as count FROM orders");
    $orderCount = $orderStmt->fetchColumn();
    
    if ($orderCount == 0) {
        // Create sample orders
        $orderData = [
            ['amount' => 25.50, 'days_ago' => 2],
            ['amount' => 32.75, 'days_ago' => 7],
            ['amount' => 18.99, 'days_ago' => 14],
            ['amount' => 45.25, 'days_ago' => 20]
        ];
        
        foreach ($orderData as $index => $order) {
            $customerId = $customers[rand(0, count($customers) - 1)]; // Random customer
            $date = date('Y-m-d H:i:s', strtotime('-' . $order['days_ago'] . ' days'));
            
            $stmt = $pdo->prepare("
                INSERT INTO orders (user_id, restaurant_id, order_date, total_amount, status, created_at) 
                VALUES (?, ?, ?, ?, 'completed', ?)
            ");
            $stmt->execute([
                $customerId,
                $restaurantId,
                $date,
                $order['amount'],
                $date
            ]);
        }
    }
    
    // Check if we have reviews
    $reviewStmt = $pdo->query("SELECT COUNT(*) as count FROM reviews");
    $reviewCount = $reviewStmt->fetchColumn();
    
    if ($reviewCount == 0) {
        // Check the reviews table structure
        $stmt = $pdo->query("DESCRIBE reviews");
        $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
        $hasTitle = in_array('title', $columns);
        $hasRestaurantId = in_array('restaurant_id', $columns);
        
        // Create sample reviews
        $reviewData = [
            [
                'rating' => 5, 
                'title' => 'Excellent food!',
                'text' => 'The food was amazing and the service was excellent. Highly recommended!',
                'days_ago' => 5
            ],
            [
                'rating' => 4, 
                'title' => 'Great experience',
                'text' => 'Good food, reasonable prices, and friendly staff.',
                'days_ago' => 10
            ],
            [
                'rating' => 5, 
                'title' => 'Best burger in town',
                'text' => 'Their burgers are absolutely fantastic. Will definitely come back!',
                'days_ago' => 15
            ],
            [
                'rating' => 4, 
                'title' => 'Quick delivery',
                'text' => 'Food arrived hot and on time. Good portion sizes too.',
                'days_ago' => 20
            ]
        ];
        
        foreach ($reviewData as $index => $review) {
            $customerId = $customers[rand(0, count($customers) - 1)]; // Random customer
            $date = date('Y-m-d H:i:s', strtotime('-' . $review['days_ago'] . ' days'));
            
            // Build SQL dynamically based on columns
            $sql = "INSERT INTO reviews (user_id";
            $params = [$customerId];
            
            // Check if restaurant_id column exists in reviews table
            $hasRestaurantIdColumn = false;
            try {
                $columnsStmt = $pdo->query("SHOW COLUMNS FROM reviews");
                $columns = $columnsStmt->fetchAll(PDO::FETCH_COLUMN);
                $hasRestaurantIdColumn = in_array('restaurant_id', $columns);
            } catch (Exception $e) {
                // If we can't check columns, assume it has restaurant_id
                $hasRestaurantIdColumn = true;
            }
            
            // Always try to add restaurant_id
            $sql .= ", restaurant_id";
            $params[] = $restaurantId;
            
            // Add required columns
            $sql .= ", rating, review_type, review_text";
            $params[] = $review['rating'];
            $params[] = 'restaurant';
            $params[] = $review['text'];
            
            // Add title if column exists
            if ($hasTitle) {
                $sql .= ", title";
                $params[] = $review['title'];
            }
            
            // Add created_at
            $sql .= ", created_at) VALUES (" . implode(", ", array_fill(0, count($params), "?")) . ", ?)";
            $params[] = $date;
            
            // Execute query
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
        }
    }
    
    // Count everything
    $restaurantStmt = $pdo->query("SELECT COUNT(*) FROM restaurants");
    $userStmt = $pdo->query("SELECT COUNT(*) FROM users");
    $orderStmt = $pdo->query("SELECT COUNT(*) FROM orders");
    $reviewStmt = $pdo->query("SELECT COUNT(*) FROM reviews");
    
    echo json_encode([
        'success' => true,
        'message' => 'Sample data initialized successfully',
        'counts' => [
            'restaurants' => $restaurantStmt->fetchColumn(),
            'users' => $userStmt->fetchColumn(),
            'orders' => $orderStmt->fetchColumn(),
            'reviews' => $reviewStmt->fetchColumn()
        ]
    ]);
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Error: ' . $e->getMessage()
    ]);
}
?>