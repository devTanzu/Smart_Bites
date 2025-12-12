<?php
session_start();
require_once '../config.php';

header('Content-Type: application/json');

// Check if user is logged in
if (!isset($_SESSION['user_id']) || !isset($_SESSION['logged_in']) || !$_SESSION['logged_in']) {
    echo json_encode([
        'success' => false,
        'message' => 'Please log in to manage favorites'
    ]);
    exit;
}

// Validate request
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid request method'
    ]);
    exit;
}

// Get database connection
try {
    $pdo = getDBConnection();
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Database connection error'
    ]);
    exit;
}

$user_id = $_SESSION['user_id'];
$action = $_POST['action'] ?? '';

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

try {
    switch ($action) {
        case 'toggle':
            $item_id = isset($_POST['item_id']) ? (int)$_POST['item_id'] : 0;
            
            if (!$item_id) {
                echo json_encode([
                    'success' => false,
                    'message' => 'Invalid item ID'
                ]);
                exit;
            }

            // Verify menu item exists
            $stmt = $pdo->prepare("SELECT id FROM menu_items WHERE id = ?");
            $stmt->execute([$item_id]);
            $menuItem = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$menuItem) {
                echo json_encode([
                    'success' => false,
                    'message' => 'Menu item does not exist'
                ]);
                exit;
            }

            // Check if item exists in favorites
            $stmt = $pdo->prepare("SELECT id FROM user_favorites WHERE user_id = ? AND menu_item_id = ?");
            $stmt->execute([$user_id, $item_id]);
            $favorite = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($favorite) {
                // Remove from favorites
                $stmt = $pdo->prepare("DELETE FROM user_favorites WHERE user_id = ? AND menu_item_id = ?");
                $stmt->execute([$user_id, $item_id]);
                echo json_encode([
                    'success' => true,
                    'isFavorite' => false,
                    'message' => 'Removed from favorites'
                ]);
            } else {
                // Add to favorites
                $stmt = $pdo->prepare("INSERT INTO user_favorites (user_id, menu_item_id) VALUES (?, ?)");
                $stmt->execute([$user_id, $item_id]);
                echo json_encode([
                    'success' => true,
                    'isFavorite' => true,
                    'message' => 'Added to favorites'
                ]);
            }
            break;

        case 'get':
            // Get user's favorites
            $stmt = $pdo->prepare("
                SELECT m.*, uf.id as favorite_id 
                FROM menu_items m 
                INNER JOIN user_favorites uf ON m.id = uf.menu_item_id 
                WHERE uf.user_id = ?
            ");
            $stmt->execute([$user_id]);
            $favorites = $stmt->fetchAll(PDO::FETCH_ASSOC);
            echo json_encode([
                'success' => true,
                'favorites' => $favorites
            ]);
            break;

        default:
            echo json_encode([
                'success' => false,
                'message' => 'Invalid action'
            ]);
    }
} catch (PDOException $e) {
    $errorMessage = $e->getMessage();
    error_log("Favorites API Error: " . $errorMessage);
    error_log("SQL State: " . $e->getCode());
    error_log("Stack Trace: " . $e->getTraceAsString());
    
    echo json_encode([
        'success' => false,
        'message' => 'Database error occurred: ' . $errorMessage,
        'errorCode' => $e->getCode()
    ]);
}