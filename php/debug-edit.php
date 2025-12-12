<?php
// Debug log file to track menu item edits
session_start();
require_once '../php/config.php';

// Check if user is logged in as admin
if (!isset($_SESSION['logged_in']) || !$_SESSION['logged_in'] || $_SESSION['user_role'] !== 'restaurant_admin') {
    echo "Unauthorized access";
    exit;
}

// Get all POST data
echo "<h1>POST Data</h1>";
echo "<pre>";
print_r($_POST);
echo "</pre>";

// Try to perform an edit directly
if (isset($_POST['id'])) {
    $id = $_POST['id'];
    $name = $_POST['name'] ?? 'Test Item';
    $price = $_POST['price'] ?? 9.99;
    
    try {
        $pdo = getDBConnection();
        
        // Check if the item exists
        $checkStmt = $pdo->prepare("SELECT id FROM menu_items WHERE id = ?");
        $checkStmt->execute([$id]);
        $item = $checkStmt->fetch();
        
        echo "<h2>Item Check</h2>";
        if ($item) {
            echo "Item exists with ID: $id";
        } else {
            echo "Item NOT found with ID: $id";
        }
        
        // Try to update
        $stmt = $pdo->prepare("UPDATE menu_items SET name = ?, price = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
        $result = $stmt->execute([$name, $price, $id]);
        
        echo "<h2>Update Result</h2>";
        echo "Success: " . ($result ? "Yes" : "No") . "<br>";
        echo "Rows affected: " . $stmt->rowCount() . "<br>";
        
        if (!$result) {
            echo "<h3>Error Info</h3>";
            print_r($stmt->errorInfo());
        }
        
    } catch (Exception $e) {
        echo "<h2>Exception</h2>";
        echo $e->getMessage();
    }
}
?>
