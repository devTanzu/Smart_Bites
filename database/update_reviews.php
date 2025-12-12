<?php
require_once __DIR__ . '/../php/config.php';

try {
    $pdo = getDBConnection();
    echo "Connected to database successfully.\n";
    
    // Read the SQL file
    $sql = file_get_contents(__DIR__ . '/update_reviews_table.sql');
    
    // Execute the SQL
    $pdo->exec($sql);
    
    echo "Reviews table updated successfully.\n";
    
    // Check if we have sample data
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM reviews");
    $count = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    if ($count == 0) {
        // Add sample reviews if table is empty
        $sampleReviews = [
            [1, 5, 'Excellent food and service!', 'The pizza was absolutely delicious and the delivery was super fast. Will definitely order again!', 'restaurant'],
            [1, 4, 'Great food, good delivery', 'The chicken wings were crispy and flavorful. Delivery took a bit longer than expected but the food was worth the wait.', 'food'],
            [1, 5, 'Fast and friendly delivery', 'The delivery person was very polite and the food arrived hot and fresh. Highly recommend!', 'delivery']
        ];
        
        $stmt = $pdo->prepare("
            INSERT INTO reviews (user_id, rating, title, review_text, review_type, status) 
            VALUES (?, ?, ?, ?, ?, 'approved')
        ");
        
        foreach ($sampleReviews as $review) {
            $stmt->execute($review);
        }
        
        echo "Added sample review data.\n";
    } else {
        echo "Review data already exists, no sample data added.\n";
    }
    
    echo "Update completed successfully.\n";
    
} catch (PDOException $e) {
    echo "Database error: " . $e->getMessage() . "\n";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>