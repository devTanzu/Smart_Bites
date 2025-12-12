<?php
session_start();
require_once '../config.php';

header('Content-Type: application/json');

try {
    $pdo = getDBConnection();
    $action = $_POST['action'] ?? $_GET['action'] ?? '';
    $itemId = (int)($_POST['item_id'] ?? 0);
    
    if (!isset($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }
    
    switch ($action) {
        case 'get_cart':
            $cart = [];
            $total = 0;
            
            if (!empty($_SESSION['cart'])) {
                foreach ($_SESSION['cart'] as $id => $item) {
                    $cart[] = [
                        'id' => $item['id'],
                        'name' => $item['name'],
                        'price' => $item['price'],
                        'quantity' => $item['quantity']
                    ];
                    $total += $item['price'] * $item['quantity'];
                }
            }
            
            echo json_encode([
                'success' => true,
                'cart' => $cart,
                'total' => number_format($total, 2),
                'cartCount' => array_sum(array_column($_SESSION['cart'] ?? [], 'quantity'))
            ]);
            break;
            
        case 'add':
            // Get item details from database
            $stmt = $pdo->prepare("SELECT * FROM menu_items WHERE id = ? AND is_available = 1");
            $stmt->execute([$itemId]);
            $item = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($item) {
                if (isset($_SESSION['cart'][$itemId])) {
                    $_SESSION['cart'][$itemId]['quantity']++;
                } else {
                    $_SESSION['cart'][$itemId] = [
                        'id' => $item['id'],
                        'name' => $item['name'],
                        'price' => $item['price'],
                        'quantity' => 1
                    ];
                }
                
                // Calculate cart total and count
                $cartTotal = 0;
                $cartCount = 0;
                foreach ($_SESSION['cart'] as $cartItem) {
                    $cartTotal += $cartItem['price'] * $cartItem['quantity'];
                    $cartCount += $cartItem['quantity'];
                }
                
                echo json_encode([
                    'success' => true,
                    'message' => $item['name'] . ' added to cart',
                    'cartCount' => $cartCount,
                    'cartTotal' => number_format($cartTotal, 2)
                ]);
            } else {
                echo json_encode([
                    'success' => false,
                    'message' => 'Item not found'
                ]);
            }
            break;
            
        case 'update':
            $quantity = (int)($_POST['quantity'] ?? 0);
            if (isset($_SESSION['cart'][$itemId])) {
                if ($quantity > 0) {
                    $_SESSION['cart'][$itemId]['quantity'] = $quantity;
                } else {
                    unset($_SESSION['cart'][$itemId]);
                }
                
                // Calculate cart total and count
                $cartTotal = 0;
                $cartCount = 0;
                foreach ($_SESSION['cart'] as $cartItem) {
                    $cartTotal += $cartItem['price'] * $cartItem['quantity'];
                    $cartCount += $cartItem['quantity'];
                }
                
                echo json_encode([
                    'success' => true,
                    'cartCount' => $cartCount,
                    'cartTotal' => number_format($cartTotal, 2)
                ]);
            } else {
                echo json_encode([
                    'success' => false,
                    'message' => 'Item not found in cart'
                ]);
            }
            break;
            
        case 'remove':
            if (isset($_SESSION['cart'][$itemId])) {
                unset($_SESSION['cart'][$itemId]);
                
                // Calculate cart total and count
                $cartTotal = 0;
                $cartCount = 0;
                foreach ($_SESSION['cart'] as $cartItem) {
                    $cartTotal += $cartItem['price'] * $cartItem['quantity'];
                    $cartCount += $cartItem['quantity'];
                }
                
                echo json_encode([
                    'success' => true,
                    'cartCount' => $cartCount,
                    'cartTotal' => number_format($cartTotal, 2)
                ]);
            } else {
                echo json_encode([
                    'success' => false,
                    'message' => 'Item not found in cart'
                ]);
            }
            break;
            
        default:
            echo json_encode([
                'success' => false,
                'message' => 'Invalid action'
            ]);
    }
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Error: ' . $e->getMessage()
    ]);
}