<?php
session_start();
require_once '../config.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Allow OPTIONS requests to pass through
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

try {
    $pdo = getDBConnection();
    
    // Only POST method is supported for this API
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        echo json_encode(['success' => false, 'message' => 'Method not allowed']);
        exit;
    }
    
    // Get and decode the JSON data
    $input = json_decode(file_get_contents('php://input'), true);
    if (!$input) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid JSON data']);
        exit;
    }
    
    $action = $input['action'] ?? '';
    
    switch ($action) {
        case 'update_category_discount':
            updateCategoryDiscount($pdo, $input);
            break;
        case 'update_item_discount':
            updateItemDiscount($pdo, $input);
            break;
        case 'add_coupon':
            addCoupon($pdo, $input);
            break;
        case 'update_coupon':
            updateCoupon($pdo, $input);
            break;
        case 'get_coupon':
            getCoupon($pdo, $input);
            break;
        case 'delete_coupon':
            deleteCoupon($pdo, $input);
            break;
        default:
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
            exit;
    }
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error: ' . $e->getMessage()]);
    exit;
}

/**
 * Update category discount
 */
function updateCategoryDiscount($pdo, $input) {
    // Validate input
    if (!isset($input['category_id']) || !isset($input['discount_percent'])) {
        echo json_encode(['success' => false, 'message' => 'Missing required fields']);
        return;
    }
    
    $categoryId = $input['category_id'];
    $discountValue = floatval($input['discount_percent']);
    $discountType = isset($input['discount_type']) ? $input['discount_type'] : 'percentage';
    $discountActive = $input['discount_active'] ? 1 : 0;
    
    // Validate discount value
    if ($discountType === 'percentage' && ($discountValue < 0 || $discountValue > 100)) {
        echo json_encode(['success' => false, 'message' => 'Discount percentage must be between 0 and 100']);
        return;
    } elseif ($discountValue < 0) {
        echo json_encode(['success' => false, 'message' => 'Discount amount cannot be negative']);
        return;
    }
    
    try {
        // Check if discount_type column exists
        $stmt = $pdo->query("SHOW COLUMNS FROM categories LIKE 'discount_type'");
        $hasDiscountType = $stmt->fetchColumn();
        
        if ($hasDiscountType) {
            $stmt = $pdo->prepare("
                UPDATE categories 
                SET discount_percent = ?, discount_type = ?, discount_active = ? 
                WHERE id = ?
            ");
            
            $result = $stmt->execute([$discountValue, $discountType, $discountActive, $categoryId]);
        } else {
            // Fallback for older schema
            $stmt = $pdo->prepare("
                UPDATE categories 
                SET discount_percent = ?, discount_active = ? 
                WHERE id = ?
            ");
            
            $result = $stmt->execute([$discountValue, $discountActive, $categoryId]);
        }
        
        if ($result) {
            echo json_encode(['success' => true, 'message' => 'Category discount updated successfully']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to update category discount']);
        }
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }
}

/**
 * Update menu item discount
 */
function updateItemDiscount($pdo, $input) {
    // Validate input
    if (!isset($input['item_id']) || !isset($input['discount_percent'])) {
        echo json_encode(['success' => false, 'message' => 'Missing required fields']);
        return;
    }
    
    $itemId = $input['item_id'];
    $discountValue = floatval($input['discount_percent']);
    $discountType = isset($input['discount_type']) ? $input['discount_type'] : 'percentage';
    $discountActive = $input['discount_active'] ? 1 : 0;
    
    // Validate discount value
    if ($discountType === 'percentage' && ($discountValue < 0 || $discountValue > 100)) {
        echo json_encode(['success' => false, 'message' => 'Discount percentage must be between 0 and 100']);
        return;
    } elseif ($discountValue < 0) {
        echo json_encode(['success' => false, 'message' => 'Discount amount cannot be negative']);
        return;
    }
    
    try {
        // Check if discount_type column exists
        $stmt = $pdo->query("SHOW COLUMNS FROM menu_items LIKE 'discount_type'");
        $hasDiscountType = $stmt->fetchColumn();
        
        if ($hasDiscountType) {
            $stmt = $pdo->prepare("
                UPDATE menu_items 
                SET discount_percent = ?, discount_type = ?, discount_active = ? 
                WHERE id = ?
            ");
            
            $result = $stmt->execute([$discountValue, $discountType, $discountActive, $itemId]);
        } else {
            // Fallback for older schema
            $stmt = $pdo->prepare("
                UPDATE menu_items 
                SET discount_percent = ?, discount_active = ? 
                WHERE id = ?
            ");
            
            $result = $stmt->execute([$discountValue, $discountActive, $itemId]);
        }
        
        if ($result) {
            echo json_encode(['success' => true, 'message' => 'Item discount updated successfully']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to update item discount']);
        }
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }
}

/**
 * Add a new coupon
 */
function addCoupon($pdo, $input) {
    // Validate input
    if (!isset($input['code']) || !isset($input['discount_type']) || !isset($input['discount_value'])) {
        echo json_encode(['success' => false, 'message' => 'Missing required fields']);
        return;
    }
    
    // Sanitize and prepare data
    $code = strtoupper(trim($input['code']));
    $description = $input['description'] ?? '';
    $discountType = $input['discount_type'];
    $discountValue = floatval($input['discount_value']);
    $minOrderAmount = floatval($input['min_order_amount'] ?? 0);
    $maxDiscount = !empty($input['max_discount']) ? floatval($input['max_discount']) : null;
    $validUntil = !empty($input['valid_until']) ? $input['valid_until'] : null;
    $isActive = isset($input['is_active']) ? (bool)$input['is_active'] : true;
    
    // Validate discount type
    if (!in_array($discountType, ['percentage', 'fixed'])) {
        echo json_encode(['success' => false, 'message' => 'Invalid discount type']);
        return;
    }
    
    // Validate discount value
    if ($discountValue <= 0) {
        echo json_encode(['success' => false, 'message' => 'Discount value must be greater than 0']);
        return;
    }
    
    // For percentage discounts, make sure value is <= 100
    if ($discountType === 'percentage' && $discountValue > 100) {
        echo json_encode(['success' => false, 'message' => 'Percentage discount cannot exceed 100%']);
        return;
    }
    
    try {
        // Check if coupon code already exists
        $checkStmt = $pdo->prepare("SELECT id FROM coupons WHERE code = ?");
        $checkStmt->execute([$code]);
        if ($checkStmt->fetchColumn()) {
            echo json_encode(['success' => false, 'message' => 'Coupon code already exists']);
            return;
        }
        
        // Insert the new coupon
        $stmt = $pdo->prepare("
            INSERT INTO coupons (
                code, description, discount_type, discount_value, min_order_amount,
                max_discount, valid_until, is_active, created_by
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        
        $userId = $_SESSION['user_id'] ?? null;
        $result = $stmt->execute([
            $code, $description, $discountType, $discountValue, $minOrderAmount,
            $maxDiscount, $validUntil, $isActive ? 1 : 0, $userId
        ]);
        
        if ($result) {
            echo json_encode([
                'success' => true, 
                'message' => 'Coupon added successfully',
                'id' => $pdo->lastInsertId()
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to add coupon']);
        }
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }
}

/**
 * Update existing coupon
 */
function updateCoupon($pdo, $input) {
    // Validate input
    if (!isset($input['id']) || !isset($input['code']) || !isset($input['discount_type']) || !isset($input['discount_value'])) {
        echo json_encode(['success' => false, 'message' => 'Missing required fields']);
        return;
    }
    
    $id = $input['id'];
    $code = strtoupper(trim($input['code']));
    $description = $input['description'] ?? '';
    $discountType = $input['discount_type'];
    $discountValue = floatval($input['discount_value']);
    $minOrderAmount = floatval($input['min_order_amount'] ?? 0);
    $maxDiscount = !empty($input['max_discount']) ? floatval($input['max_discount']) : null;
    $validUntil = !empty($input['valid_until']) ? $input['valid_until'] : null;
    $isActive = isset($input['is_active']) ? (bool)$input['is_active'] : true;
    
    // Validate discount type
    if (!in_array($discountType, ['percentage', 'fixed'])) {
        echo json_encode(['success' => false, 'message' => 'Invalid discount type']);
        return;
    }
    
    // Validate discount value
    if ($discountValue <= 0) {
        echo json_encode(['success' => false, 'message' => 'Discount value must be greater than 0']);
        return;
    }
    
    // For percentage discounts, make sure value is <= 100
    if ($discountType === 'percentage' && $discountValue > 100) {
        echo json_encode(['success' => false, 'message' => 'Percentage discount cannot exceed 100%']);
        return;
    }
    
    try {
        // Check if coupon code already exists for another coupon
        $checkStmt = $pdo->prepare("SELECT id FROM coupons WHERE code = ? AND id != ?");
        $checkStmt->execute([$code, $id]);
        if ($checkStmt->fetchColumn()) {
            echo json_encode(['success' => false, 'message' => 'Coupon code already exists']);
            return;
        }
        
        // Update the coupon
        $stmt = $pdo->prepare("
            UPDATE coupons SET
                code = ?,
                description = ?,
                discount_type = ?,
                discount_value = ?,
                min_order_amount = ?,
                max_discount = ?,
                valid_until = ?,
                is_active = ?
            WHERE id = ?
        ");
        
        $result = $stmt->execute([
            $code, $description, $discountType, $discountValue, $minOrderAmount,
            $maxDiscount, $validUntil, $isActive ? 1 : 0, $id
        ]);
        
        if ($result) {
            echo json_encode(['success' => true, 'message' => 'Coupon updated successfully']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to update coupon']);
        }
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }
}

/**
 * Get coupon details
 */
function getCoupon($pdo, $input) {
    // Validate input
    if (!isset($input['id'])) {
        echo json_encode(['success' => false, 'message' => 'Missing coupon ID']);
        return;
    }
    
    $id = $input['id'];
    
    try {
        $stmt = $pdo->prepare("SELECT * FROM coupons WHERE id = ?");
        $stmt->execute([$id]);
        $coupon = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($coupon) {
            echo json_encode(['success' => true, 'coupon' => $coupon]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Coupon not found']);
        }
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }
}

/**
 * Delete a coupon
 */
function deleteCoupon($pdo, $input) {
    // Validate input
    if (!isset($input['id'])) {
        echo json_encode(['success' => false, 'message' => 'Missing coupon ID']);
        return;
    }
    
    $id = $input['id'];
    
    try {
        // Check if the coupon is being used in active orders
        $checkStmt = $pdo->prepare("
            SELECT COUNT(*) FROM order_coupons 
            JOIN orders ON order_coupons.order_id = orders.id
            WHERE order_coupons.coupon_id = ? AND orders.status NOT IN ('delivered', 'cancelled')
        ");
        $checkStmt->execute([$id]);
        
        if ($checkStmt->fetchColumn() > 0) {
            echo json_encode([
                'success' => false, 
                'message' => 'This coupon is currently used in active orders and cannot be deleted'
            ]);
            return;
        }
        
        $stmt = $pdo->prepare("DELETE FROM coupons WHERE id = ?");
        $result = $stmt->execute([$id]);
        
        if ($result) {
            echo json_encode(['success' => true, 'message' => 'Coupon deleted successfully']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to delete coupon']);
        }
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }
}
?>