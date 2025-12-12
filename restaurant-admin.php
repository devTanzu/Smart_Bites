<?php
session_start();
require_once 'php/config.php';
$pdo = getDBConnection(); 

// Check if user is logged in and is a restaurant admin
if (!isset($_SESSION['logged_in']) || !$_SESSION['logged_in'] || $_SESSION['user_role'] !== 'restaurant_admin') {
    // Redirect to correct dashboard if logged in, otherwise to login
    if (isset($_SESSION['logged_in']) && $_SESSION['logged_in']) {
        switch ($_SESSION['user_role']) {
            case 'super_admin':
                header('Location: super-admin-dashboard.php');
                exit();
            case 'delivery_person':
                header('Location: delivery-person-dashboard.php');
                exit();
            case 'customer':
                header('Location: customer-dashboard.php');
                exit();
            default:
                header('Location: dashboard.php');
                exit();
        }
    } else {
        header('Location: login.php');
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Restaurant Admin Dashboard - Smart Bites</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
</head>
<body class="bg-light">
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark fixed-top">
        <div class="container">
            <a class="navbar-brand" href="index.html">
                <i class="fas fa-utensils me-2"></i>Smart Bites - Restaurant Admin
            </a>
            <div class="navbar-nav ms-auto">
                <a class="nav-link" href="index.html">Back to Home</a>
                <a class="nav-link" href="profile-settings.php">Profile Settings</a>
                <a class="nav-link" href="logout.php">Logout</a>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <div class="container mt-5 pt-4">
        <div class="row">
            <div class="col-12">
                <h1 class="mb-4">Restaurant Admin Dashboard</h1>
                
                <!-- Stats Cards -->
                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="card text-white bg-primary">
                            <div class="card-body">
                                <h5 class="card-title">Today's Orders</h5>
                                <h2 id="today-orders">
                                    <?php
                                    $stmt = $pdo->query("SELECT COUNT(*) FROM orders WHERE DATE(created_at) = CURDATE()");
                                    echo $stmt->fetchColumn();
                                    ?>
                                </h2>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card text-white bg-success">
                            <div class="card-body">
                                <h5 class="card-title">Today's Revenue</h5>
                                <h2 id="today-revenue">
                                    <?php
                                    $stmt = $pdo->query("SELECT IFNULL(SUM(total_amount),0) FROM orders WHERE DATE(created_at) = CURDATE() AND status = 'delivered'");
                                    echo 'tk' . number_format($stmt->fetchColumn(), 2);
                                    ?>
                                </h2>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card text-white bg-warning">
                            <div class="card-body">
                                <h5 class="card-title">Pending Orders</h5>
                                <h2 id="pending-orders">
                                    <?php
                                    $stmt = $pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'pending'");
                                    echo $stmt->fetchColumn();
                                    ?>
                                </h2>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card text-white bg-info">
                            <div class="card-body">
                                <h5 class="card-title">Average Rating</h5>
                                <h2 id="avg-rating">
                                    <?php
                                    // Get average rating from all reviews
                                    $stmt = $pdo->query("SELECT AVG(rating) FROM reviews WHERE status = 'approved' OR status IS NULL");
                                    $avg_rating = $stmt->fetchColumn();
                                    
                                    // Format and display the average rating
                                    if ($avg_rating !== null && $avg_rating > 0) {
                                        echo number_format($avg_rating, 1);
                                    } else {
                                        echo 'N/A';
                                    }
                                    ?>
                                </h2>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Tabs -->
                <ul class="nav nav-tabs" id="adminTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" id="orders-tab" data-bs-toggle="tab" data-bs-target="#orders" type="button" role="tab">Orders</button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="menu-tab" data-bs-toggle="tab" data-bs-target="#menu" type="button" role="tab">Menu Management</button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="reviews-tab" data-bs-toggle="tab" data-bs-target="#reviews" type="button" role="tab">Reviews</button>
                    </li>
                </ul>

                <!-- Tab Content -->
                <div class="tab-content" id="adminTabContent">
                    <!-- Orders Tab -->
                    <div class="tab-pane fade show active" id="orders" role="tabpanel">
                        <div class="card mt-3">
                            <div class="card-header">
                                <h5>Order Management</h5>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-striped">
                                        <thead>
                                            <tr>
                                                <th>Order ID</th>
                                                <th>Customer</th>
                                                <th>Items</th>
                                                <th>Total</th>
                                                <th>Status</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody id="orders-table">
                                            <?php
                                            $stmt = $pdo->query("SELECT o.id, u.first_name, u.last_name, o.total_amount, o.status, o.delivery_person_id
                                                                 FROM orders o
                                                                 JOIN users u ON o.user_id = u.id
                                                                 ORDER BY o.id DESC");
                                            while ($order = $stmt->fetch(PDO::FETCH_ASSOC)) {
                                                // Fetch items for this order
                                                $itemsStmt = $pdo->prepare("SELECT m.name, oi.quantity FROM order_items oi JOIN menu_items m ON oi.menu_item_id = m.id WHERE oi.order_id = ?");
                                                $itemsStmt->execute([$order['id']]);
                                                $itemsArr = [];
                                                while ($item = $itemsStmt->fetch(PDO::FETCH_ASSOC)) {
                                                    $itemsArr[] = $item['name'] . ' x' . $item['quantity'];
                                                }
                                                $itemsStr = implode(', ', $itemsArr);

                                                $statusClass = 'bg-warning';
                                                if ($order['status'] === 'confirmed') $statusClass = 'bg-info';
                                                if ($order['status'] === 'preparing') $statusClass = 'bg-primary';
                                                if ($order['status'] === 'ready') $statusClass = 'bg-success';
                                                if ($order['status'] === 'delivered') $statusClass = 'bg-secondary';
                                                if ($order['status'] === 'cancelled') $statusClass = 'bg-danger';

                                                echo "<tr>
                                                    <td>#{$order['id']}</td>
                                                    <td>{$order['first_name']} {$order['last_name']}</td>
                                                    <td>{$itemsStr}</td>
                                                    <td>tk{$order['total_amount']}</td>
                                                    <td><span class='badge {$statusClass}'>{$order['status']}</span></td>
                                                    <td>
                                                        <button class='btn btn-sm btn-primary view-order-btn' data-order-id='{$order['id']}'>
                                                            <i class='fas fa-eye me-1'></i>View
                                                        </button>
                                                        " . ($order['delivery_person_id'] ? 
                                                        "<button class='btn btn-sm btn-success' disabled>
                                                            <i class='fas fa-check me-1'></i>Assigned
                                                        </button>" : 
                                                        "<button class='btn btn-sm btn-warning assign-delivery-btn' data-order-id='{$order['id']}'>
                                                            <i class='fas fa-truck me-1'></i>Assign Delivery
                                                        </button>") . "
                                                    </td>
                                                </tr>";
                                            }
                                            ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Menu Tab -->
                    <div class="tab-pane fade" id="menu" role="tabpanel">
                        <div class="card mt-3">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h5>Menu Management</h5>
                                <div>
                                    <button class="btn btn-success me-2" data-bs-toggle="modal" data-bs-target="#addCategoryModal">
                                        <i class="fas fa-plus me-2"></i>Add Category
                                    </button>
                                    <button class="btn btn-primary me-2" data-bs-toggle="modal" data-bs-target="#addMenuItemModal">
                                        <i class="fas fa-plus me-2"></i>Add Item
                                    </button>
                                    <button class="btn btn-outline-warning" id="openDiscountsFromMenuBtn" title="Manage discounts">
                                        <i class="fas fa-tags me-2"></i>Discounts
                                    </button>
                                </div>
                            </div>
                            <div class="card-body">
                                <!-- Category Management Section -->
                                <div class="mb-4">
                                    <h5>Categories</h5>
                                    <div class="mb-3">
                                        <input type="text" id="search-categories" class="form-control form-control-sm" placeholder="Search categories...">
                                    </div>
                                    <div class="table-responsive">
                                        <table class="table table-striped">
                                            <thead>
                                                <tr>
                                                    <th>Name</th>
                                                    <th>Description</th>
                                                    <th>Actions</th>
                                                </tr>
                                            </thead>
                                            <tbody id="categories-table">
                                                <?php
                                                // Get all categories from the database
                                                $stmtCat = $pdo->query("SELECT * FROM categories ORDER BY name");
                                                $categories = $stmtCat->fetchAll(PDO::FETCH_ASSOC);
                                                
                                                if (count($categories) > 0) {
                                                    foreach ($categories as $category) {
                                                        echo "<tr>
                                                            <td>{$category['name']}</td>
                                                            <td>" . (empty($category['description']) ? '<em>No description</em>' : $category['description']) . "</td>
                                                            <td>
                                                                <button class='btn btn-sm btn-info' onclick='editCategory({$category['id']})'>Edit</button>
                                                                <button class='btn btn-sm btn-danger' onclick='deleteCategory({$category['id']})'>Delete</button>
                                                            </td>
                                                        </tr>";
                                                    }
                                                } else {
                                                    echo "<tr><td colspan='3' class='text-center'>No categories found in database.</td></tr>";
                                                }
                                                ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                                
                                <h5>Menu Items</h5>
                                <div class="mb-3">
                                    <input type="text" id="search-menu" class="form-control form-control-sm" placeholder="Search menu items...">
                                </div>
                                <div class="table-responsive">
                                    <table class="table table-striped">
                                        <thead>
                                            <tr>
                                                <th>Name</th>
                                                <th>Category</th>
                                                <th>Price</th>
                                                <th>Status</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody id="menu-table">
                                            <?php
                                            // Get all menu items from the database, since your items have NULL restaurant_id
                                            $stmt = $pdo->prepare("SELECT m.*, c.name as category_name 
                                                                FROM menu_items m 
                                                                LEFT JOIN categories c ON m.category_id = c.id
                                                                ORDER BY m.name");
                                            $stmt->execute();
                                            $menuItems = $stmt->fetchAll(PDO::FETCH_ASSOC);
                                            
                                            if (count($menuItems) > 0) {
                                                foreach ($menuItems as $item) {
                                                    $status = $item['is_available'] ? '<span class="badge bg-success">Active</span>' : '<span class="badge bg-danger">Inactive</span>';
                                                    $popular = $item['is_popular'] ? '<span class="badge bg-warning ms-1">Popular</span>' : '';
                                                    
                                                    echo "<tr>
                                                        <td>{$item['name']} {$popular}</td>
                                                        <td>{$item['category_name']}</td>
                                                        <td>tk" . number_format($item['price'], 2) . "</td>
                                                        <td>{$status}</td>
                                                        <td>
                                                            <button class='btn btn-sm btn-info' onclick='editMenuItem({$item['id']})'>Edit</button>
                                                            <button class='btn btn-sm btn-danger' onclick='deleteMenuItem({$item['id']})'>Delete</button>
                                                        </td>
                                                    </tr>";
                                                }
                                            } else {
                                                // If no menu items found in the database, show a message
                                                echo "<tr><td colspan='5' class='text-center'>No menu items found in database.</td></tr>";
                                            }
                                            ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Discounts Tab -->
                    <div class="tab-pane fade" id="discounts" role="tabpanel">
                        <div class="card mt-3">
                            <div class="card-header">
                                <h5>Discount Management</h5>
                            </div>
                            <div class="card-body">
                                <!-- Category Discounts Section -->
                                <div class="mb-4">
                                    <div class="d-flex justify-content-between align-items-center mb-3">
                                        <h5>Category Discounts</h5>
                                        <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#addCategoryDiscountModal">
                                            <i class="fas fa-plus me-2"></i>Add Category Discount
                                        </button>
                                    </div>
                                    <div class="mb-3">
                                        <input type="text" id="search-category-discounts" class="form-control form-control-sm" placeholder="Search category discounts...">
                                    </div>
                                    <div class="table-responsive">
                                        <table class="table table-striped">
                                            <thead>
                                                <tr>
                                                    <th>Category</th>
                                                    <th>Discount</th>
                                                    <th>Status</th>
                                                    <th>Actions</th>
                                                </tr>
                                            </thead>
                                            <tbody id="category-discounts-table">
                                                <?php
                                                // Get all categories with discounts
                                                $stmt = $pdo->query("SELECT * FROM categories ORDER BY name");
                                                while ($category = $stmt->fetch(PDO::FETCH_ASSOC)) {
                                                    $isActive = isset($category['discount_active']) ? $category['discount_active'] : 0;
                                                    $status = $isActive ? 
                                                        '<span class="badge bg-success">Active</span>' : 
                                                        '<span class="badge bg-secondary">Inactive</span>';
                                                        
                                                    $discountValue = isset($category['discount_percent']) ? $category['discount_percent'] : '0.00';
                                                    $discountType = isset($category['discount_type']) ? $category['discount_type'] : 'percentage';
                                                    
                                                    $discountDisplay = $discountType === 'percentage' ? 
                                                        $discountValue . '%' : 
                                                        'tk' . number_format($discountValue, 2);
                                                    
                                                    echo "<tr>
                                                        <td>{$category['name']}</td>
                                                        <td>{$discountDisplay}</td>
                                                        <td>{$status}</td>
                                                        <td>
                                                            <button class='btn btn-sm btn-primary edit-category-discount' 
                                                                data-id='{$category['id']}' 
                                                                data-name='{$category['name']}'
                                                                data-discount='{$discountValue}'
                                                                data-type='{$discountType}'
                                                                data-active='" . ($isActive ? 1 : 0) . "'>
                                                                <i class='fas fa-edit me-1'></i>Edit
                                                            </button>
                                                        </td>
                                                    </tr>";
                                                }
                                                ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                                
                                <!-- Item Discounts Section -->
                                <div class="mb-4">
                                    <div class="d-flex justify-content-between align-items-center mb-3">
                                        <h5>Item Discounts</h5>
                                        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addItemDiscountModal">
                                            <i class="fas fa-plus me-2"></i>Add Item Discount
                                        </button>
                                    </div>
                                    <div class="mb-3">
                                        <input type="text" id="search-item-discounts" class="form-control form-control-sm" placeholder="Search item discounts...">
                                    </div>
                                    <div class="table-responsive">
                                        <table class="table table-striped">
                                            <thead>
                                                <tr>
                                                    <th>Item</th>
                                                    <th>Category</th>
                                                    <th>Original Price</th>
                                                    <th>Discount</th>
                                                    <th>New Price</th>
                                                    <th>Status</th>
                                                    <th>Actions</th>
                                                </tr>
                                            </thead>
                                            <tbody id="item-discounts-table">
                                                <?php
                                                // Get all menu items with discounts
                                                $stmt = $pdo->prepare("
                                                    SELECT m.*, c.name as category_name 
                                                    FROM menu_items m 
                                                    LEFT JOIN categories c ON m.category_id = c.id
                                                    ORDER BY m.name
                                                ");
                                                $stmt->execute();
                                                while ($item = $stmt->fetch(PDO::FETCH_ASSOC)) {
                                                    $isActive = isset($item['discount_active']) ? $item['discount_active'] : 0;
                                                    $status = $isActive ? 
                                                        '<span class="badge bg-success">Active</span>' : 
                                                        '<span class="badge bg-secondary">Inactive</span>';
                                                        
                                                    $discountValue = isset($item['discount_percent']) ? $item['discount_percent'] : '0.00';
                                                    $discountType = isset($item['discount_type']) ? $item['discount_type'] : 'percentage';
                                                    $originalPrice = number_format($item['price'], 2);
                                                    
                                                    // Calculate new price based on discount type
                                                    if ($isActive && !empty($item['discount_percent'])) {
                                                        if ($discountType === 'percentage') {
                                                            $newPrice = number_format($item['price'] * (1 - $item['discount_percent']/100), 2);
                                                        } else { // fixed amount
                                                            $newPrice = number_format(max(0, $item['price'] - $item['discount_percent']), 2);
                                                        }
                                                    } else {
                                                        $newPrice = $originalPrice;
                                                    }
                                                    
                                                    $discountDisplay = $discountType === 'percentage' ? 
                                                        $discountValue . '%' : 
                                                        'tk' . number_format($discountValue, 2);
                                                    
                                                    $categoryName = isset($item['category_name']) ? $item['category_name'] : 'Uncategorized';
                                                    
                                                    echo "<tr>
                                                        <td>{$item['name']}</td>
                                                        <td>{$categoryName}</td>
                                                        <td>tk{$originalPrice}</td>
                                                        <td>{$discountDisplay}</td>
                                                        <td>tk{$newPrice}</td>
                                                        <td>{$status}</td>
                                                        <td>
                                                            <button class='btn btn-sm btn-primary edit-item-discount' 
                                                                data-id='{$item['id']}' 
                                                                data-name='{$item['name']}'
                                                                data-discount='{$discountValue}'
                                                                data-type='{$discountType}'
                                                                data-active='" . ($isActive ? 1 : 0) . "'>
                                                                <i class='fas fa-edit me-1'></i>Edit
                                                            </button>
                                                        </td>
                                                    </tr>";
                                                }
                                                ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                                
                                <!-- Flat Discounts (Coupons) Section -->
                                <div>
                                    <div class="d-flex justify-content-between align-items-center mb-3">
                                        <h5>Flat Discounts (Coupons)</h5>
                                        <button class="btn btn-warning" data-bs-toggle="modal" data-bs-target="#addCouponModal">
                                            <i class="fas fa-plus me-2"></i>Add Coupon
                                        </button>
                                    </div>
                                    <div class="table-responsive">
                                        <table class="table table-striped">
                                            <thead>
                                                <tr>
                                                    <th>Code</th>
                                                    <th>Description</th>
                                                    <th>Type</th>
                                                    <th>Value</th>
                                                    <th>Min Order</th>
                                                    <th>Valid Until</th>
                                                    <th>Status</th>
                                                    <th>Actions</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php
                                                // Get all coupons
                                                $stmt = $pdo->query("SELECT * FROM coupons ORDER BY created_at DESC");
                                                while ($coupon = $stmt->fetch(PDO::FETCH_ASSOC)) {
                                                    $status = $coupon['is_active'] ? 
                                                        '<span class="badge bg-success">Active</span>' : 
                                                        '<span class="badge bg-secondary">Inactive</span>';
                                                        
                                                    $validUntil = $coupon['valid_until'] ? 
                                                        date('Y-m-d', strtotime($coupon['valid_until'])) : 
                                                        'No Expiry';
                                                        
                                                    $type = $coupon['discount_type'] === 'percentage' ? 
                                                        'Percentage' : 'Fixed Amount';
                                                        
                                                    $value = $coupon['discount_type'] === 'percentage' ? 
                                                        $coupon['discount_value'] . '%' : 
                                                        'tk' . number_format($coupon['discount_value'], 2);
                                                        
                                                    echo "<tr>
                                                        <td><code>{$coupon['code']}</code></td>
                                                        <td>{$coupon['description']}</td>
                                                        <td>{$type}</td>
                                                        <td>{$value}</td>
                                                        <td>tk" . number_format($coupon['min_order_amount'], 2) . "</td>
                                                        <td>{$validUntil}</td>
                                                        <td>{$status}</td>
                                                        <td>
                                                            <button class='btn btn-sm btn-primary edit-coupon' 
                                                                data-id='{$coupon['id']}'>
                                                                <i class='fas fa-edit me-1'></i>Edit
                                                            </button>
                                                            <button class='btn btn-sm btn-danger delete-coupon' 
                                                                data-id='{$coupon['id']}' 
                                                                data-code='{$coupon['code']}'>
                                                                <i class='fas fa-trash me-1'></i>Delete
                                                            </button>
                                                        </td>
                                                    </tr>";
                                                }
                                                ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Reviews Tab -->
                    <div class="tab-pane fade" id="reviews" role="tabpanel">
                        <div class="card mt-3">
                            <div class="card-header">
                                <h5>Customer Reviews</h5>
                            </div>
                            <div class="card-body">
                                <div id="reviews-container">
                                    <?php
                                    // Get all reviews from the database
                                    $stmt = $pdo->prepare("
                                        SELECT r.*, 
                                               u.first_name, u.last_name, 
                                               o.id as order_number,
                                               o.created_at as order_date,
                                               r.created_at as review_date
                                        FROM reviews r
                                        LEFT JOIN users u ON r.user_id = u.id
                                        LEFT JOIN orders o ON r.order_id = o.id
                                        ORDER BY r.created_at DESC
                                    ");
                                    $stmt->execute();
                                    $reviews = $stmt->fetchAll(PDO::FETCH_ASSOC);
                                    
                                    if (count($reviews) > 0):
                                    ?>
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <div class="btn-group" role="group" id="reviewFilterButtons" aria-label="Review type filters">
                                            <button type="button" class="btn btn-outline-primary active" data-filter="all">All</button>
                                            <button type="button" class="btn btn-outline-primary" data-filter="restaurant">Restaurant</button>
                                            <button type="button" class="btn btn-outline-primary" data-filter="food">Food</button>
                                            <button type="button" class="btn btn-outline-primary" data-filter="delivery">Delivery</button>
                                        </div>
                                        <div><small id="reviewsShowing">Showing <?php echo count($reviews); ?> reviews</small></div>
                                    </div>
                                    <div class="table-responsive">
                                        <table class="table table-hover">
                                            <thead>
                                                <tr>
                                                    <th>Customer</th>
                                                    <th>Rating</th>
                                                    <th>Review</th>
                                                    <th>Type</th>
                                                    <th>Date</th>
                                                    <th>Actions</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach($reviews as $review): ?>
                                                <tr class="review-row" data-id="<?php echo $review['id']; ?>" data-review-types="<?php echo htmlspecialchars($review['review_type']); ?>">
                                                    <td>
                                                        <?php echo htmlspecialchars($review['first_name'] . ' ' . $review['last_name']); ?>
                                                    </td>
                                                    <td>
                                                        <div class="text-warning">
                                                            <?php for($i = 1; $i <= 5; $i++): ?>
                                                                <?php if($i <= $review['rating']): ?>
                                                                    <i class="fas fa-star"></i>
                                                                <?php else: ?>
                                                                    <i class="far fa-star"></i>
                                                                <?php endif; ?>
                                                            <?php endfor; ?>
                                                        </div>
                                                    </td>
                                                    <td>
                                                        <strong><?php echo htmlspecialchars($review['title']); ?></strong><br>
                                                        <small><?php echo htmlspecialchars(substr($review['review_text'], 0, 100)) . (strlen($review['review_text']) > 100 ? '...' : ''); ?></small>
                                                    </td>
                                                    <td>
                                                        <?php 
                                                        // Split comma-separated values
                                                        $types = explode(',', $review['review_type']);
                                                        foreach($types as $type): 
                                                            $bgColor = $type === 'restaurant' ? 'primary' : ($type === 'food' ? 'success' : 'info');
                                                        ?>
                                                            <span class="badge bg-<?php echo $bgColor; ?> me-1">
                                                                <?php echo ucfirst($type); ?>
                                                            </span>
                                                        <?php endforeach; ?>
                                                    </td>
                                                    <td><?php echo date('M j, Y', strtotime($review['created_at'])); ?></td>
                                                    <td>
                                                        <button class="btn btn-sm btn-info" onclick="viewReview(<?php echo $review['id']; ?>)">
                                                            <i class="fas fa-eye"></i>
                                                        </button>
                                                    </td>
                                                </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                    <?php else: ?>
                                    <div class="text-center text-muted py-4">
                                        <i class="fas fa-comment-slash fa-3x mb-3"></i>
                                        <h5>No Reviews Found</h5>
                                        <p>There are no customer reviews yet.</p>
                                    </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Add Menu Item Modal -->
    <div class="modal fade" id="addMenuItemModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="menuItemModalTitle">Add Menu Item</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="menuItemForm">
                        <input type="hidden" id="itemId">
                        <div class="mb-3">
                            <label for="itemName" class="form-label">Item Name</label>
                            <input type="text" class="form-control" id="itemName" required>
                        </div>
                        <div class="mb-3">
                            <label for="itemCategory" class="form-label">Category</label>
                            <select class="form-select" id="itemCategory" required>
                                <option value="">Select Category</option>
                                <?php
                                // Fetch categories from database
                                $stmt = $pdo->query("SELECT id, name FROM categories ORDER BY name");
                                while ($category = $stmt->fetch(PDO::FETCH_ASSOC)) {
                                    echo "<option value=\"{$category['id']}\">{$category['name']}</option>";
                                }
                                ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="itemPrice" class="form-label">Price (tk)</label>
                            <input type="number" class="form-control" id="itemPrice" step="0.01" required>
                        </div>
                        <div class="mb-3">
                            <label for="itemDescription" class="form-label">Description</label>
                            <textarea class="form-control" id="itemDescription" rows="3"></textarea>
                        </div>
                        <div class="mb-3">
                            <label for="itemPrepTime" class="form-label">Preparation Time</label>
                            <input type="text" class="form-control" id="itemPrepTime" value="20-25 min">
                        </div>
                        <div class="mb-3">
                            <label for="itemImage" class="form-label">Item Image</label>
                            <input type="file" class="form-control" id="itemImage" name="itemImage" accept="image/jpeg,image/png,image/webp">
                            <div class="form-text">Leave empty to use default image based on category</div>
                        </div>
                        <div class="mb-3 form-check">
                            <input type="checkbox" class="form-check-input" id="itemAvailable" checked>
                            <label class="form-check-label" for="itemAvailable">Item is Available</label>
                        </div>
                        <div class="mb-3 form-check">
                            <input type="checkbox" class="form-check-input" id="itemPopular">
                            <label class="form-check-label" for="itemPopular">Mark as Popular</label>
                        </div>
                    </form>
                    <div id="formAlert" class="alert d-none"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary" id="saveMenuItem">Save Item</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Order Details Modal -->
    <div class="modal fade" id="orderDetailsModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Order Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="orderDetailsContent">
                    <!-- Order details will be loaded here -->
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Update Status Modal -->
    <div class="modal fade" id="updateStatusModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Update Order Status</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="statusUpdateForm">
                        <input type="hidden" id="statusOrderId">
                        <div class="mb-3">
                            <label for="newStatus" class="form-label">New Status</label>
                            <select class="form-select" id="newStatus" required>
                                <option value="pending">Pending</option>
                                <option value="confirmed">Confirmed</option>
                                <option value="preparing">Preparing</option>
                                <option value="ready">Ready for Pickup/Delivery</option>
                                <option value="assigned">Assigned to Delivery Person</option>
                                <option value="out_for_delivery">Out for Delivery</option>
                                <option value="delivered">Delivered</option>
                                <option value="cancelled">Cancelled</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="statusNote" class="form-label">Note (Optional)</label>
                            <textarea class="form-control" id="statusNote" rows="3" placeholder="Add any notes about this status update..."></textarea>
                        </div>
                    </form>
                    <div id="statusAlert" class="alert d-none"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary" id="updateStatusBtn">Update Status</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Assign Delivery Modal -->
    <div class="modal fade" id="assignDeliveryModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Assign Delivery Person</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="assignDeliveryForm">
                        <input type="hidden" id="deliveryOrderId">
                        <div class="mb-3">
                            <label for="deliveryPersonSelect" class="form-label">Select Delivery Person</label>
                            <select class="form-select" id="deliveryPersonSelect" required>
                                <option value="">Loading delivery persons...</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <small class="text-muted" id="delivery-info-text">
                                <i class="fas fa-info-circle me-1"></i>
                                Only available delivery persons are shown. Unavailable delivery persons will be disabled in the dropdown.
                            </small>
                        </div>
                    </form>
                    <div id="deliveryAlert" class="alert d-none"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary" id="assignDeliveryBtn">Assign Delivery Person</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Function to update the average rating display
        function updateAverageRating() {
            $.ajax({
                url: 'php/api/reviews.php',
                method: 'POST',
                data: JSON.stringify({
                    action: 'get_average_rating'
                }),
                contentType: 'application/json',
                success: function(response) {
                    try {
                        const result = typeof response === 'string' ? JSON.parse(response) : response;
                        if (result.success) {
                            // Update the average rating display
                            const avgRating = parseFloat(result.avg_rating);
                            $('#avg-rating').text(avgRating > 0 ? avgRating.toFixed(1) : 'N/A');
                        }
                    } catch (e) {
                        console.error('Error parsing response:', e);
                    }
                }
            });
        }
        
        // Update average rating on page load and wire up small UI helpers
        $(document).ready(function() {
            updateAverageRating();

            // Button in Menu Management header to open the Discounts panel (top-level Discounts tab removed)
            var discountsBtn = document.getElementById('openDiscountsFromMenuBtn');
            if (discountsBtn) {
                discountsBtn.addEventListener('click', function(e) {
                    e.preventDefault();
                    // Show the discounts pane directly since the top nav tab was removed
                    var discountsPane = document.getElementById('discounts');
                    if (discountsPane) {
                        // Hide other panes and show discounts
                        document.querySelectorAll('#adminTabContent .tab-pane').forEach(function(p){
                            p.classList.remove('show','active');
                        });
                        discountsPane.classList.add('show','active');

                        // Update nav link active state: keep Menu Management highlighted
                        document.querySelectorAll('#adminTabs .nav-link').forEach(function(b){ b.classList.remove('active'); });
                        var menuTabBtn = document.getElementById('menu-tab');
                        if (menuTabBtn) menuTabBtn.classList.add('active');
                    }

                    // Scroll to top where tabs are visible
                    var tabs = document.getElementById('adminTabs');
                    if (tabs) window.scrollTo({ top: tabs.offsetTop - 60, behavior: 'smooth' });
                });
            }
        });
    </script>
    <script>
        // Get modal element
        const menuItemModal = document.getElementById('addMenuItemModal');
        const menuItemForm = document.getElementById('menuItemForm');
        const formAlert = document.getElementById('formAlert');
        
        // Create modal instance
        const menuModal = new bootstrap.Modal(menuItemModal);
        
        // Handle add menu item button click
        document.querySelector('[data-bs-target="#addMenuItemModal"]').addEventListener('click', function() {
            // Reset form and set title for adding a new item
            document.getElementById('menuItemModalTitle').textContent = 'Add Menu Item';
            document.getElementById('menuItemForm').reset();
            document.getElementById('itemId').value = '';
            
            // Clear file input
            document.getElementById('itemImage').value = '';
            
            // Remove any current image info
            const existingInfo = document.getElementById('currentImageInfo');
            if (existingInfo) existingInfo.remove();
            
            hideAlert();
        });
        
        // Handle save button click
        document.getElementById('saveMenuItem').addEventListener('click', function() {
            const form = document.getElementById('menuItemForm');
            
            // Validate form
            if (!validateForm()) return;
            
            // Use FormData for file uploads
            const formData = new FormData();
            formData.append('id', $('#itemId').val());
            formData.append('name', $('#itemName').val());
            formData.append('description', $('#itemDescription').val());
            formData.append('price', $('#itemPrice').val());
            formData.append('category_id', $('#itemCategory').val());
            formData.append('preparation_time', $('#itemPrepTime').val());
            formData.append('is_available', $('#itemAvailable').is(':checked') ? 1 : 0);
            formData.append('is_popular', $('#itemPopular').is(':checked') ? 1 : 0);
            formData.append('action', $('#itemId').val() ? 'edit' : 'add');
            
            // Add image file if one is selected
            const imageFile = document.getElementById('itemImage').files[0];
            if (imageFile) {
                formData.append('image', imageFile);
            }
            
            // Debug output to console
            console.log('Submitting form with ID:', $('#itemId').val());
            console.log('Action:', $('#itemId').val() ? 'edit' : 'add');
            console.log('Image file included:', imageFile ? imageFile.name : 'No');
            
            // Send data to server
            $.ajax({
                url: 'php/menu-item-actions.php',
                method: 'POST',
                data: formData,
                processData: false,  // Don't process data (needed for FormData)
                contentType: false,  // Don't set content type (needed for FormData)
                success: function(response) {
                    console.log("Server response:", response);
                    try {
                        const result = JSON.parse(response);
                        if (result.status === 'success') {
                            // Success - reload page to show updated data
                            showAlert('success', result.message);
                            setTimeout(() => window.location.reload(), 1500);
                        } else {
                            // Error
                            showAlert('danger', result.message || 'An error occurred.');
                        }
                    } catch (e) {
                        showAlert('danger', 'Invalid server response.');
                        console.error("Parse error:", e);
                        console.error("Raw response:", response);
                    }
                },
                error: function(xhr, status, error) {
                    console.error("AJAX error:", status, error);
                    showAlert('danger', 'Failed to connect to server. Error: ' + error);
                }
            });
        });
        
        // Edit menu item function
        function editMenuItem(id) {
            // Reset form
            document.getElementById('menuItemForm').reset();
            hideAlert();
            
            // Set modal title
            document.getElementById('menuItemModalTitle').textContent = 'Edit Menu Item';
            
            // Get item details from server
            $.ajax({
                url: 'php/menu-item-actions.php',
                method: 'POST',
                data: {
                    action: 'get',
                    id: id
                },
                success: function(response) {
                    try {
                        const result = JSON.parse(response);
                        if (result.status === 'success') {
                            // Fill form with item details
                            const item = result.data;
                            $('#itemId').val(item.id);
                            $('#itemName').val(item.name);
                            $('#itemDescription').val(item.description);
                            $('#itemPrice').val(item.price);
                            $('#itemCategory').val(item.category_id);
                            $('#itemPrepTime').val(item.preparation_time);
                            $('#itemAvailable').prop('checked', item.is_available == 1);
                            $('#itemPopular').prop('checked', item.is_popular == 1);
                            
                            // Clear any previously selected file
                            document.getElementById('itemImage').value = '';
                            
                            // Show current image info if available
                            if (item.image) {
                                const imageInfoDiv = document.createElement('div');
                                imageInfoDiv.className = 'mt-2';
                                imageInfoDiv.id = 'currentImageInfo';
                                imageInfoDiv.innerHTML = `
                                    <p class="text-info mb-1">Current image: ${item.image}</p>
                                    <small class="form-text">Upload a new image to replace the current one</small>
                                `;
                                
                                // Remove existing info if present
                                const existingInfo = document.getElementById('currentImageInfo');
                                if (existingInfo) existingInfo.remove();
                                
                                // Add new info
                                document.getElementById('itemImage').parentNode.appendChild(imageInfoDiv);
                            }
                            
                            // Show modal
                            menuModal.show();
                        } else {
                            alert(result.message || 'Failed to load item details.');
                        }
                    } catch (e) {
                        alert('Invalid response from server.');
                        console.error(response);
                    }
                },
                error: function() {
                    alert('Failed to connect to server.');
                }
            });
        }
        
        // Delete menu item function
        function deleteMenuItem(id) {
            if (confirm('Are you sure you want to delete this menu item? This cannot be undone.')) {
                $.ajax({
                    url: 'php/menu-item-actions.php',
                    method: 'POST',
                    data: {
                        action: 'delete',
                        id: id
                    },
                    success: function(response) {
                        try {
                            const result = JSON.parse(response);
                            if (result.status === 'success') {
                                // Success - reload page
                                alert(result.message);
                                window.location.reload();
                            } else {
                                // Error
                                alert(result.message || 'An error occurred.');
                            }
                        } catch (e) {
                            alert('Invalid response from server.');
                            console.error(response);
                        }
                    },
                    error: function() {
                        alert('Failed to connect to server.');
                    }
                });
            }
        }
        
        // Validate form
        function validateForm() {
            const name = $('#itemName').val();
            const price = $('#itemPrice').val();
            const category = $('#itemCategory').val();
            const imageInput = document.getElementById('itemImage');
            
            if (!name) {
                showAlert('danger', 'Please enter a name for the menu item.');
                return false;
            }
            
            if (!price || isNaN(price) || price <= 0) {
                showAlert('danger', 'Please enter a valid price.');
                return false;
            }
            
            if (!category) {
                showAlert('danger', 'Please select a category.');
                return false;
            }
            
            // Validate image file if one is selected
            if (imageInput.files.length > 0) {
                const file = imageInput.files[0];
                
                // Check file type
                const validTypes = ['image/jpeg', 'image/png', 'image/webp'];
                if (!validTypes.includes(file.type)) {
                    showAlert('danger', 'Please select a valid image file (JPEG, PNG, or WebP).');
                    return false;
                }
                
                // Check file size (max 5MB)
                const maxSize = 5 * 1024 * 1024; // 5MB
                if (file.size > maxSize) {
                    showAlert('danger', 'Image file is too large. Maximum size is 5MB.');
                    return false;
                }
            }
            
            return true;
        }
        
        // Show alert in form
        function showAlert(type, message) {
            formAlert.classList.remove('d-none', 'alert-success', 'alert-danger');
            formAlert.classList.add('alert-' + type);
            formAlert.textContent = message;
        }
        
        // Hide alert
        function hideAlert() {
            formAlert.classList.add('d-none');
        }

        // Order Management Functions
        
        // View Order Details
        $(document).on('click', '.view-order-btn', function() {
            const orderId = $(this).data('order-id');
            loadOrderDetails(orderId);
        });

        // Confirm Order (Quick confirm for pending orders)
        $(document).on('click', '.confirm-order-btn', function() {
            const orderId = $(this).data('order-id');
            if (confirm('Are you sure you want to confirm this order?')) {
                updateOrderStatus(orderId, 'confirmed', 'Order confirmed by restaurant admin');
            }
        });

        // Update Status functionality removed
        // The Update Status modal is kept for potential future use

        // Assign Delivery Person
        $(document).on('click', '.assign-delivery-btn', function() {
            const orderId = $(this).data('order-id');
            showAssignDeliveryModal(orderId);
        });

        // Handle assign delivery form submission
        $('#assignDeliveryBtn').click(function() {
            const orderId = $('#deliveryOrderId').val();
            const deliveryPersonId = $('#deliveryPersonSelect').val();
            
            if (!deliveryPersonId) {
                showDeliveryAlert('danger', 'Please select an available delivery person.');
                return;
            }
            
            // Get the selected option to check if it's disabled (which means delivery person is unavailable)
            const selectedOption = $('#deliveryPersonSelect option:selected');
            if (selectedOption.is(':disabled')) {
                showDeliveryAlert('danger', 'Cannot assign to unavailable delivery person.');
                return;
            }
            
            assignDeliveryPerson(orderId, deliveryPersonId);
        });

        // Handle status update form submission
        $('#updateStatusBtn').click(function() {
            const orderId = $('#statusOrderId').val();
            const newStatus = $('#newStatus').val();
            const note = $('#statusNote').val();
            
            if (!newStatus) {
                showStatusAlert('danger', 'Please select a status.');
                return;
            }
            
            updateOrderStatus(orderId, newStatus, note);
        });

        function loadOrderDetails(orderId) {
            $('#orderDetailsContent').html('<div class="text-center"><i class="fas fa-spinner fa-spin"></i> Loading...</div>');
            $('#orderDetailsModal').modal('show');
            
            $.ajax({
                url: 'php/api/orders.php',
                method: 'POST',
                data: JSON.stringify({
                    action: 'details',
                    order_id: orderId
                }),
                contentType: 'application/json',
                success: function(response) {
                    try {
                        const result = typeof response === 'string' ? JSON.parse(response) : response;
                        if (result.status === 'success') {
                            displayOrderDetails(result.data);
                        } else {
                            $('#orderDetailsContent').html(`<div class="alert alert-danger">${result.message || 'Failed to load order details'}</div>`);
                        }
                    } catch (e) {
                        $('#orderDetailsContent').html('<div class="alert alert-danger">Error processing server response</div>');
                        console.error('Parse error:', e);
                    }
                },
                error: function(xhr, status, error) {
                    $('#orderDetailsContent').html('<div class="alert alert-danger">Failed to connect to server</div>');
                    console.error('AJAX error:', error);
                }
            });
        }

        function displayOrderDetails(orderData) {
            const order = orderData.order;
            const items = orderData.items;
            
            let itemsHtml = '';
            let totalAmount = 0;
            
            items.forEach(item => {
                const itemTotal = parseFloat(item.price) * parseInt(item.quantity);
                totalAmount += itemTotal;
                itemsHtml += `
                    <tr>
                        <td>${item.name || 'Unknown Item'}</td>
                        <td>tk${parseFloat(item.price).toFixed(2)}</td>
                        <td>${item.quantity}</td>
                        <td>tk${itemTotal.toFixed(2)}</td>
                    </tr>
                `;
            });
            
            const orderDate = new Date(order.created_at).toLocaleString();
            
            // Parse address to extract city, state, zip if separate fields are empty
            let city = order.city || 'N/A';
            let state = order.state || 'N/A';
            let zipCode = order.zip_code || 'N/A';
            
            if ((city === 'N/A' || !city) && order.delivery_address) {
                const addressParts = order.delivery_address.split(',').map(part => part.trim());
                if (addressParts.length >= 3) {
                    // Assuming format: "address, city, state zipcode"
                    city = addressParts[1] || 'N/A';
                    const lastPart = addressParts[addressParts.length - 1];
                    
                    // Try to extract state and zip from last part (e.g., "sylhet 1234")
                    const stateZipMatch = lastPart.match(/^(.+?)\s+(\d{4,})$/);
                    if (stateZipMatch) {
                        state = stateZipMatch[1];
                        zipCode = stateZipMatch[2];
                    } else {
                        state = lastPart;
                    }
                }
            }
            
            const detailsHtml = `
                <div class="row">
                    <div class="col-md-6">
                        <h6>Order Information</h6>
                        <p><strong>Order ID:</strong> #${order.id}</p>
                        <p><strong>Customer:</strong> ${order.customer_name || 'N/A'}</p>
                        <p><strong>Email:</strong> ${order.customer_email || 'N/A'}</p>
                        <p><strong>Phone:</strong> ${order.phone || 'N/A'}</p>
                        <p><strong>Order Date:</strong> ${orderDate}</p>
                        <p><strong>Status:</strong> <span class="badge bg-info">${order.status}</span></p>
                    </div>
                    <div class="col-md-6">
                        <h6>Delivery Information</h6>
                        <p><strong>Address:</strong> ${order.delivery_address || 'N/A'}</p>
                        <p><strong>Phone:</strong> ${order.delivery_phone || order.phone || 'N/A'}</p>
                        <p><strong>City:</strong> ${city}</p>
                        <p><strong>State:</strong> ${state}</p>
                        <p><strong>ZIP:</strong> ${zipCode}</p>
                        <p><strong>Payment Method:</strong> ${order.payment_method || 'N/A'}</p>
                    </div>
                </div>
                
                <hr>
                
                <h6>Order Items</h6>
                <div class="table-responsive">
                    <table class="table table-sm">
                        <thead>
                            <tr>
                                <th>Item</th>
                                <th>Price</th>
                                <th>Quantity</th>
                                <th>Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            ${itemsHtml}
                        </tbody>
                        <tfoot>
                            <tr>
                                <th colspan="3">Total Amount:</th>
                                <th>$${parseFloat(order.total_amount).toFixed(2)}</th>
                            </tr>
                        </tfoot>
                    </table>
                </div>
                
                ${(order.special_instructions || order.notes) ? `
                <hr>
                <h6>Special Instructions</h6>
                <p class="border p-3 rounded bg-light">${order.special_instructions || order.notes}</p>
                ` : ''}
            `;
            
            $('#orderDetailsContent').html(detailsHtml);
        }

        function showStatusUpdateModal(orderId, currentStatus) {
            $('#statusOrderId').val(orderId);
            $('#newStatus').val(currentStatus);
            $('#statusNote').val('');
            hideStatusAlert();
            $('#updateStatusModal').modal('show');
        }

        function updateOrderStatus(orderId, newStatus, note = '') {
            $.ajax({
                url: 'php/api/orders.php',
                method: 'POST',
                data: JSON.stringify({
                    action: 'update',
                    order_id: orderId,
                    status: newStatus,
                    note: note
                }),
                contentType: 'application/json',
                success: function(response) {
                    try {
                        const result = typeof response === 'string' ? JSON.parse(response) : response;
                        if (result.status === 'success') {
                            // Hide modal if open
                            $('#updateStatusModal').modal('hide');
                            
                            // Show success message and reload page
                            alert('Order status updated successfully!');
                            window.location.reload();
                        } else {
                            showStatusAlert('danger', result.message || 'Failed to update order status');
                        }
                    } catch (e) {
                        showStatusAlert('danger', 'Error processing server response');
                        console.error('Parse error:', e);
                    }
                },
                error: function(xhr, status, error) {
                    showStatusAlert('danger', 'Failed to connect to server');
                    console.error('AJAX error:', error);
                }
            });
        }

        function showStatusAlert(type, message) {
            const statusAlert = document.getElementById('statusAlert');
            statusAlert.classList.remove('d-none', 'alert-success', 'alert-danger');
            statusAlert.classList.add('alert-' + type);
            statusAlert.textContent = message;
        }

        function hideStatusAlert() {
            const statusAlert = document.getElementById('statusAlert');
            statusAlert.classList.add('d-none');
        }

        // Delivery Assignment Functions
        function showAssignDeliveryModal(orderId) {
            $('#deliveryOrderId').val(orderId);
            $('#deliveryPersonSelect').html('<option value="">Loading...</option>');
            hideDeliveryAlert();
            $('#assignDeliveryModal').modal('show');
            
            // Update the modal info text
            $('#delivery-info-text').html('Only available delivery persons are shown. The delivery person will be notified of the assignment.');
            
            // Load available delivery persons
            loadDeliveryPersons();
        }

        function loadDeliveryPersons() {
            $.ajax({
                url: 'php/api/orders.php',
                method: 'POST',
                data: JSON.stringify({
                    action: 'get_delivery_persons'
                }),
                contentType: 'application/json',
                success: function(response) {
                    try {
                        const result = typeof response === 'string' ? JSON.parse(response) : response;
                        if (result.status === 'success') {
                            populateDeliveryPersons(result.data);
                        } else {
                            $('#deliveryPersonSelect').html('<option value="">No delivery persons available</option>');
                            showDeliveryAlert('warning', result.message || 'No delivery persons found');
                        }
                    } catch (e) {
                        $('#deliveryPersonSelect').html('<option value="">Error loading delivery persons</option>');
                        showDeliveryAlert('danger', 'Error processing server response');
                    }
                },
                error: function() {
                    $('#deliveryPersonSelect').html('<option value="">Error loading delivery persons</option>');
                    showDeliveryAlert('danger', 'Failed to load delivery persons');
                }
            });
        }

        function populateDeliveryPersons(deliveryPersons) {
            let options = '<option value="">Select a delivery person...</option>';
            let availableCount = 0;
            
            deliveryPersons.forEach(person => {
                const availability = person.is_available ? 'Available' : 'Unavailable';
                const activeOrders = person.active_orders || 0;
                const rating = person.rating || 0;
                
                // Only allow selection of available delivery persons
                const isDisabled = !person.is_available;
                
                if (person.is_available) {
                    availableCount++;
                }
                
                options += `<option value="${person.id}" ${isDisabled ? 'disabled' : ''}>
                    ${person.name} - ${availability} (${activeOrders} active orders, Rating: ${rating.toFixed(1)})
                </option>`;
            });
            
            // Show alert if no available delivery persons
            if (availableCount === 0) {
                showDeliveryAlert('warning', 'No available delivery persons found. Please try again later.');
            }
            
            $('#deliveryPersonSelect').html(options);
        }

        function assignDeliveryPerson(orderId, deliveryPersonId) {
            $.ajax({
                url: 'php/api/orders.php',
                method: 'POST',
                data: JSON.stringify({
                    action: 'assign_delivery',
                    order_id: orderId,
                    delivery_person_id: deliveryPersonId
                }),
                contentType: 'application/json',
                success: function(response) {
                    try {
                        const result = typeof response === 'string' ? JSON.parse(response) : response;
                        if (result.status === 'success') {
                            $('#assignDeliveryModal').modal('hide');
                            
                            // Find the assign button for this order and replace it with "Assigned" button
                            const assignBtn = $(`.assign-delivery-btn[data-order-id='${orderId}']`);
                            assignBtn.replaceWith(`<button class='btn btn-sm btn-success' disabled>
                                <i class='fas fa-check me-1'></i>Assigned
                            </button>`);
                            
                            alert('Delivery person assigned successfully!');
                            // Reload the page after a short delay to show the updated button first
                            setTimeout(() => window.location.reload(), 500);
                        } else {
                            showDeliveryAlert('danger', result.message || 'Failed to assign delivery person');
                        }
                    } catch (e) {
                        showDeliveryAlert('danger', 'Error processing server response');
                    }
                },
                error: function() {
                    showDeliveryAlert('danger', 'Failed to connect to server');
                }
            });
        }

        function showDeliveryAlert(type, message) {
            $('#deliveryAlert').removeClass('d-none alert-success alert-danger alert-warning');
            $('#deliveryAlert').addClass('alert-' + type);
            $('#deliveryAlert').text(message);
        }

        function hideDeliveryAlert() {
            $('#deliveryAlert').addClass('d-none');
        }

        // Review management functions
        function displayReviewDetailsModal(review) {
            // Create the rating stars HTML
            let ratingHtml = '';
            for (let i = 1; i <= 5; i++) {
                if (i <= review.rating) {
                    ratingHtml += '<i class="fas fa-star"></i>';
                } else {
                    ratingHtml += '<i class="far fa-star"></i>';
                }
            }
            
            // Format the review types
            let typesHtml = '';
            if (review.review_type) {
                const types = review.review_type.split(',');
                types.forEach(type => {
                    const bgColor = type === 'restaurant' ? 'primary' : (type === 'food' ? 'success' : 'info');
                    typesHtml += `<span class="badge bg-${bgColor} me-1">${type.charAt(0).toUpperCase() + type.slice(1)}</span>`;
                });
            }
            
            // Create modal HTML
            const modalHtml = `
            <div class="modal fade" id="viewReviewModal" tabindex="-1">
                <div class="modal-dialog modal-lg">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title">Review Details</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                            <div class="mb-3">
                                <h6>Customer</h6>
                                <p>${review.user_name || 'Anonymous'}</p>
                            </div>
                            <div class="mb-3">
                                <h6>Rating</h6>
                                <div class="text-warning">${ratingHtml}</div>
                            </div>
                            <div class="mb-3">
                                <h6>Review Title</h6>
                                <p><strong>${review.title || 'No Title'}</strong></p>
                            </div>
                            <div class="mb-3">
                                <h6>Review Text</h6>
                                <p>${review.review_text}</p>
                            </div>
                            <div class="mb-3">
                                <h6>Review Type</h6>
                                <div>${typesHtml}</div>
                            </div>
                            <div class="mb-3">
                                <h6>Date</h6>
                                <p>${new Date(review.created_at).toLocaleString()}</p>
                            </div>
                            ${review.order_id ? `
                            <div class="mb-3">
                                <h6>Order</h6>
                                <p>Order #${review.order_id}</p>
                            </div>` : ''}
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        </div>
                    </div>
                </div>
            </div>`;
            
            // Remove any existing modal
            $('#viewReviewModal').remove();
            
            // Append modal to body
            $('body').append(modalHtml);
            
            // Show the modal
            new bootstrap.Modal(document.getElementById('viewReviewModal')).show();
        }
        
        function viewReview(reviewId) {
            // Get the review row
            const reviewRow = $(`.review-row[data-id="${reviewId}"]`);
            
            if (reviewRow.length) {
                // Get data from the row
                const customer = reviewRow.find('td:first').text().trim();
                const rating = reviewRow.find('.text-warning').html();
                const reviewTitle = reviewRow.find('td:nth-child(3) strong').text().trim();
                const reviewText = reviewRow.find('td:nth-child(3) small').text().trim();
                const reviewType = reviewRow.find('td:nth-child(4)').html();
                const date = reviewRow.find('td:nth-child(5)').text().trim();
                
                // Create modal HTML
                const modalHtml = `
                <div class="modal fade" id="viewReviewModal" tabindex="-1">
                    <div class="modal-dialog modal-lg">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title">Review Details</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body">
                                <div class="mb-3">
                                    <h6>Customer</h6>
                                    <p>${customer}</p>
                                </div>
                                <div class="mb-3">
                                    <h6>Rating</h6>
                                    <div class="text-warning">${rating}</div>
                                </div>
                                <div class="mb-3">
                                    <h6>Review Title</h6>
                                    <p><strong>${reviewTitle}</strong></p>
                                </div>
                                <div class="mb-3">
                                    <h6>Review Text</h6>
                                    <p>${reviewText}</p>
                                </div>
                                <div class="mb-3">
                                    <h6>Review Type</h6>
                                    <div>${reviewType}</div>
                                </div>
                                <div class="mb-3">
                                    <h6>Date</h6>
                                    <p>${date}</p>
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                            </div>
                        </div>
                    </div>
                </div>`;
                
                // Remove any existing modal
                $('#viewReviewModal').remove();
                
                // Append modal to body
                $('body').append(modalHtml);
                
                // Show the modal
                new bootstrap.Modal(document.getElementById('viewReviewModal')).show();
            } else {
                // If we can't find the row, try to load from AJAX
                $.ajax({
                    url: 'php/api/reviews.php',
                    method: 'POST',
                    data: JSON.stringify({
                        action: 'get_review_details',
                        review_id: reviewId
                    }),
                    contentType: 'application/json',
                    success: function(response) {
                        try {
                            const result = typeof response === 'string' ? JSON.parse(response) : response;
                            if (result.success && result.review) {
                                // Display the review details in a modal
                                displayReviewDetailsModal(result.review);
                            } else {
                                alert('Could not load review details.');
                            }
                        } catch (e) {
                            console.error('Error parsing response:', e);
                            alert('Error loading review details.');
                        }
                    },
                    error: function() {
                        alert('Failed to connect to server.');
                    }
                });
            }
        }
        
        function changeReviewStatus(reviewId, newStatus) {
            const statusText = newStatus === 'approved' ? 'approve' : 'reject';
            if (confirm(`Are you sure you want to ${statusText} this review?`)) {
                $.ajax({
                    url: 'php/api/reviews.php',
                    method: 'POST',
                    data: JSON.stringify({
                        action: 'update_status',
                        review_id: reviewId,
                        status: newStatus
                    }),
                    contentType: 'application/json',
                    success: function(response) {
                        try {
                            const result = typeof response === 'string' ? JSON.parse(response) : response;
                            if (result.success) {
                                alert(`Review has been ${newStatus} successfully!`);
                                window.location.reload(); // Reload to see changes
                            } else {
                                alert(`Failed to ${statusText} review: ${result.message || 'Unknown error'}`);
                            }
                        } catch (e) {
                            console.error('Error parsing response:', e);
                            alert('Error processing server response');
                        }
                    },
                    error: function() {
                        alert('Failed to connect to server');
                    }
                });
            }
        }

        // Category Management Functions
        function editCategory(categoryId) {
            // Fetch category details using AJAX
            $.ajax({
                url: 'php/api/menu.php',
                method: 'POST',
                data: JSON.stringify({
                    action: 'get_category',
                    id: categoryId
                }),
                contentType: 'application/json',
                success: function(response) {
                    try {
                        const data = typeof response === 'string' ? JSON.parse(response) : response;
                        if (data.success) {
                            const category = data.category;
                            
                            // Populate the form fields
                            $('#categoryId').val(category.id);
                            $('#categoryName').val(category.name);
                            $('#categoryDescription').val(category.description);
                            
                            // Change the modal title
                            $('#categoryModalTitle').text('Edit Category');
                            
                            // Show the modal
                            new bootstrap.Modal(document.getElementById('addCategoryModal')).show();
                        } else {
                            alert('Failed to load category details: ' + data.message);
                        }
                    } catch (e) {
                        console.error('Error parsing response:', e);
                        alert('Failed to load category details.');
                    }
                },
                error: function() {
                    alert('Failed to connect to server.');
                }
            });
        }
        
        function deleteCategory(categoryId) {
            if (confirm('Are you sure you want to delete this category? This might affect menu items associated with this category.')) {
                $.ajax({
                    url: 'php/api/menu.php',
                    method: 'POST',
                    data: JSON.stringify({
                        action: 'delete_category',
                        id: categoryId
                    }),
                    contentType: 'application/json',
                    success: function(response) {
                        try {
                            const data = typeof response === 'string' ? JSON.parse(response) : response;
                            if (data.success) {
                                // Reload the page to show updated categories
                                location.reload();
                            } else {
                                alert('Failed to delete category: ' + data.message);
                            }
                        } catch (e) {
                            console.error('Error parsing response:', e);
                            alert('Failed to delete category.');
                        }
                    },
                    error: function() {
                        alert('Failed to connect to server.');
                    }
                });
            }
        }

        // Initialize event listeners for category form
        $(document).ready(function() {
            // Category form submission
            $('#categoryForm').submit(function(e) {
                e.preventDefault();
                
                const formData = {
                    action: $('#categoryId').val() ? 'update_category' : 'add_category',
                    id: $('#categoryId').val(),
                    name: $('#categoryName').val(),
                    description: $('#categoryDescription').val()
                };
                
                $.ajax({
                    url: 'php/api/menu.php',
                    method: 'POST',
                    data: JSON.stringify(formData),
                    contentType: 'application/json',
                    success: function(response) {
                        try {
                            const data = typeof response === 'string' ? JSON.parse(response) : response;
                            if (data.success) {
                                // Close modal and reload page to show updated data
                                bootstrap.Modal.getInstance(document.getElementById('addCategoryModal')).hide();
                                location.reload();
                            } else {
                                alert('Failed: ' + data.message);
                            }
                        } catch (e) {
                            console.error('Error parsing response:', e);
                            alert('Failed to process request.');
                        }
                    },
                    error: function() {
                        alert('Failed to connect to server.');
                    }
                });
            });
            
            // Reset form when modal is opened for adding a new category
            document.querySelector('[data-bs-target="#addCategoryModal"]').addEventListener('click', function() {
                $('#categoryForm')[0].reset();
                $('#categoryId').val('');
                $('#categoryModalTitle').text('Add Category');
            });
        });

        // Menu management functions
    </script>
    <script>
        // Simple client-side search/filter for admin tables
        function setupAdminSearch() {
            // Categories
            $('#search-categories').on('input', function() {
                const q = $(this).val().toLowerCase();
                $('#categories-table tr').each(function() {
                    const text = $(this).text().toLowerCase();
                    $(this).toggle(text.indexOf(q) !== -1);
                });
            });

            // Menu items
            $('#search-menu').on('input', function() {
                const q = $(this).val().toLowerCase();
                $('#menu-table tr').each(function() {
                    const text = $(this).text().toLowerCase();
                    $(this).toggle(text.indexOf(q) !== -1);
                });
            });

            // Item discounts
            $('#search-item-discounts').on('input', function() {
                const q = $(this).val().toLowerCase();
                $('#item-discounts-table tr').each(function() {
                    const text = $(this).text().toLowerCase();
                    $(this).toggle(text.indexOf(q) !== -1);
                });
            });

            // Category discounts
            $('#search-category-discounts').on('input', function() {
                const q = $(this).val().toLowerCase();
                $('#category-discounts-table tr').each(function() {
                    const text = $(this).text().toLowerCase();
                    $(this).toggle(text.indexOf(q) !== -1);
                });
            });
        }

        $(document).ready(function() {
            setupAdminSearch();
        });
    </script>
    <script>
        // Review filter buttons (All / Restaurant / Food / Delivery)
        (function() {
            function updateReviewsCount() {
                const total = $('.review-row').length;
                const visible = $('.review-row:visible').length;
                $('#reviewsShowing').text(`Showing ${visible} of ${total} reviews`);
            }

            function applyReviewFilter(filter) {
                if (filter === 'all') {
                    $('.review-row').show();
                } else {
                    $('.review-row').each(function() {
                        const types = ($(this).attr('data-review-types') || '').toLowerCase().split(',').map(s => s.trim());
                        $(this).toggle(types.indexOf(filter) !== -1);
                    });
                }
                updateReviewsCount();
            }

            $(document).ready(function() {
                // Initialize count
                updateReviewsCount();

                // Button click handler
                $('#reviewFilterButtons button').click(function() {
                    $('#reviewFilterButtons button').removeClass('active');
                    $(this).addClass('active');
                    const filter = $(this).data('filter');
                    applyReviewFilter(filter);
                });
            });
        })();
    </script>
    
    <!-- Add Category Modal -->
    <div class="modal fade" id="addCategoryModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="categoryModalTitle">Add Category</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="categoryForm">
                        <input type="hidden" id="categoryId">
                        <div class="mb-3">
                            <label for="categoryName" class="form-label">Category Name</label>
                            <input type="text" class="form-control" id="categoryName" required>
                        </div>
                        <div class="mb-3">
                            <label for="categoryDescription" class="form-label">Description</label>
                            <textarea class="form-control" id="categoryDescription" rows="3"></textarea>
                        </div>
                        <div class="d-grid">
                            <button type="submit" class="btn btn-success">Save Category</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Category Discount Modal -->
    <div class="modal fade" id="addCategoryDiscountModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="categoryDiscountModalTitle">Add Category Discount</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="categoryDiscountForm">
                        <input type="hidden" id="categoryDiscountId">
                        <div class="mb-3">
                            <label for="categoryDiscountName" class="form-label">Category</label>
                            <select class="form-select" id="categoryDiscountName" required>
                                <option value="">Select Category</option>
                                <?php
                                // Fetch categories from database for the select dropdown
                                $stmt = $pdo->query("SELECT id, name FROM categories ORDER BY name");
                                while ($category = $stmt->fetch(PDO::FETCH_ASSOC)) {
                                    echo "<option value=\"{$category['id']}\">{$category['name']}</option>";
                                }
                                ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="categoryDiscountType" class="form-label">Discount Type</label>
                            <select class="form-select" id="categoryDiscountType" required>
                                <option value="percentage">Percentage (%)</option>
                                <option value="fixed">Fixed Amount (tk)</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="categoryDiscountValue" class="form-label" id="categoryDiscountValueLabel">Discount Value (%)</label>
                            <div class="input-group">
                                <input type="number" class="form-control" id="categoryDiscountValue" min="0" step="0.01" required>
                                <span class="input-group-text" id="categoryDiscountSymbol">%</span>
                            </div>
                            <small class="form-text text-muted" id="categoryDiscountHint">
                                For percentage: Enter a value between 0 and 100
                            </small>
                        </div>
                        <div class="mb-3 form-check">
                            <input type="checkbox" class="form-check-input" id="categoryDiscountActive">
                            <label class="form-check-label" for="categoryDiscountActive">Active</label>
                        </div>
                        <div class="d-grid">
                            <button type="submit" class="btn btn-success">Save Discount</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Item Discount Modal -->
    <div class="modal fade" id="addItemDiscountModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="itemDiscountModalTitle">Add Item Discount</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="itemDiscountForm">
                        <input type="hidden" id="itemDiscountId">
                        <div class="mb-3">
                            <label for="itemDiscountName" class="form-label">Menu Item</label>
                            <select class="form-select" id="itemDiscountName" required>
                                <option value="">Select Item</option>
                                <?php
                                // Fetch items from database for the select dropdown
                                $stmt = $pdo->query("
                                    SELECT m.id, m.name, c.name AS category_name
                                    FROM menu_items m
                                    LEFT JOIN categories c ON m.category_id = c.id
                                    ORDER BY c.name, m.name
                                ");
                                $currentCategory = null;
                                while ($item = $stmt->fetch(PDO::FETCH_ASSOC)) {
                                    if ($currentCategory !== $item['category_name']) {
                                        if ($currentCategory !== null) {
                                            echo "</optgroup>";
                                        }
                                        echo "<optgroup label=\"{$item['category_name']}\">";
                                        $currentCategory = $item['category_name'];
                                    }
                                    echo "<option value=\"{$item['id']}\">{$item['name']}</option>";
                                }
                                if ($currentCategory !== null) {
                                    echo "</optgroup>";
                                }
                                ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="itemOriginalPrice" class="form-label">Original Price (tk)</label>
                            <input type="text" class="form-control" id="itemOriginalPrice" disabled>
                        </div>
                        <div class="mb-3">
                            <label for="itemDiscountType" class="form-label">Discount Type</label>
                            <select class="form-select" id="itemDiscountType" required>
                                <option value="percentage">Percentage (%)</option>
                                <option value="fixed">Fixed Amount (tk)</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="itemDiscountValue" class="form-label" id="itemDiscountValueLabel">Discount Value (%)</label>
                            <div class="input-group">
                                <input type="number" class="form-control" id="itemDiscountValue" min="0" step="0.01" required>
                                <span class="input-group-text" id="itemDiscountSymbol">%</span>
                            </div>
                            <small class="form-text text-muted" id="itemDiscountHint">
                                For percentage: Enter a value between 0 and 100
                            </small>
                        </div>
                        <div class="mb-3">
                            <label for="itemNewPrice" class="form-label">New Price (tk)</label>
                            <input type="text" class="form-control" id="itemNewPrice" disabled>
                        </div>
                        <div class="mb-3 form-check">
                            <input type="checkbox" class="form-check-input" id="itemDiscountActive">
                            <label class="form-check-label" for="itemDiscountActive">Active</label>
                        </div>
                        <div class="d-grid">
                            <button type="submit" class="btn btn-primary">Save Discount</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Coupon Modal -->
    <div class="modal fade" id="addCouponModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="couponModalTitle">Add Coupon</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="couponForm">
                        <input type="hidden" id="couponId">
                        <div class="mb-3">
                            <label for="couponCode" class="form-label">Coupon Code</label>
                            <div class="input-group">
                                <input type="text" class="form-control" id="couponCode" required>
                                <button class="btn btn-outline-secondary" type="button" id="generateCouponCode">Generate</button>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="couponDescription" class="form-label">Description</label>
                            <textarea class="form-control" id="couponDescription" rows="2"></textarea>
                        </div>
                        <div class="mb-3">
                            <label for="couponType" class="form-label">Discount Type</label>
                            <select class="form-select" id="couponType" required>
                                <option value="percentage">Percentage (%)</option>
                                <option value="fixed">Fixed Amount (tk)</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="couponValue" class="form-label">Discount Value</label>
                            <input type="number" class="form-control" id="couponValue" min="0" step="0.01" required>
                        </div>
                        <div class="mb-3">
                            <label for="couponMinOrder" class="form-label">Minimum Order Amount (tk)</label>
                            <input type="number" class="form-control" id="couponMinOrder" min="0" step="0.01" value="0">
                        </div>
                        <div class="mb-3">
                            <label for="couponMaxDiscount" class="form-label">Maximum Discount (tk)</label>
                            <input type="number" class="form-control" id="couponMaxDiscount" min="0" step="0.01">
                            <small class="form-text text-muted">Leave empty for no maximum</small>
                        </div>
                        <div class="mb-3">
                            <label for="couponValidUntil" class="form-label">Valid Until</label>
                            <input type="date" class="form-control" id="couponValidUntil">
                            <small class="form-text text-muted">Leave empty for no expiration</small>
                        </div>
                        <div class="mb-3 form-check">
                            <input type="checkbox" class="form-check-input" id="couponActive" checked>
                            <label class="form-check-label" for="couponActive">Active</label>
                        </div>
                        <div class="d-grid">
                            <button type="submit" class="btn btn-warning">Save Coupon</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Initialize discount management scripts
        $(document).ready(function() {
            // Update labels and symbols when discount type changes for category discount
            $('#categoryDiscountType').change(function() {
                const type = $(this).val();
                if (type === 'percentage') {
                    $('#categoryDiscountValueLabel').text('Discount Value (%)');
                    $('#categoryDiscountSymbol').text('%');
                    $('#categoryDiscountHint').text('For percentage: Enter a value between 0 and 100');
                    $('#categoryDiscountValue').attr('max', '100');
                } else {
                    $('#categoryDiscountValueLabel').text('Discount Value (tk)');
                    $('#categoryDiscountSymbol').text('tk');
                    $('#categoryDiscountHint').text('Enter the fixed amount to discount');
                    $('#categoryDiscountValue').removeAttr('max');
                }
            });
        
        // Category Discount Form
            $('#categoryDiscountForm').submit(function(e) {
                e.preventDefault();
                
                const categoryId = $('#categoryDiscountName').val();
                const discountValue = $('#categoryDiscountValue').val();
                const discountType = $('#categoryDiscountType').val();
                const active = $('#categoryDiscountActive').is(':checked') ? 1 : 0;
                
                $.ajax({
                    url: 'php/api/discounts.php',
                    method: 'POST',
                    contentType: 'application/json',
                    data: JSON.stringify({
                        action: 'update_category_discount',
                        category_id: categoryId,
                        discount_percent: discountValue,
                        discount_type: discountType,
                        discount_active: active
                    }),
                    success: function(response) {
                        const result = typeof response === 'string' ? JSON.parse(response) : response;
                        
                        if (result.success) {
                            alert('Category discount updated successfully!');
                            $('#addCategoryDiscountModal').modal('hide');
                            location.reload();
                        } else {
                            alert('Error: ' + result.message);
                        }
                    },
                    error: function() {
                        alert('Error connecting to the server.');
                    }
                });
            });
            
            // Edit Category Discount Button
            $('.edit-category-discount').click(function() {
                const id = $(this).data('id');
                const name = $(this).data('name');
                const discount = $(this).data('discount');
                const discountType = $(this).data('type') || 'percentage';
                const active = $(this).data('active') === 1;
                
                $('#categoryDiscountId').val(id);
                $('#categoryDiscountName').val(id);
                $('#categoryDiscountValue').val(discount);
                $('#categoryDiscountType').val(discountType);
                $('#categoryDiscountActive').prop('checked', active);
                
                // Update the label and symbol based on discount type
                $('#categoryDiscountType').trigger('change');
                
                $('#categoryDiscountModalTitle').text('Edit Category Discount');
                $('#addCategoryDiscountModal').modal('show');
            });
            
            // Update labels and symbols when discount type changes for item discount
            $('#itemDiscountType').change(function() {
                const type = $(this).val();
                if (type === 'percentage') {
                    $('#itemDiscountValueLabel').text('Discount Value (%)');
                    $('#itemDiscountSymbol').text('%');
                    $('#itemDiscountHint').text('For percentage: Enter a value between 0 and 100');
                    $('#itemDiscountValue').attr('max', '100');
                } else {
                    $('#itemDiscountValueLabel').text('Discount Value (tk)');
                    $('#itemDiscountSymbol').text('tk');
                    $('#itemDiscountHint').text('Enter the fixed amount to discount');
                    $('#itemDiscountValue').removeAttr('max');
                }
                calculateNewPrice();
            });
            
            // Item Discount Form
            $('#itemDiscountForm').submit(function(e) {
                e.preventDefault();
                
                const itemId = $('#itemDiscountName').val();
                const discountValue = $('#itemDiscountValue').val();
                const discountType = $('#itemDiscountType').val();
                const active = $('#itemDiscountActive').is(':checked') ? 1 : 0;
                
                $.ajax({
                    url: 'php/api/discounts.php',
                    method: 'POST',
                    contentType: 'application/json',
                    data: JSON.stringify({
                        action: 'update_item_discount',
                        item_id: itemId,
                        discount_percent: discountValue,
                        discount_type: discountType,
                        discount_active: active
                    }),
                    success: function(response) {
                        const result = typeof response === 'string' ? JSON.parse(response) : response;
                        
                        if (result.success) {
                            alert('Item discount updated successfully!');
                            $('#addItemDiscountModal').modal('hide');
                            location.reload();
                        } else {
                            alert('Error: ' + result.message);
                        }
                    },
                    error: function() {
                        alert('Error connecting to the server.');
                    }
                });
            });
            
            // Function to calculate new price based on discount type and value
            function calculateNewPrice() {
                const originalPrice = parseFloat($('#itemOriginalPrice').val());
                const discountValue = parseFloat($('#itemDiscountValue').val());
                const discountType = $('#itemDiscountType').val();
                
                if (!isNaN(originalPrice) && !isNaN(discountValue)) {
                    let newPrice;
                    if (discountType === 'percentage') {
                        newPrice = originalPrice * (1 - (discountValue / 100));
                    } else { // fixed amount
                        newPrice = Math.max(0, originalPrice - discountValue);
                    }
                    $('#itemNewPrice').val(newPrice.toFixed(2));
                }
            }
            
            // Update item price calculation when discount changes
            $('#itemDiscountValue').on('input', function() {
                calculateNewPrice();
            });
            
            // Load item price when an item is selected
            $('#itemDiscountName').change(function() {
                const itemId = $(this).val();
                
                if (itemId) {
                    $.ajax({
                        url: 'php/api/menu.php',
                        method: 'GET',
                        data: { action: 'get_item_details', id: itemId },
                        success: function(response) {
                            const result = typeof response === 'string' ? JSON.parse(response) : response;
                            
                            if (result.success) {
                                $('#itemOriginalPrice').val(result.item.price);
                                $('#itemDiscountValue').val(result.item.discount_percent || 0);
                                
                                // Set discount type if it exists
                                if (result.item.discount_type) {
                                    $('#itemDiscountType').val(result.item.discount_type);
                                    // Update labels and symbols based on type
                                    $('#itemDiscountType').trigger('change');
                                } else {
                                    // Default to percentage
                                    $('#itemDiscountType').val('percentage');
                                    $('#itemDiscountType').trigger('change');
                                }
                                
                                $('#itemDiscountActive').prop('checked', result.item.discount_active === 1);
                                
                                // Calculate new price
                                calculateNewPrice();
                            }
                        }
                    });
                }
            });
            
            // Edit Item Discount Button
            $('.edit-item-discount').click(function() {
                const id = $(this).data('id');
                const discount = $(this).data('discount');
                const discountType = $(this).data('type') || 'percentage';
                const active = $(this).data('active') === 1;
                
                $('#itemDiscountId').val(id);
                $('#itemDiscountName').val(id).trigger('change');
                $('#itemDiscountValue').val(discount);
                $('#itemDiscountType').val(discountType);
                $('#itemDiscountActive').prop('checked', active);
                
                // Update the label and symbol based on discount type
                $('#itemDiscountType').trigger('change');
                
                $('#itemDiscountModalTitle').text('Edit Item Discount');
                $('#addItemDiscountModal').modal('show');
            });
            
            // Coupon Form
            $('#couponForm').submit(function(e) {
                e.preventDefault();
                
                const formData = {
                    action: $('#couponId').val() ? 'update_coupon' : 'add_coupon',
                    id: $('#couponId').val() || null,
                    code: $('#couponCode').val(),
                    description: $('#couponDescription').val(),
                    discount_type: $('#couponType').val(),
                    discount_value: $('#couponValue').val(),
                    min_order_amount: $('#couponMinOrder').val() || 0,
                    max_discount: $('#couponMaxDiscount').val() || null,
                    valid_until: $('#couponValidUntil').val() || null,
                    is_active: $('#couponActive').is(':checked') ? 1 : 0
                };
                
                $.ajax({
                    url: 'php/api/discounts.php',
                    method: 'POST',
                    contentType: 'application/json',
                    data: JSON.stringify(formData),
                    success: function(response) {
                        const result = typeof response === 'string' ? JSON.parse(response) : response;
                        
                        if (result.success) {
                            alert('Coupon ' + (formData.id ? 'updated' : 'added') + ' successfully!');
                            $('#addCouponModal').modal('hide');
                            location.reload();
                        } else {
                            alert('Error: ' + result.message);
                        }
                    },
                    error: function() {
                        alert('Error connecting to the server.');
                    }
                });
            });
            
            // Edit Coupon Button
            $('.edit-coupon').click(function() {
                const id = $(this).data('id');
                
                $.ajax({
                    url: 'php/api/discounts.php',
                    method: 'POST',
                    contentType: 'application/json',
                    data: JSON.stringify({
                        action: 'get_coupon',
                        id: id
                    }),
                    success: function(response) {
                        const result = typeof response === 'string' ? JSON.parse(response) : response;
                        
                        if (result.success) {
                            const coupon = result.coupon;
                            
                            $('#couponId').val(coupon.id);
                            $('#couponCode').val(coupon.code);
                            $('#couponDescription').val(coupon.description);
                            $('#couponType').val(coupon.discount_type);
                            $('#couponValue').val(coupon.discount_value);
                            $('#couponMinOrder').val(coupon.min_order_amount);
                            $('#couponMaxDiscount').val(coupon.max_discount || '');
                            $('#couponValidUntil').val(coupon.valid_until ? coupon.valid_until.split(' ')[0] : '');
                            $('#couponActive').prop('checked', coupon.is_active === 1);
                            
                            $('#couponModalTitle').text('Edit Coupon');
                            $('#addCouponModal').modal('show');
                        } else {
                            alert('Error: ' + result.message);
                        }
                    },
                    error: function() {
                        alert('Error connecting to the server.');
                    }
                });
            });
            
            // Delete Coupon Button
            $('.delete-coupon').click(function() {
                const id = $(this).data('id');
                const code = $(this).data('code');
                
                if (confirm('Are you sure you want to delete coupon ' + code + '?')) {
                    $.ajax({
                        url: 'php/api/discounts.php',
                        method: 'POST',
                        contentType: 'application/json',
                        data: JSON.stringify({
                            action: 'delete_coupon',
                            id: id
                        }),
                        success: function(response) {
                            const result = typeof response === 'string' ? JSON.parse(response) : response;
                            
                            if (result.success) {
                                alert('Coupon deleted successfully!');
                                location.reload();
                            } else {
                                alert('Error: ' + result.message);
                            }
                        },
                        error: function() {
                            alert('Error connecting to the server.');
                        }
                    });
                }
            });
            
            // Generate random coupon code
            $('#generateCouponCode').click(function() {
                const chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
                let code = '';
                
                for (let i = 0; i < 8; i++) {
                    code += chars.charAt(Math.floor(Math.random() * chars.length));
                }
                
                $('#couponCode').val(code);
            });
            
            // Reset forms when modals are opened
            $('[data-bs-target="#addCategoryDiscountModal"]').click(function() {
                $('#categoryDiscountForm')[0].reset();
                $('#categoryDiscountId').val('');
                $('#categoryDiscountModalTitle').text('Add Category Discount');
                $('#categoryDiscountType').val('percentage').trigger('change');
            });
            
            $('[data-bs-target="#addItemDiscountModal"]').click(function() {
                $('#itemDiscountForm')[0].reset();
                $('#itemDiscountId').val('');
                $('#itemOriginalPrice').val('');
                $('#itemNewPrice').val('');
                $('#itemDiscountType').val('percentage').trigger('change');
                $('#itemDiscountModalTitle').text('Add Item Discount');
            });
            
            $('[data-bs-target="#addCouponModal"]').click(function() {
                $('#couponForm')[0].reset();
                $('#couponId').val('');
                $('#couponActive').prop('checked', true);
                $('#couponModalTitle').text('Add Coupon');
            });
        });
    </script>
    <script>
        // Persist and restore the active admin tab across full page reloads
        (function() {
            // When a tab is shown, save its target (e.g. "#menu") to localStorage
            document.querySelectorAll('#adminTabs button[data-bs-toggle="tab"]').forEach(btn => {
                btn.addEventListener('shown.bs.tab', function (e) {
                    try {
                        const target = e.target.getAttribute('data-bs-target');
                        if (target) localStorage.setItem('adminActiveTab', target);
                    } catch (err) {
                        // ignore
                    }
                });
            });

            // On page load, restore the saved tab if present
            document.addEventListener('DOMContentLoaded', function () {
                try {
                    const saved = localStorage.getItem('adminActiveTab');
                    if (saved) {
                        const triggerEl = document.querySelector(`#adminTabs button[data-bs-target="${saved}"]`);
                        if (triggerEl) {
                            // Activate the tab using Bootstrap's Tab API
                            new bootstrap.Tab(triggerEl).show();
                        }
                        // Keep saved value for subsequent reloads unless you want to clear it:
                        // localStorage.removeItem('adminActiveTab');
                    }
                } catch (err) {
                    // ignore errors
                }
            });
        })();
    </script>
</body>
</html>