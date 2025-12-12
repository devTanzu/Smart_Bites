<?php
session_start();
require_once '../config.php';

// Ensure no output has been sent before headers
if (!headers_sent()) {
    header('Content-Type: application/json');
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Methods: GET, POST, PUT, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type, Accept');
}

// Turn off error display and enable error logging
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

try {
    $pdo = getDBConnection();
    
    // Handle both GET and POST requests
    $input = json_decode(file_get_contents('php://input'), true);
    $action = $input['action'] ?? $_GET['action'] ?? 'create';
    
    switch ($action) {
        case 'create':
            createOrder($pdo);
            break;
        case 'list':
            getOrders($pdo);
            break;
        case 'details':
            getOrderDetails($pdo);
            break;
        case 'update':
            updateOrder($pdo);
            break;
        case 'track':
            trackOrder($pdo);
            break;
        case 'get_restaurant_stats':
            getRestaurantStats($pdo, $input);
            break;
        case 'assign_delivery':
            assignDeliveryPerson($pdo, $input);
            break;
        case 'get_delivery_persons':
            getDeliveryPersons($pdo);
            break;
        case 'get_assigned_orders':
            getAssignedOrders($pdo);
            break;
        default:
            http_response_code(400);
            echo json_encode(['error' => 'Invalid action']);
    }
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Server error: ' . $e->getMessage()]);
}

function createOrder($pdo) {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        echo json_encode(['error' => 'Method not allowed']);
        return;
    }
    
    // Check if user is logged in
    if (!isset($_SESSION['user_id'])) {
        http_response_code(401);
        echo json_encode(['error' => 'User not authenticated']);
        return;
    }
    
    $input = json_decode(file_get_contents('php://input'), true);
    
    $userId = $_SESSION['user_id'];
    $items = $input['items'] ?? [];
    $deliveryAddress = $input['delivery_address'] ?? '';
    $deliveryPhone = $input['delivery_phone'] ?? '';
    $paymentMethod = $input['payment_method'] ?? 'cash';
    $notes = $input['notes'] ?? '';
    
    // Calculate total amount
    $total = 0;
    foreach ($items as $item) {
        $total += $item['price'] * $item['quantity'];
    }
    
    // Validate input
    if (empty($items)) {
        http_response_code(400);
        echo json_encode(['error' => 'No items in order']);
        return;
    }
    
    if (empty($deliveryAddress) || empty($deliveryPhone)) {
        http_response_code(400);
        echo json_encode(['error' => 'Delivery address and phone are required']);
        return;
    }
    
    try {
        $pdo->beginTransaction();
        
        // Validate menu items and calculate total
        $total = 0;
        foreach ($items as $item) {
            $stmt = $pdo->prepare("SELECT price FROM menu_items WHERE id = ? AND is_available = 1");
            $stmt->execute([$item['id']]);
            $menuItem = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$menuItem) {
                throw new Exception("Item with ID {$item['id']} not available");
            }
            
            $total += $menuItem['price'] * $item['quantity'];
        }
        
        // Insert order with basic fields
        $stmt = $pdo->prepare("INSERT INTO orders (user_id, total_amount, delivery_address, delivery_phone, payment_method, notes, status, payment_status) VALUES (?, ?, ?, ?, ?, ?, 'pending', 'pending')");
        $stmt->execute([$userId, $total, $deliveryAddress, $deliveryPhone, $paymentMethod, $notes]);
        
        // Get the order ID
        $orderId = $pdo->lastInsertId();
        
        // Add order items
        $stmt = $pdo->prepare("INSERT INTO order_items (order_id, menu_item_id, quantity, price) VALUES (?, ?, ?, ?)");
        foreach ($items as $item) {
            $menuStmt = $pdo->prepare("SELECT price FROM menu_items WHERE id = ?");
            $menuStmt->execute([$item['id']]);
            $menuItem = $menuStmt->fetch(PDO::FETCH_ASSOC);
            
            if ($menuItem) {
                $stmt->execute([$orderId, $item['id'], $item['quantity'], $menuItem['price']]);
            }
        }
        
        $pdo->commit();
        
        // Clear the cart after successful order
        unset($_SESSION['cart']);
        
        echo json_encode([
            'success' => true,
            'message' => 'Order created successfully',
            'order_id' => $orderId
        ]);
        
    } catch (Exception $e) {
        $pdo->rollBack();
        echo json_encode(['error' => $e->getMessage()]);
    }
}

function getOrders($pdo) {
    if (!isset($_SESSION['user_id'])) {
        http_response_code(401);
        echo json_encode(['error' => 'User not authenticated']);
        return;
    }
    
    $userId = $_SESSION['user_id'];
    $limit = $_GET['limit'] ?? 10;
    $offset = $_GET['offset'] ?? 0;
    
    $sql = "SELECT o.*, COUNT(oi.id) as item_count 
            FROM orders o 
            LEFT JOIN order_items oi ON o.id = oi.order_id 
            WHERE o.user_id = ? 
            GROUP BY o.id 
            ORDER BY o.created_at DESC 
            LIMIT ? OFFSET ?";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$userId, (int)$limit, (int)$offset]);
    $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'data' => $orders
    ]);
}

function getOrderDetails($pdo) {
    $input = json_decode(file_get_contents('php://input'), true);
    $orderId = $input['order_id'] ?? $_GET['order_id'] ?? null;
    
    if (!$orderId) {
        echo json_encode(['status' => 'error', 'message' => 'Order ID is required']);
        return;
    }
    
    // Check if user is logged in
    if (!isset($_SESSION['user_id'])) {
        echo json_encode(['status' => 'error', 'message' => 'User not authenticated']);
        return;
    }
    
    $userId = $_SESSION['user_id'];
    $userRole = $_SESSION['user_role'] ?? 'customer';
    
    // Restaurant admins can view any order, customers can only view their own
    if ($userRole === 'restaurant_admin' || $userRole === 'super_admin') {
        $stmt = $pdo->prepare("SELECT o.*, u.first_name, u.last_name, u.email, u.phone,
                              dp.id as delivery_person_id, du.first_name as delivery_first_name, 
                              du.last_name as delivery_last_name, du.phone as delivery_phone,
                              dp.vehicle_type, dp.vehicle_number
                              FROM orders o 
                              LEFT JOIN users u ON o.user_id = u.id 
                              LEFT JOIN delivery_persons dp ON o.delivery_person_id = dp.id
                              LEFT JOIN users du ON dp.user_id = du.id
                              WHERE o.id = ?");
        $stmt->execute([$orderId]);
    } else {
        $stmt = $pdo->prepare("SELECT o.*, u.first_name, u.last_name, u.email, u.phone,
                              dp.id as delivery_person_id, du.first_name as delivery_first_name, 
                              du.last_name as delivery_last_name, du.phone as delivery_phone,
                              dp.vehicle_type, dp.vehicle_number
                              FROM orders o 
                              LEFT JOIN users u ON o.user_id = u.id 
                              LEFT JOIN delivery_persons dp ON o.delivery_person_id = dp.id
                              LEFT JOIN users du ON dp.user_id = du.id
                              WHERE o.id = ? AND o.user_id = ?");
        $stmt->execute([$orderId, $userId]);
    }
    
    $order = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$order) {
        echo json_encode(['status' => 'error', 'message' => 'Order not found']);
        return;
    }
    
    // Add customer name for display
    $order['customer_name'] = trim($order['first_name'] . ' ' . $order['last_name']);
    $order['customer_email'] = $order['email'];
    
    // Add delivery person info if assigned
    if ($order['delivery_person_id']) {
        $order['delivery_person'] = [
            'id' => $order['delivery_person_id'],
            'name' => trim($order['delivery_first_name'] . ' ' . $order['delivery_last_name']),
            'phone' => $order['delivery_phone'],
            'vehicle_type' => $order['vehicle_type'],
            'vehicle_number' => $order['vehicle_number']
        ];
    } else {
        $order['delivery_person'] = null;
    }
    
    // Get order items
    $stmt = $pdo->prepare("SELECT oi.*, mi.name, mi.description 
                          FROM order_items oi 
                          LEFT JOIN menu_items mi ON oi.menu_item_id = mi.id 
                          WHERE oi.order_id = ?");
    $stmt->execute([$orderId]);
    $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'status' => 'success',
        'data' => [
            'order' => $order,
            'items' => $items
        ]
    ]);
}

function updateOrder($pdo) {
    // Check if user is logged in and has appropriate role
    if (!isset($_SESSION['user_id'])) {
        echo json_encode(['status' => 'error', 'message' => 'User not authenticated']);
        return;
    }
    
    $userRole = $_SESSION['user_role'] ?? 'customer';
    $userId = $_SESSION['user_id'];
    
    $input = json_decode(file_get_contents('php://input'), true);
    
    $orderId = $input['order_id'] ?? null;
    $status = $input['status'] ?? null;
    $paymentStatus = $input['payment_status'] ?? null;
    $note = $input['note'] ?? '';
    $deliveryPersonId = $input['delivery_person_id'] ?? null;
    
    if (!$orderId) {
        echo json_encode(['status' => 'error', 'message' => 'Order ID is required']);
        return;
    }
    
    // Check if order exists and user has permission to update it
    $stmt = $pdo->prepare("SELECT o.*, dp.user_id as delivery_user_id FROM orders o 
                          LEFT JOIN delivery_persons dp ON o.delivery_person_id = dp.id 
                          WHERE o.id = ?");
    $stmt->execute([$orderId]);
    $order = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$order) {
        echo json_encode(['status' => 'error', 'message' => 'Order not found']);
        return;
    }
    
    // Permission checks
    $canUpdate = false;
    
    if ($userRole === 'restaurant_admin' || $userRole === 'super_admin') {
        $canUpdate = true;
    } elseif ($userRole === 'delivery_person') {
        // Delivery persons can only update orders assigned to them
        if ($order['delivery_user_id'] == $userId) {
            $canUpdate = true;
            // Delivery persons can only update status, not payment status or reassign
            if ($paymentStatus !== null || $deliveryPersonId !== null) {
                echo json_encode(['status' => 'error', 'message' => 'Delivery persons cannot update payment status or reassign orders']);
                return;
            }
            // Delivery persons can only set specific statuses
            if ($status && !in_array($status, ['out_for_delivery', 'delivered'])) {
                echo json_encode(['status' => 'error', 'message' => 'Invalid status update for delivery person']);
                return;
            }
        }
    }
    
    if (!$canUpdate) {
        echo json_encode(['status' => 'error', 'message' => 'Insufficient permissions']);
        return;
    }
    
    $updates = [];
    $params = [];
    
    if ($status) {
        $updates[] = "status = ?";
        $params[] = $status;
        
        // Automatically update payment status when order is delivered
        if ($status === 'delivered' && !$paymentStatus) {
            $updates[] = "payment_status = ?";
            $params[] = 'paid';
        }
    }
    
    if ($paymentStatus) {
        $updates[] = "payment_status = ?";
        $params[] = $paymentStatus;
    }
    
    // Handle delivery person assignment (only for admins)
    if ($deliveryPersonId && ($userRole === 'restaurant_admin' || $userRole === 'super_admin')) {
        $updates[] = "delivery_person_id = ?";
        $params[] = $deliveryPersonId;
        
        if (!$status) {
            // If assigning delivery person without status update, set to assigned
            $updates[] = "status = ?";
            $params[] = 'assigned';
        }
    }
    
    if (empty($updates)) {
        echo json_encode(['status' => 'error', 'message' => 'No updates provided']);
        return;
    }
    
    // Add updated timestamp
    $updates[] = "updated_at = NOW()";
    $params[] = $orderId;
    
    $sql = "UPDATE orders SET " . implode(', ', $updates) . " WHERE id = ?";
    
    try {
        $stmt = $pdo->prepare($sql);
        $result = $stmt->execute($params);
        
        if ($result) {
                // If order was marked as delivered, increment delivery person's total deliveries
                if ($status === 'delivered' && $order['delivery_person_id']) {
                    $stmt = $pdo->prepare("UPDATE delivery_persons SET total_deliveries = total_deliveries + 1 WHERE id = ?");
                    $stmt->execute([$order['delivery_person_id']]);
                }

                // If order was previously delivered and is now being reverted, decrement total_deliveries
                if ($order['status'] === 'delivered' && $status !== 'delivered' && $order['delivery_person_id']) {
                    $stmt = $pdo->prepare("UPDATE delivery_persons SET total_deliveries = GREATEST(total_deliveries - 1, 0) WHERE id = ?");
                    $stmt->execute([$order['delivery_person_id']]);
                }

                echo json_encode([
                    'status' => 'success',
                    'message' => 'Order updated successfully'
                ]);
            } else {
                echo json_encode(['status' => 'error', 'message' => 'Failed to update order']);
            }
    } catch (Exception $e) {
        echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
    }
}

function trackOrder($pdo) {
    $orderId = $_GET['order_id'] ?? null;
    
    if (!$orderId) {
        echo json_encode(['error' => 'Order ID is required']);
        return;
    }
    
    $stmt = $pdo->prepare("SELECT o.*, u.first_name, u.last_name, u.phone 
                          FROM orders o 
                          LEFT JOIN users u ON o.user_id = u.id 
                          WHERE o.id = ?");
    $stmt->execute([$orderId]);
    $order = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$order) {
        echo json_encode(['error' => 'Order not found']);
        return;
    }
    
    // Calculate estimated delivery time
    $createdTime = strtotime($order['created_at']);
    $estimatedDelivery = date('Y-m-d H:i:s', $createdTime + (30 * 60)); // 30 minutes from order time
    
    echo json_encode([
        'success' => true,
        'order' => $order,
        'estimated_delivery' => $estimatedDelivery,
        'status_description' => getStatusDescription($order['status'])
    ]);
}

function getRestaurantStats($pdo, $input) {
    $restaurantId = $input['restaurant_id'] ?? null;
    
    if (!$restaurantId) {
        echo json_encode(['success' => false, 'error' => 'Restaurant ID is required']);
        return;
    }
    
    try {
        // Get total orders and revenue for the restaurant
        $stmt = $pdo->prepare("
            SELECT 
                COUNT(o.id) as total_orders,
                COALESCE(SUM(o.total_amount), 0) as total_revenue,
                COALESCE(AVG(o.total_amount), 0) as avg_order_value
            FROM orders o
            JOIN order_items oi ON o.id = oi.order_id
            JOIN menu_items mi ON oi.menu_item_id = mi.id
            WHERE mi.restaurant_id = ?
        ");
        $stmt->execute([$restaurantId]);
        $stats = $stmt->fetch(PDO::FETCH_ASSOC);
        
        echo json_encode([
            'success' => true,
            'stats' => [
                'total_orders' => (int)$stats['total_orders'],
                'total_revenue' => number_format((float)$stats['total_revenue'], 2),
                'avg_order_value' => number_format((float)$stats['avg_order_value'], 2)
            ]
        ]);
        
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
    }
}

function getStatusDescription($status) {
    $descriptions = [
        'pending' => 'Your order has been received and is being processed',
        'preparing' => 'Your food is being prepared in the kitchen',
        'ready' => 'Your order is ready for delivery',
        'assigned' => 'Your order has been assigned to a delivery person',
        'out_for_delivery' => 'Your order is out for delivery',
        'delivered' => 'Your order has been delivered',
        'cancelled' => 'Your order has been cancelled'
    ];
    
    return $descriptions[$status] ?? 'Unknown status';
}

function assignDeliveryPerson($pdo, $input) {
    // Check if user has permission to assign delivery persons
    if (!isset($_SESSION['user_id'])) {
        echo json_encode(['status' => 'error', 'message' => 'User not authenticated']);
        return;
    }
    
    $userRole = $_SESSION['user_role'] ?? 'customer';
    if ($userRole !== 'restaurant_admin' && $userRole !== 'super_admin') {
        echo json_encode(['status' => 'error', 'message' => 'Insufficient permissions']);
        return;
    }
    
    $orderId = $input['order_id'] ?? null;
    $deliveryPersonId = $input['delivery_person_id'] ?? null;
    
    if (!$orderId || !$deliveryPersonId) {
        echo json_encode(['status' => 'error', 'message' => 'Order ID and Delivery Person ID are required']);
        return;
    }
    
    try {
        // Check if order exists and is in a state that can be assigned
        $stmt = $pdo->prepare("SELECT status, delivery_person_id FROM orders WHERE id = ?");
        $stmt->execute([$orderId]);
        $order = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$order) {
            echo json_encode(['status' => 'error', 'message' => 'Order not found']);
            return;
        }
        
        if ($order['status'] === 'cancelled' || $order['status'] === 'delivered') {
            echo json_encode(['status' => 'error', 'message' => 'Cannot assign delivery person to cancelled or delivered orders']);
            return;
        }
        
        // Check if delivery person exists and is available
        $stmt = $pdo->prepare("SELECT dp.*, u.first_name, u.last_name FROM delivery_persons dp 
                              LEFT JOIN users u ON dp.user_id = u.id 
                              WHERE dp.id = ? AND dp.is_available = 1 AND u.is_active = 1");
        $stmt->execute([$deliveryPersonId]);
        $deliveryPerson = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$deliveryPerson) {
            echo json_encode(['status' => 'error', 'message' => 'Delivery person not found or not available']);
            return;
        }
        
        // Assign delivery person to order
        $stmt = $pdo->prepare("UPDATE orders SET delivery_person_id = ?, status = 'assigned' WHERE id = ?");
        $result = $stmt->execute([$deliveryPersonId, $orderId]);
        
        if ($result) {
            echo json_encode([
                'status' => 'success',
                'message' => 'Delivery person assigned successfully',
                'delivery_person' => [
                    'id' => $deliveryPerson['id'],
                    'name' => trim($deliveryPerson['first_name'] . ' ' . $deliveryPerson['last_name'])
                ]
            ]);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Failed to assign delivery person']);
        }
        
    } catch (Exception $e) {
        echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
    }
}

function getDeliveryPersons($pdo) {
    // Check if user has permission to view delivery persons
    if (!isset($_SESSION['user_id'])) {
        echo json_encode(['status' => 'error', 'message' => 'User not authenticated']);
        return;
    }
    
    $userRole = $_SESSION['user_role'] ?? 'customer';
    if ($userRole !== 'restaurant_admin' && $userRole !== 'super_admin') {
        echo json_encode(['status' => 'error', 'message' => 'Insufficient permissions']);
        return;
    }
    
    try {
        // Get all available delivery persons with their current active orders count
        $stmt = $pdo->prepare("
            SELECT 
                dp.id,
                dp.vehicle_type,
                dp.vehicle_number,
                dp.is_available,
                dp.total_deliveries,
                dp.rating,
                u.first_name,
                u.last_name,
                u.phone,
                COUNT(o.id) as active_orders
            FROM delivery_persons dp
            LEFT JOIN users u ON dp.user_id = u.id
            LEFT JOIN orders o ON dp.id = o.delivery_person_id AND o.status IN ('assigned', 'out_for_delivery')
            WHERE u.is_active = 1
            GROUP BY dp.id
            ORDER BY dp.is_available DESC, active_orders ASC, dp.rating DESC
        ");
        $stmt->execute();
        $deliveryPersons = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Format the data
        foreach ($deliveryPersons as &$person) {
            $person['name'] = trim($person['first_name'] . ' ' . $person['last_name']);
            $person['active_orders'] = (int)$person['active_orders'];
            $person['total_deliveries'] = (int)$person['total_deliveries'];
            $person['rating'] = $person['rating'] ? (float)$person['rating'] : 0;
            $person['is_available'] = (bool)$person['is_available'];
        }
        
        echo json_encode([
            'status' => 'success',
            'data' => $deliveryPersons
        ]);
        
    } catch (Exception $e) {
        echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
    }
}

function getAssignedOrders($pdo) {
    // Check if user is a delivery person
    if (!isset($_SESSION['user_id'])) {
        echo json_encode(['status' => 'error', 'message' => 'User not authenticated']);
        return;
    }
    
    $userRole = $_SESSION['user_role'] ?? 'customer';
    if ($userRole !== 'delivery_person') {
        echo json_encode(['status' => 'error', 'message' => 'Access denied. Only delivery persons can view assigned orders']);
        return;
    }
    
    try {
        // Get delivery person ID for logged in user
        $stmt = $pdo->prepare("SELECT id FROM delivery_persons WHERE user_id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $deliveryPerson = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$deliveryPerson) {
            echo json_encode(['status' => 'error', 'message' => 'Delivery person profile not found']);
            return;
        }
        
        $deliveryPersonId = $deliveryPerson['id'];
        // Accept status parameter: 'active' (default), 'completed', or 'all'
        $status = $_GET['status'] ?? 'active';

        // Build query based on status filter
        $whereClause = "o.delivery_person_id = ?";
        $params = [$deliveryPersonId];

        if ($status === 'active') {
            // Active orders: not delivered or cancelled
            $whereClause .= " AND o.status NOT IN ('delivered', 'cancelled')";
        } elseif ($status === 'completed') {
            // Completed orders: delivered
            $whereClause .= " AND o.status = 'delivered'";
        } elseif ($status === 'all') {
            // no extra filter
        } else {
            // specific status
            $whereClause .= " AND o.status = ?";
            $params[] = $status;
        }
        
        $stmt = $pdo->prepare("
            SELECT 
                o.*,
                u.first_name,
                u.last_name,
                u.phone as customer_phone,
                COUNT(oi.id) as item_count
            FROM orders o
            LEFT JOIN users u ON o.user_id = u.id
            LEFT JOIN order_items oi ON o.id = oi.order_id
            WHERE $whereClause
            GROUP BY o.id
            ORDER BY 
                CASE o.status
                    WHEN 'assigned' THEN 1
                    WHEN 'out_for_delivery' THEN 2
                    WHEN 'ready' THEN 3
                    ELSE 4
                END,
                o.created_at ASC
        ");
        $stmt->execute($params);
        $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Format the data
        foreach ($orders as &$order) {
            $order['customer_name'] = trim($order['first_name'] . ' ' . $order['last_name']);
            $order['item_count'] = (int)$order['item_count'];
            $order['total_amount'] = (float)$order['total_amount'];
        }
        
        echo json_encode([
            'status' => 'success',
            'data' => $orders
        ]);
        
    } catch (Exception $e) {
        echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
    }
}
?>