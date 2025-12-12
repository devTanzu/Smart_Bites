<?php
require_once '../php/config.php';

try {
    $pdo = getDBConnection();
    
    echo "Checking current database status...\n\n";
    
    // Check current status enum
    $stmt = $pdo->query('SHOW COLUMNS FROM orders LIKE "status"');
    $result = $stmt->fetch();
    echo "Current status enum: " . $result['Type'] . "\n\n";
    
    // Check if delivery_person_id column exists
    $stmt = $pdo->query('SHOW COLUMNS FROM orders LIKE "delivery_person_id"');
    $result = $stmt->fetch();
    if ($result) {
        echo "delivery_person_id column exists\n";
        echo "Column details: " . $result['Type'] . " " . $result['Null'] . " " . $result['Key'] . "\n\n";
    } else {
        echo "delivery_person_id column does NOT exist\n\n";
    }
    
    echo "=== REVERTING DATABASE CHANGES ===\n\n";
    
    // 1. Revert status enum to original
    echo "1. Reverting status enum to original values...\n";
    $pdo->exec("ALTER TABLE orders MODIFY COLUMN status ENUM('pending', 'preparing', 'ready', 'delivered', 'cancelled') DEFAULT 'pending'");
    echo "✓ Status enum reverted\n\n";
    
    // 2. Remove delivery_person_id column if it exists
    $stmt = $pdo->query('SHOW COLUMNS FROM orders LIKE "delivery_person_id"');
    $result = $stmt->fetch();
    if ($result) {
        echo "2. Removing delivery_person_id column...\n";
        $pdo->exec("ALTER TABLE orders DROP FOREIGN KEY orders_ibfk_2");
        $pdo->exec("ALTER TABLE orders DROP COLUMN delivery_person_id");
        echo "✓ delivery_person_id column removed\n\n";
    } else {
        echo "2. delivery_person_id column was not present, nothing to remove\n\n";
    }
    
    echo "=== DATABASE REVERT COMPLETED ===\n";
    echo "Your database has been restored to its original state.\n";
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
    echo "Some changes may have been partially reverted.\n";
}
?>
