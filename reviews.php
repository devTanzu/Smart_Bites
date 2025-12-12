<?php
session_start();
require_once 'php/config.php';

// Check if user is logged in
$isLoggedIn = isset($_SESSION['logged_in']) && $_SESSION['logged_in'];
$userId = $isLoggedIn ? $_SESSION['user_id'] : null;
$userName = $isLoggedIn ? $_SESSION['user_name'] : 'Guest';

// Get user orders for review selection (only if logged in)
$userOrders = [];
if ($isLoggedIn) {
    try {
        $pdo = getDBConnection();
        $stmt = $pdo->prepare("SELECT o.id, o.created_at, COUNT(oi.id) as item_count, o.total_amount 
                              FROM orders o 
                              LEFT JOIN order_items oi ON o.id = oi.order_id 
                              WHERE o.user_id = ? AND o.status = 'delivered'
                              GROUP BY o.id 
                              ORDER BY o.created_at DESC 
                              LIMIT 10");
        $stmt->execute([$userId]);
        $userOrders = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        // Silently handle error
    }
}

// Include the HTML template
include 'reviews.html';
?>
