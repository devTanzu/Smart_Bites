<?php
session_start();
require_once '../config.php';

header('Content-Type: application/json');

// Debug session info
error_log("Session data: " . print_r($_SESSION, true));

// Check if user is logged in and is super admin
if (!isset($_SESSION['logged_in']) || !$_SESSION['logged_in']) {
    error_log("User not logged in");
    http_response_code(403);
    echo json_encode(['error' => 'Not logged in']);
    exit;
}

if ($_SESSION['user_role'] !== 'super_admin') {
    error_log("User role is: " . ($_SESSION['user_role'] ?? 'undefined'));
    http_response_code(403);
    echo json_encode(['error' => 'Access denied. Super admin required. Current role: ' . ($_SESSION['user_role'] ?? 'undefined')]);
    exit;
}

try {
    $pdo = getDBConnection();
    
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        // Get all users with their roles
        $stmt = $pdo->prepare("
            SELECT 
                u.id,
                u.first_name,
                u.last_name,
                u.email,
                u.phone,
                u.address,
                u.role,
                u.is_active,
                u.is_blocked,
                u.created_at
            FROM users u
            ORDER BY u.created_at DESC
        ");
        
        $stmt->execute();
        $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo json_encode([
            'success' => true,
            'users' => $users
        ]);
        
    } elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
        // Update user status (block/unblock)
        $data = json_decode(file_get_contents('php://input'), true);
        $userId = $data['user_id'] ?? null;
        $action = $data['action'] ?? null;
        
        if (!$userId || !$action) {
            echo json_encode(['error' => 'User ID and action required']);
            exit;
        }
        
        if ($action === 'block') {
            $stmt = $pdo->prepare("UPDATE users SET is_blocked = TRUE WHERE id = ?");
            $stmt->execute([$userId]);
            echo json_encode(['success' => true, 'message' => 'User blocked successfully']);
        } elseif ($action === 'unblock') {
            $stmt = $pdo->prepare("UPDATE users SET is_blocked = FALSE WHERE id = ?");
            $stmt->execute([$userId]);
            echo json_encode(['success' => true, 'message' => 'User unblocked successfully']);
        } else {
            echo json_encode(['error' => 'Invalid action']);
        }
        
    } else {
        http_response_code(405);
        echo json_encode(['error' => 'Method not allowed']);
    }
    
} catch (Exception $e) {
    error_log("Database error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Server error: ' . $e->getMessage()]);
}
?>
