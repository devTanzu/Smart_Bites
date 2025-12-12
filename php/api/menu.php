<?php
session_start();
require_once '../config.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

try {
    $pdo = getDBConnection();
    
    // Handle POST requests (for category management)
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $input = json_decode(file_get_contents('php://input'), true);
        $action = $input['action'] ?? '';
        
        switch ($action) {
            case 'add_category':
                addCategory($pdo, $input);
                break;
            case 'update_category':
                updateCategory($pdo, $input);
                break;
            case 'delete_category':
                deleteCategory($pdo, $input);
                break;
            case 'get_category':
                getCategory($pdo, $input);
                break;
            default:
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Invalid action']);
        }
        exit;
    }
    
    // Handle GET requests (for menu item retrieval)
    $action = $_GET['action'] ?? 'list';
    
    switch ($action) {
        case 'list':
            getMenuItems($pdo);
            break;
        case 'popular':
            getPopularItems($pdo);
            break;
        case 'category':
            getItemsByCategory($pdo);
            break;
        case 'search':
            searchItems($pdo);
            break;
        case 'get_item_details':
            getItemDetails($pdo);
            break;
        default:
            http_response_code(400);
            echo json_encode(['error' => 'Invalid action']);
    }
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Server error: ' . $e->getMessage()]);
}

function getMenuItems($pdo) {
    $categoryId = $_GET['category_id'] ?? null;
    $limit = $_GET['limit'] ?? null;
    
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
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'data' => $items
    ]);
}

function getPopularItems($pdo) {
    $limit = $_GET['limit'] ?? 8;
    
    $sql = "SELECT mi.*, c.name as category_name 
            FROM menu_items mi 
            LEFT JOIN categories c ON mi.category_id = c.id 
            WHERE mi.is_available = 1 AND mi.is_popular = 1 
            ORDER BY mi.name ASC 
            LIMIT ?";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([(int)$limit]);
    $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'data' => $items
    ]);
}

function getItemsByCategory($pdo) {
    $categoryName = $_GET['category'] ?? '';
    
    if (empty($categoryName)) {
        http_response_code(400);
        echo json_encode(['error' => 'Category parameter is required']);
        return;
    }
    
    $sql = "SELECT mi.*, c.name as category_name 
            FROM menu_items mi 
            LEFT JOIN categories c ON mi.category_id = c.id 
            WHERE mi.is_available = 1 AND LOWER(c.name) = LOWER(?) 
            ORDER BY mi.is_popular DESC, mi.name ASC";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$categoryName]);
    $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'data' => $items
    ]);
}

function searchItems($pdo) {
    $query = $_GET['q'] ?? '';
    
    if (empty($query)) {
        http_response_code(400);
        echo json_encode(['error' => 'Search query is required']);
        return;
    }
    
    $sql = "SELECT mi.*, c.name as category_name 
            FROM menu_items mi 
            LEFT JOIN categories c ON mi.category_id = c.id 
            WHERE mi.is_available = 1 
            AND (mi.name LIKE ? OR mi.description LIKE ? OR c.name LIKE ?) 
            ORDER BY mi.is_popular DESC, mi.name ASC";
    
    $searchTerm = "%$query%";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$searchTerm, $searchTerm, $searchTerm]);
    $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'data' => $items,
        'query' => $query
    ]);
}

/**
 * Get menu item details by ID
 */
function getItemDetails($pdo) {
    $id = $_GET['id'] ?? null;
    
    if (!$id) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Item ID is required']);
        return;
    }
    
    $stmt = $pdo->prepare("
        SELECT mi.*, c.name as category_name 
        FROM menu_items mi 
        LEFT JOIN categories c ON mi.category_id = c.id 
        WHERE mi.id = ?
    ");
    $stmt->execute([$id]);
    $item = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($item) {
        echo json_encode(['success' => true, 'item' => $item]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Item not found']);
    }
}

// Category Management Functions

/**
 * Add a new category
 */
function addCategory($pdo, $input) {
    // Validate input
    if (empty($input['name'])) {
        echo json_encode(['success' => false, 'message' => 'Category name is required']);
        return;
    }
    
    try {
        $stmt = $pdo->prepare("INSERT INTO categories (name, description) VALUES (?, ?)");
        $result = $stmt->execute([
            $input['name'],
            $input['description'] ?? null
        ]);
        
        if ($result) {
            echo json_encode([
                'success' => true, 
                'message' => 'Category added successfully',
                'id' => $pdo->lastInsertId()
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to add category']);
        }
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }
}

/**
 * Update an existing category
 */
function updateCategory($pdo, $input) {
    // Validate input
    if (empty($input['id']) || empty($input['name'])) {
        echo json_encode(['success' => false, 'message' => 'Category ID and name are required']);
        return;
    }
    
    try {
        $stmt = $pdo->prepare("UPDATE categories SET name = ?, description = ? WHERE id = ?");
        $result = $stmt->execute([
            $input['name'],
            $input['description'] ?? null,
            $input['id']
        ]);
        
        if ($result) {
            echo json_encode(['success' => true, 'message' => 'Category updated successfully']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to update category']);
        }
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }
}

/**
 * Delete a category
 */
function deleteCategory($pdo, $input) {
    // Validate input
    if (empty($input['id'])) {
        echo json_encode(['success' => false, 'message' => 'Category ID is required']);
        return;
    }
    
    try {
        // First, update any menu items using this category to set category_id to NULL
        $stmt = $pdo->prepare("UPDATE menu_items SET category_id = NULL WHERE category_id = ?");
        $stmt->execute([$input['id']]);
        
        // Then delete the category
        $stmt = $pdo->prepare("DELETE FROM categories WHERE id = ?");
        $result = $stmt->execute([$input['id']]);
        
        if ($result) {
            echo json_encode(['success' => true, 'message' => 'Category deleted successfully']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to delete category']);
        }
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }
}

/**
 * Get details of a specific category
 */
function getCategory($pdo, $input) {
    // Validate input
    if (empty($input['id'])) {
        echo json_encode(['success' => false, 'message' => 'Category ID is required']);
        return;
    }
    
    try {
        $stmt = $pdo->prepare("SELECT * FROM categories WHERE id = ?");
        $stmt->execute([$input['id']]);
        $category = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($category) {
            echo json_encode(['success' => true, 'category' => $category]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Category not found']);
        }
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }
}
?> 