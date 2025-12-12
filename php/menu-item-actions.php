<?php
// Handle menu item actions (add, edit, delete)
session_start();
require_once '../php/config.php';

// Check if user is logged in as admin
if (!isset($_SESSION['logged_in']) || !$_SESSION['logged_in'] || $_SESSION['user_role'] !== 'restaurant_admin') {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized access']);
    exit;
}

// Get database connection
try {
    $pdo = getDBConnection();
    error_log("Database connection established for menu item actions");
} catch (Exception $e) {
    error_log("Database connection failed: " . $e->getMessage());
    echo json_encode(['status' => 'error', 'message' => 'Database connection failed: ' . $e->getMessage()]);
    exit;
}

// Function to handle image upload
function handleImageUpload() {
    if (!isset($_FILES['image']) || $_FILES['image']['error'] != UPLOAD_ERR_OK) {
        return null;
    }
    
    $uploadDir = '../assets/images/';
    $allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];
    $maxSize = 5 * 1024 * 1024; // 5MB
    
    // Validate file type and size
    if (!in_array($_FILES['image']['type'], $allowedTypes)) {
        throw new Exception('Invalid file type. Only JPEG, PNG, and WebP images are allowed.');
    }
    
    if ($_FILES['image']['size'] > $maxSize) {
        throw new Exception('File is too large. Maximum size is 5MB.');
    }
    
    // Create a safe filename
    $fileName = preg_replace('/[^a-zA-Z0-9_\.-]/', '', $_FILES['image']['name']);
    $fileName = uniqid('menu_') . '_' . $fileName;
    $targetFile = $uploadDir . $fileName;
    
    // Move the uploaded file
    if (!move_uploaded_file($_FILES['image']['tmp_name'], $targetFile)) {
        throw new Exception('Failed to upload the file.');
    }
    
    return $fileName;
}

// Handle different actions
$action = $_POST['action'] ?? '';
error_log("Menu item action requested: $action");

switch ($action) {
    case 'add':
        // Add new menu item
        try {
            // Get data from form
            $name = trim($_POST['name'] ?? '');
            $description = trim($_POST['description'] ?? '');
            $price = floatval($_POST['price'] ?? 0);
            $category_id = intval($_POST['category_id'] ?? 0);
            $is_available = isset($_POST['is_available']) && $_POST['is_available'] ? 1 : 0;
            $is_popular = isset($_POST['is_popular']) && $_POST['is_popular'] ? 1 : 0;
            $preparation_time = trim($_POST['preparation_time'] ?? '20-25 min');
            
            // Debug info
            error_log("Add new menu item request");
            error_log("Form data: " . json_encode($_POST));
            
            // Validate required fields
            if (empty($name) || $price <= 0 || $category_id <= 0) {
                echo json_encode([
                    'status' => 'error', 
                    'message' => 'Name, price and category are required',
                    'data' => [
                        'name' => $name,
                        'price' => $price,
                        'category_id' => $category_id
                    ]
                ]);
                exit;
            }

            // Handle image upload if provided
            try {
                $image = null;
                if (isset($_FILES['image']) && $_FILES['image']['error'] == UPLOAD_ERR_OK) {
                    $image = handleImageUpload();
                    error_log("Image uploaded successfully: $image");
                } else {
                    // If no image uploaded, use category-based default
                    $categoryStmt = $pdo->prepare("SELECT name FROM categories WHERE id = ?");
                    $categoryStmt->execute([$category_id]);
                    $categoryName = $categoryStmt->fetchColumn();
                    
                    // Default image mapping by category
                    $imageMap = [
                        'Main Course' => 'Spaghetti Bolognese.jpeg',
                        'Appetizer' => 'Chicken Wings.jpeg',
                        'Dessert' => 'Chocolate Lava Cake.jpeg',
                        'Beverage' => 'Fresh Orange Juice.jpeg',
                        'Pizza' => 'Margherita Pizza.jpeg',
                        'Burger' => 'Beef burger.jpeg',
                        'Salad' => 'Greek Salad.jpeg',
                        'Pasta' => 'Pasta Carbonara.jpeg'
                    ];
                    
                    // Set default image based on category or use generic image
                    $image = $imageMap[$categoryName] ?? 'logo.jpeg';
                    error_log("Using default image for category '$categoryName': $image");
                }
                
                // Insert new menu item
                $stmt = $pdo->prepare("INSERT INTO menu_items (name, description, price, category_id, is_available, 
                                      is_popular, preparation_time, rating, image, created_at, updated_at) 
                                      VALUES (?, ?, ?, ?, ?, ?, ?, 4.5, ?, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)");
                
                $success = $stmt->execute([$name, $description, $price, $category_id, $is_available, $is_popular, $preparation_time, $image]);
            } catch (Exception $uploadError) {
                error_log("Image upload error: " . $uploadError->getMessage());
                echo json_encode(['status' => 'error', 'message' => 'Image upload failed: ' . $uploadError->getMessage()]);
                exit;
            }
            
            if (!$success) {
                error_log("Insert failed for new menu item");
                error_log(print_r($stmt->errorInfo(), true));
                echo json_encode([
                    'status' => 'error', 
                    'message' => 'Database insert failed: ' . implode(', ', $stmt->errorInfo()),
                    'sql_error' => $stmt->errorInfo()
                ]);
                exit;
            }
            
            $newId = $pdo->lastInsertId();
            error_log("Menu item added successfully. New ID: $newId");
            
            echo json_encode([
                'status' => 'success', 
                'message' => 'Menu item added successfully',
                'item_id' => $newId
            ]);
        } catch (Exception $e) {
            echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
        }
        break;
        
    case 'edit':
        // Edit existing menu item
        try {
            // Get data from form
            $id = intval($_POST['id'] ?? 0);
            $name = trim($_POST['name'] ?? '');
            $description = trim($_POST['description'] ?? '');
            $price = floatval($_POST['price'] ?? 0);
            $category_id = intval($_POST['category_id'] ?? 0);
            $is_available = isset($_POST['is_available']) && $_POST['is_available'] ? 1 : 0;
            $is_popular = isset($_POST['is_popular']) && $_POST['is_popular'] ? 1 : 0;
            $preparation_time = trim($_POST['preparation_time'] ?? '20-25 min');
            
            // Debug info
            error_log("Edit request for menu item ID: $id");
            error_log("Form data: " . json_encode($_POST));
            
            // Validate required fields
            if ($id <= 0 || empty($name) || $price <= 0 || $category_id <= 0) {
                echo json_encode([
                    'status' => 'error', 
                    'message' => 'ID, name, price and category are required',
                    'data' => [
                        'id' => $id,
                        'name' => $name,
                        'price' => $price,
                        'category_id' => $category_id
                    ]
                ]);
                exit;
            }

            // First check if the item exists
            $checkStmt = $pdo->prepare("SELECT id FROM menu_items WHERE id = ?");
            $checkStmt->execute([$id]);
            if (!$checkStmt->fetch()) {
                echo json_encode(['status' => 'error', 'message' => 'Menu item not found with ID: ' . $id]);
                exit;
            }

            // Update menu item
            try {
                $updateImage = false;
                $image = null;
                
                // Get current item details
                $currentItemStmt = $pdo->prepare("SELECT image, category_id FROM menu_items WHERE id = ?");
                $currentItemStmt->execute([$id]);
                $currentItem = $currentItemStmt->fetch(PDO::FETCH_ASSOC);
                
                // Check if a new image was uploaded
                if (isset($_FILES['image']) && $_FILES['image']['error'] == UPLOAD_ERR_OK) {
                    // User has uploaded a new image
                    $image = handleImageUpload();
                    $updateImage = true;
                    error_log("New image uploaded for menu item $id: $image");
                } 
                // Check if category changed and no new image was uploaded
                else if ($currentItem && $currentItem['category_id'] != $category_id) {
                    // Category changed, might need to update image
                    // Only do this if there wasn't a specific image uploaded already
                    
                    // Determine image based on new category
                    $categoryStmt = $pdo->prepare("SELECT name FROM categories WHERE id = ?");
                    $categoryStmt->execute([$category_id]);
                    $categoryName = $categoryStmt->fetchColumn();
                    
                    // Default image mapping by category
                    $imageMap = [
                        'Main Course' => 'Spaghetti Bolognese.jpeg',
                        'Appetizer' => 'Chicken Wings.jpeg',
                        'Dessert' => 'Chocolate Lava Cake.jpeg',
                        'Beverage' => 'Fresh Orange Juice.jpeg',
                        'Pizza' => 'Margherita Pizza.jpeg',
                        'Burger' => 'Beef burger.jpeg',
                        'Salad' => 'Greek Salad.jpeg',
                        'Pasta' => 'Pasta Carbonara.jpeg'
                    ];
                    
                    // Set default image based on category or preserve current
                    $image = $imageMap[$categoryName] ?? $currentItem['image'] ?? 'logo.jpeg';
                    $updateImage = true;
                    error_log("Category changed for menu item $id, using category image: $image");
                }
                
                if ($updateImage) {
                    // Include image in update
                    $stmt = $pdo->prepare("UPDATE menu_items SET 
                                          name = ?, 
                                          description = ?, 
                                          price = ?, 
                                          category_id = ?, 
                                          is_available = ?, 
                                          is_popular = ?,
                                          preparation_time = ?,
                                          image = ?,
                                          updated_at = CURRENT_TIMESTAMP
                                          WHERE id = ?");
                    
                    $success = $stmt->execute([
                        $name, 
                        $description, 
                        $price, 
                        $category_id, 
                        $is_available, 
                        $is_popular, 
                        $preparation_time,
                        $image,
                        $id
                    ]);
                } else {
                    // Regular update without changing image
                    $stmt = $pdo->prepare("UPDATE menu_items SET 
                                          name = ?, 
                                          description = ?, 
                                          price = ?, 
                                          category_id = ?, 
                                          is_available = ?, 
                                          is_popular = ?,
                                          preparation_time = ?,
                                          updated_at = CURRENT_TIMESTAMP
                                          WHERE id = ?");
                    
                    $success = $stmt->execute([
                        $name, 
                        $description, 
                        $price, 
                        $category_id, 
                        $is_available, 
                        $is_popular, 
                        $preparation_time,
                        $id
                    ]);
                }
            } catch (Exception $uploadError) {
                error_log("Image upload error during edit: " . $uploadError->getMessage());
                echo json_encode(['status' => 'error', 'message' => 'Image upload failed: ' . $uploadError->getMessage()]);
                exit;
            }
            
            // Add debug information
            if (!$success) {
                error_log("Update failed for menu item ID: $id");
                error_log(print_r($stmt->errorInfo(), true));
                echo json_encode([
                    'status' => 'error', 
                    'message' => 'Database update failed: ' . implode(', ', $stmt->errorInfo()),
                    'sql_error' => $stmt->errorInfo()
                ]);
                exit;
            }
            
            // Log the success
            error_log("Menu item updated successfully. ID: $id, Rows affected: " . $stmt->rowCount());
            
            echo json_encode(['status' => 'success', 'message' => 'Menu item updated successfully']);
        } catch (Exception $e) {
            echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
        }
        break;
        
    case 'delete':
        // Delete menu item
        try {
            $id = intval($_POST['id'] ?? 0);
            
            // Debug info
            error_log("Delete menu item request for ID: $id");
            
            if ($id <= 0) {
                echo json_encode(['status' => 'error', 'message' => 'Valid ID is required']);
                exit;
            }

            // Check if the item exists first
            $checkStmt = $pdo->prepare("SELECT id FROM menu_items WHERE id = ?");
            $checkStmt->execute([$id]);
            if (!$checkStmt->fetch()) {
                echo json_encode(['status' => 'error', 'message' => 'Menu item not found with ID: ' . $id]);
                exit;
            }

            // Delete menu item
            $stmt = $pdo->prepare("DELETE FROM menu_items WHERE id = ?");
            $success = $stmt->execute([$id]);
            
            if (!$success) {
                error_log("Delete failed for menu item ID: $id");
                error_log(print_r($stmt->errorInfo(), true));
                echo json_encode([
                    'status' => 'error', 
                    'message' => 'Failed to delete menu item: ' . implode(', ', $stmt->errorInfo()),
                    'sql_error' => $stmt->errorInfo()
                ]);
                exit;
            }
            
            error_log("Menu item deleted successfully. ID: $id, Rows affected: " . $stmt->rowCount());
            
            echo json_encode(['status' => 'success', 'message' => 'Menu item deleted successfully']);
        } catch (Exception $e) {
            echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
        }
        break;
        
    case 'get':
        // Get menu item details for editing
        try {
            $id = intval($_POST['id'] ?? 0);
            
            // Debug info
            error_log("Get menu item request for ID: $id");
            
            if ($id <= 0) {
                echo json_encode(['status' => 'error', 'message' => 'Valid ID is required']);
                exit;
            }

            // Get menu item details
            $stmt = $pdo->prepare("SELECT * FROM menu_items WHERE id = ?");
            $stmt->execute([$id]);
            $item = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$item) {
                echo json_encode(['status' => 'error', 'message' => 'Menu item not found with ID: ' . $id]);
                exit;
            }
            
            error_log("Menu item retrieved successfully. ID: $id");
            
            echo json_encode(['status' => 'success', 'data' => $item]);
        } catch (Exception $e) {
            echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
        }
        break;
        
    default:
        echo json_encode(['status' => 'error', 'message' => 'Invalid action']);
}
?>
