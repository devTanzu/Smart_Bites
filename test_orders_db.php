<?php
session_start();
require_once 'php/config.php';

// Set up a test session as restaurant admin for testing
$_SESSION['logged_in'] = true;
$_SESSION['user_id'] = 1;
$_SESSION['user_role'] = 'restaurant_admin';

try {
    $pdo = getDBConnection();
    
    echo "<h3>Database Status Check</h3>";
    
    // Check if orders table has the new status values
    $stmt = $pdo->query("SHOW COLUMNS FROM orders LIKE 'status'");
    $statusColumn = $stmt->fetch(PDO::FETCH_ASSOC);
    echo "<p><strong>Orders Status Column:</strong> " . $statusColumn['Type'] . "</p>";
    
    // Check current orders
    $stmt = $pdo->query("SELECT id, status, total_amount, created_at FROM orders ORDER BY id DESC LIMIT 5");
    $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<h4>Recent Orders:</h4>";
    if (count($orders) > 0) {
        echo "<table border='1' cellpadding='10'>";
        echo "<tr><th>ID</th><th>Status</th><th>Amount</th><th>Created</th></tr>";
        foreach ($orders as $order) {
            echo "<tr>";
            echo "<td>#{$order['id']}</td>";
            echo "<td>{$order['status']}</td>";
            echo "<td>tk{$order['total_amount']}</td>";
            echo "<td>{$order['created_at']}</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p>No orders found in database.</p>";
    }
    
    echo "<hr>";
    echo "<p><a href='restaurant-admin.php'>Go to Restaurant Admin Dashboard</a></p>";
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
