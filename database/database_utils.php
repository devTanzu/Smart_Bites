<?php
/**
 * Database Utility Functions for Smart Bites
 * Common database operations and helper functions
 */

require_once '../php/config.php';

class DatabaseUtils {
    private $pdo;
    
    public function __construct() {
        $this->pdo = getDBConnection();
    }
    
    /**
     * Get all categories
     */
    public function getCategories() {
        $stmt = $this->pdo->prepare("SELECT * FROM categories ORDER BY name");
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Get menu items by category
     */
    public function getMenuItemsByCategory($categoryId, $limit = null) {
        $sql = "SELECT mi.*, c.name as category_name 
                FROM menu_items mi 
                LEFT JOIN categories c ON mi.category_id = c.id 
                WHERE mi.is_available = 1";
        
        $params = [];
        
        if ($categoryId) {
            $sql .= " AND mi.category_id = ?";
            $params[] = $categoryId;
        }
        
        $sql .= " ORDER BY mi.is_popular DESC, mi.name ASC";
        
        if ($limit) {
            $sql .= " LIMIT ?";
            $params[] = (int)$limit;
        }
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Get popular menu items
     */
    public function getPopularItems($limit = 8) {
        $stmt = $this->pdo->prepare("
            SELECT mi.*, c.name as category_name 
            FROM menu_items mi 
            LEFT JOIN categories c ON mi.category_id = c.id 
            WHERE mi.is_available = 1 AND mi.is_popular = 1 
            ORDER BY mi.rating DESC 
            LIMIT ?
        ");
        $stmt->execute([(int)$limit]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Search menu items
     */
    public function searchMenuItems($query) {
        $sql = "SELECT mi.*, c.name as category_name 
                FROM menu_items mi 
                LEFT JOIN categories c ON mi.category_id = c.id 
                WHERE mi.is_available = 1 
                AND (mi.name LIKE ? OR mi.description LIKE ? OR c.name LIKE ?) 
                ORDER BY mi.is_popular DESC, mi.name ASC";
        
        $searchTerm = "%$query%";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$searchTerm, $searchTerm, $searchTerm]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Get user orders
     */
    public function getUserOrders($userId, $limit = 10) {
        $stmt = $this->pdo->prepare("
            SELECT o.*, COUNT(oi.id) as item_count 
            FROM orders o 
            LEFT JOIN order_items oi ON o.id = oi.order_id 
            WHERE o.user_id = ? 
            GROUP BY o.id 
            ORDER BY o.created_at DESC 
            LIMIT ?
        ");
        $stmt->execute([$userId, (int)$limit]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Get order details with items
     */
    public function getOrderDetails($orderId, $userId = null) {
        $sql = "SELECT * FROM orders WHERE id = ?";
        $params = [$orderId];
        
        if ($userId) {
            $sql .= " AND user_id = ?";
            $params[] = $userId;
        }
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $order = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$order) {
            return null;
        }
        
        // Get order items
        $stmt = $this->pdo->prepare("
            SELECT oi.*, mi.name, mi.description 
            FROM order_items oi 
            LEFT JOIN menu_items mi ON oi.menu_item_id = mi.id 
            WHERE oi.order_id = ?
        ");
        $stmt->execute([$orderId]);
        $order['items'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        return $order;
    }
    
    /**
     * Create new order
     */
    public function createOrder($userId, $items, $deliveryAddress, $deliveryPhone, $paymentMethod = 'cash', $notes = '') {
        try {
            $this->pdo->beginTransaction();
            
            // Calculate total
            $total = 0;
            foreach ($items as $item) {
                $stmt = $this->pdo->prepare("SELECT price FROM menu_items WHERE id = ? AND is_available = 1");
                $stmt->execute([$item['id']]);
                $menuItem = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if (!$menuItem) {
                    throw new Exception("Item with ID {$item['id']} not available");
                }
                
                $total += $menuItem['price'] * $item['quantity'];
            }
            
            // Create order
            $stmt = $this->pdo->prepare("
                INSERT INTO orders (user_id, total_amount, delivery_address, delivery_phone, payment_method, notes) 
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([$userId, $total, $deliveryAddress, $deliveryPhone, $paymentMethod, $notes]);
            
            $orderId = $this->pdo->lastInsertId();
            
            // Add order items
            $stmt = $this->pdo->prepare("
                INSERT INTO order_items (order_id, menu_item_id, quantity, price) 
                VALUES (?, ?, ?, ?)
            ");
            
            foreach ($items as $item) {
                $menuStmt = $this->pdo->prepare("SELECT price FROM menu_items WHERE id = ?");
                $menuStmt->execute([$item['id']]);
                $menuItem = $menuStmt->fetch(PDO::FETCH_ASSOC);
                
                $stmt->execute([$orderId, $item['id'], $item['quantity'], $menuItem['price']]);
            }
            
            $this->pdo->commit();
            
            return [
                'success' => true,
                'order_id' => $orderId,
                'total' => $total
            ];
            
        } catch (Exception $e) {
            $this->pdo->rollBack();
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Update order status
     */
    public function updateOrderStatus($orderId, $status, $paymentStatus = null) {
        $updates = ["status = ?"];
        $params = [$status];
        
        // Automatically update payment status to paid when order is delivered
        if ($status === 'delivered' && !$paymentStatus) {
            $updates[] = "payment_status = ?";
            $params[] = 'paid';
        }
        
        if ($paymentStatus) {
            $updates[] = "payment_status = ?";
            $params[] = $paymentStatus;
        }
        
        $params[] = $orderId;
        $sql = "UPDATE orders SET " . implode(', ', $updates) . " WHERE id = ?";
        
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute($params);
    }
    
    /**
     * Get user by email
     */
    public function getUserByEmail($email) {
        $stmt = $this->pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    /**
     * Create new user
     */
    public function createUser($firstName, $lastName, $email, $password, $phone = null, $address = null) {
        try {
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            
            $stmt = $this->pdo->prepare("
                INSERT INTO users (first_name, last_name, email, password, phone, address) 
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([$firstName, $lastName, $email, $hashedPassword, $phone, $address]);
            
            return [
                'success' => true,
                'user_id' => $this->pdo->lastInsertId()
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Verify user credentials
     */
    public function verifyUser($email, $password) {
        $user = $this->getUserByEmail($email);
        
        if ($user && password_verify($password, $user['password'])) {
            return $user;
        }
        
        return false;
    }
    
    /**
     * Get restaurant information
     */
    public function getRestaurantInfo() {
        $stmt = $this->pdo->prepare("SELECT * FROM restaurants WHERE is_active = 1 LIMIT 1");
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    /**
     * Get order statistics
     */
    public function getOrderStats($userId = null) {
        $sql = "SELECT 
                    COUNT(*) as total_orders,
                    SUM(total_amount) as total_revenue,
                    AVG(total_amount) as avg_order_value
                FROM orders";
        
        $params = [];
        if ($userId) {
            $sql .= " WHERE user_id = ?";
            $params[] = $userId;
        }
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    /**
     * Get recent orders for admin dashboard
     */
    public function getRecentOrders($limit = 10) {
        $stmt = $this->pdo->prepare("
            SELECT o.*, u.first_name, u.last_name, u.email, COUNT(oi.id) as item_count
            FROM orders o
            LEFT JOIN users u ON o.user_id = u.id
            LEFT JOIN order_items oi ON o.id = oi.order_id
            GROUP BY o.id
            ORDER BY o.created_at DESC
            LIMIT ?
        ");
        $stmt->execute([(int)$limit]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Search orders
     */
    public function searchOrders($query, $limit = 20) {
        $sql = "SELECT o.*, u.first_name, u.last_name, u.email
                FROM orders o
                LEFT JOIN users u ON o.user_id = u.id
                WHERE o.id LIKE ? OR u.first_name LIKE ? OR u.last_name LIKE ? OR u.email LIKE ?
                ORDER BY o.created_at DESC
                LIMIT ?";
        
        $searchTerm = "%$query%";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$searchTerm, $searchTerm, $searchTerm, $searchTerm, (int)$limit]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Get menu item by ID
     */
    public function getMenuItem($itemId) {
        $stmt = $this->pdo->prepare("
            SELECT mi.*, c.name as category_name 
            FROM menu_items mi 
            LEFT JOIN categories c ON mi.category_id = c.id 
            WHERE mi.id = ? AND mi.is_available = 1
        ");
        $stmt->execute([$itemId]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    /**
     * Update menu item
     */
    public function updateMenuItem($itemId, $data) {
        $allowedFields = ['name', 'description', 'price', 'category_id', 'is_popular', 'is_available', 'preparation_time', 'rating'];
        $updates = [];
        $params = [];
        
        foreach ($data as $field => $value) {
            if (in_array($field, $allowedFields)) {
                $updates[] = "$field = ?";
                $params[] = $value;
            }
        }
        
        if (empty($updates)) {
            return false;
        }
        
        $params[] = $itemId;
        $sql = "UPDATE menu_items SET " . implode(', ', $updates) . " WHERE id = ?";
        
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute($params);
    }
    
    /**
     * Delete menu item (soft delete by setting is_available = 0)
     */
    public function deleteMenuItem($itemId) {
        $stmt = $this->pdo->prepare("UPDATE menu_items SET is_available = 0 WHERE id = ?");
        return $stmt->execute([$itemId]);
    }
}

// Helper functions for common operations
function formatPrice($price) {
    return 'tk' . number_format($price, 2);
}

function formatDate($date) {
    return date('M j, Y g:i A', strtotime($date));
}

function getOrderStatusBadge($status) {
    $badges = [
        'pending' => '<span class="badge bg-warning">Pending</span>',
        'preparing' => '<span class="badge bg-info">Preparing</span>',
        'ready' => '<span class="badge bg-primary">Ready</span>',
        'delivered' => '<span class="badge bg-success">Delivered</span>',
        'cancelled' => '<span class="badge bg-danger">Cancelled</span>'
    ];
    
    return $badges[$status] ?? '<span class="badge bg-secondary">Unknown</span>';
}

function getPaymentStatusBadge($status) {
    $badges = [
        'pending' => '<span class="badge bg-warning">Pending</span>',
        'paid' => '<span class="badge bg-success">Paid</span>',
        'failed' => '<span class="badge bg-danger">Failed</span>'
    ];
    
    return $badges[$status] ?? '<span class="badge bg-secondary">Unknown</span>';
}

function validateEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

function sanitizeInput($input) {
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

function generateOrderNumber() {
    return 'SB' . date('Ymd') . rand(1000, 9999);
}

function calculateDeliveryTime($orderTime) {
    return date('Y-m-d H:i:s', strtotime($orderTime) + (30 * 60)); // 30 minutes from order time
}
?> 