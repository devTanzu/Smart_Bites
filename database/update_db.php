<?php
require_once 'php/config.php';

try {
    $pdo = getDBConnection();
    echo "Connected to database successfully.\n";
    
    // Update the status enum to include 'confirmed'
    $sql1 = "ALTER TABLE orders MODIFY COLUMN status ENUM('pending', 'confirmed', 'preparing', 'ready', 'delivered', 'cancelled') DEFAULT 'pending'";
    $pdo->exec($sql1);
    echo "Added 'confirmed' status to orders table.\n";
    
    // Add additional columns if they don't exist
    $checkColumns = $pdo->query("SHOW COLUMNS FROM orders LIKE 'city'");
    if ($checkColumns->rowCount() == 0) {
        $sql2 = "ALTER TABLE orders 
                ADD COLUMN city VARCHAR(100) AFTER delivery_address,
                ADD COLUMN state VARCHAR(50) AFTER city,
                ADD COLUMN zip_code VARCHAR(20) AFTER state,
                ADD COLUMN special_instructions TEXT AFTER notes";
        $pdo->exec($sql2);
        echo "Added additional columns to orders table.\n";
    } else {
        echo "Additional columns already exist.\n";
    }
    
    echo "Database updated successfully!\n";
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>
