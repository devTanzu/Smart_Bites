<?php
session_start();
require_once 'php/config.php';

// Handle add to cart
if (isset($_GET['add_to_cart'])) {
    $itemId = (int)$_GET['add_to_cart'];
    
    // Initialize cart in session if not exists
    if (!isset($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }
    
    // Add item to cart
    if (isset($_SESSION['cart'][$itemId])) {
        $_SESSION['cart'][$itemId]['quantity']++;
    } else {
        // Get item details from database
        try {
            $pdo = getDBConnection();
            $stmt = $pdo->prepare("SELECT mi.*, cd.discount_amount, cd.discount_type 
                                 FROM menu_items mi 
                                 LEFT JOIN categories c ON mi.category_id = c.id
                                 LEFT JOIN category_discounts cd ON c.id = cd.category_id
                                 WHERE mi.id = ? AND mi.is_available = 1");
            $stmt->execute([$itemId]);
            $item = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($item) {
                $_SESSION['cart'][$itemId] = [
                    'id' => $item['id'],
                    'name' => $item['name'],
                    'price' => $item['price'],
                    'final_price' => $item['final_price'],
                    'quantity' => 1
                ];
            }
        } catch (Exception $e) {
            // Handle error silently
        }
    }
    
    // Redirect to remove the GET parameter
    header('Location: menu.php');
    exit;
}

// Handle update cart quantity (increase/decrease)
if (isset($_GET['update_cart'])) {
    $itemId = (int)$_GET['update_cart'];
    $action = $_GET['action'] ?? '';
    if (isset($_SESSION['cart'][$itemId])) {
        if ($action === 'increase') {
            $_SESSION['cart'][$itemId]['quantity']++;
        } elseif ($action === 'decrease') {
            $_SESSION['cart'][$itemId]['quantity']--;
            if ($_SESSION['cart'][$itemId]['quantity'] <= 0) {
                unset($_SESSION['cart'][$itemId]);
            }
        }
    }
    header('Location: menu.php');
    exit;
}

// Handle remove from cart
if (isset($_GET['remove_cart'])) {
    $itemId = (int)$_GET['remove_cart'];
    if (isset($_SESSION['cart'][$itemId])) {
        unset($_SESSION['cart'][$itemId]);
    }
    header('Location: menu.php');
    exit;
}

// Get menu items from database
$menuItems = [];
$categories = [];
$currentCategory = $_GET['category'] ?? 'all';
$searchQuery = $_GET['search'] ?? '';
$userFavorites = []; // Initialize favorites array

try {
    $pdo = getDBConnection();
    
    // Get user's favorite items if logged in
    if (isset($_SESSION['user_id'])) {
        $stmt = $pdo->prepare("SELECT menu_item_id FROM user_favorites WHERE user_id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $userFavorites = array_column($stmt->fetchAll(PDO::FETCH_ASSOC), 'menu_item_id');
    }
    
    // Get categories
    $stmt = $pdo->prepare("SELECT * FROM categories ORDER BY name");
    $stmt->execute();
    $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Build query for menu items
    $sql = "SELECT mi.*, 
            c.name as category_name,
            c.discount_percent,
            c.discount_type,
            c.discount_active,
            CASE 
                WHEN mi.discount_active = TRUE AND mi.discount_percent > 0 THEN 
                    CASE mi.discount_type
                        WHEN 'percentage' THEN ROUND(mi.price * (1 - mi.discount_percent / 100), 2)
                        WHEN 'fixed' THEN GREATEST(ROUND(mi.price - mi.discount_percent, 2), 0)
                    END
                WHEN c.discount_active = TRUE AND c.discount_percent > 0 THEN 
                    CASE c.discount_type
                        WHEN 'percentage' THEN ROUND(mi.price * (1 - c.discount_percent / 100), 2)
                        WHEN 'fixed' THEN GREATEST(ROUND(mi.price - c.discount_percent, 2), 0)
                    END
                ELSE mi.price
            END as final_price
            FROM menu_items mi 
            LEFT JOIN categories c ON mi.category_id = c.id 
            WHERE mi.is_available = 1";
    $params = [];
    
    if ($currentCategory !== 'all') {
        $sql .= " AND LOWER(c.name) = LOWER(?)";
        $params[] = $currentCategory;
    }
    
    if (!empty($searchQuery)) {
        $sql .= " AND (mi.name LIKE ? OR mi.description LIKE ? OR c.name LIKE ?)";
        $searchTerm = "%$searchQuery%";
        $params[] = $searchTerm;
        $params[] = $searchTerm;
        $params[] = $searchTerm;
    }
    
    $sql .= " ORDER BY mi.is_popular DESC, mi.name ASC";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $menuItems = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch (Exception $e) {
    // Fallback to sample data if database fails
    $menuItems = [
        ['id' => 1, 'name' => 'Margherita Pizza', 'price' => 12.99, 'description' => 'Classic tomato sauce with mozzarella cheese', 'category_name' => 'Pizza', 'is_popular' => 1],
        ['id' => 2, 'name' => 'Chicken Burger', 'price' => 8.99, 'description' => 'Grilled chicken with fresh vegetables', 'category_name' => 'Burgers', 'is_popular' => 1],
        ['id' => 3, 'name' => 'Caesar Salad', 'price' => 6.99, 'description' => 'Fresh romaine lettuce with caesar dressing', 'category_name' => 'Salads', 'is_popular' => 1],
        ['id' => 4, 'name' => 'Pasta Carbonara', 'price' => 11.99, 'description' => 'Creamy pasta with bacon and parmesan', 'category_name' => 'Pasta', 'is_popular' => 1]
    ];
}

// Calculate cart total
$cartTotal = 0;
$cartCount = 0;
if (isset($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $item) {
        $cartTotal += (isset($item['final_price']) ? $item['final_price'] : $item['price']) * $item['quantity'];
        $cartCount += $item['quantity'];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Menu - Smart Bites</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark fixed-top">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <i class="fas fa-utensils me-2"></i>Smart Bites
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="index.php">Home</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="menu.php">Menu</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="index.php#about">About</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="index.php#contact">Contact</a>
                    </li>
                </ul>
                <ul class="navbar-nav">
                    <li class="nav-item position-relative">
                        <a class="nav-link" href="#" data-bs-toggle="modal" data-bs-target="#cartModal">
                            <i class="fas fa-shopping-cart"></i>
                            <?php if ($cartCount > 0): ?>
                            <span class="cart-badge"><?php echo $cartCount; ?></span>
                            <?php endif; ?>
                        </a>
                    </li>
                    <?php if (isset($_SESSION['logged_in']) && $_SESSION['logged_in']): ?>
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown">
                                <i class="fas fa-user me-1"></i><?php echo htmlspecialchars($_SESSION['user_name']); ?>
                            </a>
                            <ul class="dropdown-menu">
                                <?php if ($_SESSION['user_role'] === 'restaurant_admin'): ?>
                                    <li><a class="dropdown-item" href="restaurant-admin.php">Admin Dashboard</a></li>
                                <?php elseif ($_SESSION['user_role'] === 'delivery_person'): ?>
                                    <li><a class="dropdown-item" href="delivery-person-dashboard.php">Delivery Dashboard</a></li>
                                    <li><a class="dropdown-item" href="orders_view.php">View Deliveries</a></li>
                                <?php elseif ($_SESSION['user_role'] === 'super_admin'): ?>
                                    <li><a class="dropdown-item" href="super-admin-dashboard.php">Admin Dashboard</a></li>
                                    <li><a class="dropdown-item" href="orders_view.php">All Orders</a></li>
                                <?php else: ?>
                                    <li><a class="dropdown-item" href="dashboard.php">Dashboard</a></li>
                                    <li><a class="dropdown-item" href="orders.php">My Orders</a></li>
                                <?php endif; ?>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item" href="logout.php">Logout</a></li>
                            </ul>
                        </li>
                    <?php else: ?>
                        <li class="nav-item">
                            <a class="nav-link btn btn-primary ms-2" href="login.php">Login</a>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Header Section -->
    <section class="bg-primary text-white py-5" style="margin-top: 76px;">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-8">
                    <h1 class="display-4 fw-bold mb-3">Our Delicious Menu</h1>
                    <p class="lead mb-4">Explore our wide variety of dishes from different cuisines</p>
                </div>
                <div class="col-lg-4">
                    <form method="GET" action="" class="input-group">
                        <input type="text" class="form-control" name="search" placeholder="Search for dishes..." 
                               value="<?php echo htmlspecialchars($searchQuery); ?>">
                        <button class="btn btn-light" type="submit">
                            <i class="fas fa-search"></i>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </section>

    <!-- Category Filter -->
    <section class="py-4 bg-light">
        <div class="container">
            <div class="row">
                <div class="col-12">
                    <div class="d-flex flex-wrap gap-2 justify-content-center">
                        <a href="menu.php" class="btn btn-outline-primary <?php echo $currentCategory === 'all' ? 'active' : ''; ?>">All</a>
                        <?php foreach ($categories as $category): ?>
                        <a href="menu.php?category=<?php echo urlencode($category['name']); ?>" 
                           class="btn btn-outline-primary <?php echo $currentCategory === $category['name'] ? 'active' : ''; ?>">
                            <?php echo htmlspecialchars($category['name']); ?>
                        </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Menu Items -->
    <section class="py-5">
        <div class="container">
            <?php if (empty($menuItems)): ?>
            <div class="text-center">
                <i class="fas fa-search fa-3x text-muted mb-3"></i>
                <h3>No items found</h3>
                <p class="text-muted">Try adjusting your search or category filter.</p>
                <a href="menu.php" class="btn btn-primary">View All Items</a>
            </div>
            <?php else: ?>
            <div class="row g-4">
                <?php foreach ($menuItems as $item): ?>
                <div class="col-lg-4 col-md-6">
                    <div class="card menu-item h-100">
                        <?php
                        // Prefer specific image if provided in DB or present in assets/images by item name
                        $imageMap = [
                            'Pizza' => 'Margherita Pizza.jpeg',
                            'Burgers' => 'Chicken Burger.jpeg',
                            'Salads' => 'Caesar Salad',
                            'Pasta' => 'Pasta Carbonara.jpeg',
                            'Main Courses' => 'Grilled Salmon.jpeg',
                            'Appetizers' => 'Chicken Wings.jpeg',
                            'Desserts' => 'Chocolate Lava Cake',
                            'Beverages' => 'Fresh Fruit Smoothie.jpeg'
                        ];
                        $imageFile = '';
                        if (!empty($item['image'])) {
                            $imageFile = $item['image'];
                        } else {
                            $baseDir = 'assets/images/';
                            $safeName = preg_replace('/[^A-Za-z0-9 _\.-]/', '', $item['name']);
                            $candidates = [
                                $safeName . '.jpeg',
                                $safeName . '.jpg',
                                $safeName . '.png',
                                $safeName . '.webp'
                            ];
                            foreach ($candidates as $candidate) {
                                if (file_exists($baseDir . $candidate)) {
                                    $imageFile = $candidate;
                                    break;
                                }
                            }
                            if ($imageFile === '') {
                                $imageFile = $imageMap[$item['category_name']] ?? 'Margherita Pizza.jpeg';
                            }
                        }
                        $imageSrc = (strpos($imageFile, '/') !== false ? $imageFile : 'assets/images/' . $imageFile);
                        ?>
                        <img src="<?php echo $imageSrc; ?>" 
                             class="card-img-top" alt="<?php echo htmlspecialchars($item['name']); ?>">
                        <div class="card-body d-flex flex-column">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <h5 class="card-title"><?php echo htmlspecialchars($item['name']); ?></h5>
                                <?php if ($item['is_popular']): ?>
                                <span class="badge bg-warning text-dark">Popular</span>
                                <?php endif; ?>
                            </div>
                            <p class="card-text text-muted"><?php echo htmlspecialchars($item['description']); ?></p>
                            <div class="mt-auto">
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <?php if ($item['final_price'] < $item['price']): ?>
                                        <div class="price-wrapper">
                                            <span class="original-price">Tk<?php echo number_format($item['price'], 2); ?></span>
                                            <span class="final-price">Tk<?php echo number_format($item['final_price'], 2); ?></span>
                                        </div>
                                        <?php 
                                        if ($item['discount_active'] && $item['discount_percent'] > 0) {
                                            $discountText = $item['discount_type'] === 'percentage' ? 
                                                number_format($item['discount_percent'], 0) . '% OFF' : 
                                                'TK ' . number_format($item['discount_percent'], 2) . ' OFF';
                                            echo '<span class="discount-badge">' . $discountText . '</span>';
                                        } elseif ($item['discount_active'] === null && $item['discount_percent'] > 0) {
                                            $discountText = $item['discount_type'] === 'percentage' ? 
                                                number_format($item['discount_percent'], 0) . '% OFF' : 
                                                'TK ' . number_format($item['discount_percent'], 2) . ' OFF';
                                            echo '<span class="discount-badge">' . $discountText . '</span>';
                                        }
                                        ?>
                                    <?php else: ?>
                                        <span class="menu-price">Tk<?php echo number_format($item['price'], 2); ?></span>
                                    <?php endif; ?>
                                    <span class="badge bg-secondary"><?php echo htmlspecialchars($item['category_name']); ?></span>
                                </div>
                                <div class="d-flex gap-2">
                                    <button class="btn btn-outline-primary flex-fill" onclick="addToCart(<?php echo $item['id']; ?>)">
                                        <i class="fas fa-shopping-cart me-2"></i>Add to Cart
                                    </button>
                                    <button class="btn btn-outline-secondary" onclick="viewItem(<?php echo $item['id']; ?>)">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                    <?php if (isset($_SESSION['logged_in']) && $_SESSION['logged_in']): ?>
                                    <button class="btn <?php echo in_array($item['id'], $userFavorites) ? 'btn-danger' : 'btn-outline-danger'; ?>" 
                                            onclick="toggleFavorite(<?php echo $item['id']; ?>)" 
                                            title="<?php echo in_array($item['id'], $userFavorites) ? 'Remove from favorites' : 'Add to favorites'; ?>">
                                        <i class="fas fa-heart"></i>
                                    </button>
                                    <?php else: ?>
                                    <button class="btn btn-outline-danger" onclick="window.location.href='login.php'" title="Login to add to favorites">
                                        <i class="fas fa-heart"></i>
                                    </button>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- Cart Modal -->
    <div class="modal fade" id="cartModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-shopping-cart me-2"></i>Your Cart
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <!-- Cart items will be dynamically loaded here -->
                    <div class="text-center">
                        <div class="spinner"></div>
                        <p class="mt-3">Loading cart...</p>
                    </div>
                </div>
                <div class="modal-footer">
                    <div class="d-flex justify-content-between w-100 align-items-center">
                        <h5 class="mb-0">Total: Tk0.00</h5>
                        <div>
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Continue Shopping</button>
                            <a href="checkout.php" class="btn btn-primary">Checkout</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer class="bg-dark text-white py-4">
        <div class="container">
            <div class="row">
                <div class="col-md-6">
                    <h5><i class="fas fa-utensils me-2"></i>Smart Bites</h5>
                    <p class="text-muted">Delicious food delivered to your doorstep.</p>
                </div>
                <div class="col-md-6 text-md-end">
                    <p class="text-muted">&copy; 2024 Smart Bites. All rights reserved.</p>
                </div>
            </div>
        </div>
    </footer>

    <!-- Item Details Modal -->
    <div class="modal fade" id="itemDetailsModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-body p-0">
                    <button type="button" class="btn-close position-absolute end-0 top-0 m-3 bg-white" data-bs-dismiss="modal"></button>
                    <img id="modalItemImage" src="" alt="" class="w-100 modal-img">
                    <div class="item-details">
                        <div class="d-flex justify-content-between align-items-start mb-4">
                            <div>
                                <h3 id="modalItemName" class="mb-2"></h3>
                                <span id="modalItemCategory" class="badge bg-secondary"></span>
                            </div>
                            <div class="price-tag">
                                Tk<span id="modalItemPrice"></span>
                            </div>
                        </div>
                        <p id="modalItemDescription" class="text-muted mb-4"></p>
                        <div class="d-grid">
                            <button onclick="addToCart(menuItems.find(item => item.id === currentItemId).id)" class="btn btn-primary btn-lg">
                                <i class="fas fa-shopping-cart me-2"></i>Add to Cart
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Function to toggle favorite status
        function toggleFavorite(itemId) {
            if (!itemId) {
                showNotification('Invalid item ID', 'danger');
                return;
            }
            
            const menuItem = menuItems.find(item => item.id === itemId);
            if (!menuItem) {
                showNotification('Menu item not found', 'danger');
                return;
            }

            // Get the button that was clicked
            const btn = event.target.closest('button');
            const icon = btn.querySelector('i');

            // Disable button while processing
            btn.disabled = true;

            fetch('php/api/favorites.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `action=toggle&item_id=${itemId}`
            })
            .then(response => {
                if (!response.ok) {
                    throw new Error(`HTTP error! status: ${response.status}`);
                }
                return response.json();
            })
            .then(data => {
                if (data.success) {
                    showNotification(data.message, 'success');
                    if (data.isFavorite) {
                        btn.classList.remove('btn-outline-danger');
                        btn.classList.add('btn-danger');
                        icon.classList.add('fas');
                        icon.classList.remove('far');
                    } else {
                        btn.classList.add('btn-outline-danger');
                        btn.classList.remove('btn-danger');
                        icon.classList.remove('fas');
                        icon.classList.add('far');
                    }
                } else {
                    showNotification(data.message || 'Error toggling favorite status', 'danger');
                    console.error('Favorite toggle error:', data);
                }
            })
            .catch(error => {
                console.error('Favorite toggle error:', error);
                showNotification('Error toggling favorite status: ' + error.message, 'danger');
            })
            .finally(() => {
                btn.disabled = false;
            });
        }

        // Store menu items in JavaScript
        const menuItems = <?php echo json_encode($menuItems); ?>;
        let currentItemId = null;

        // Function to refresh cart modal content
        function refreshCartModal() {
            const modalBody = document.querySelector('#cartModal .modal-body');
            const modalFooter = document.querySelector('#cartModal .modal-footer');
            
            fetch('php/api/cart.php?action=get_cart')
                .then(response => response.json())
                .then(data => {
                    if (data.cart && data.cart.length > 0) {
                        let cartHtml = '';
                        data.cart.forEach(item => {
                            cartHtml += `
                                <div class="cart-item">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <h6 class="mb-1">${item.name}</h6>
                                            <div class="text-muted">Tk${parseFloat(item.price).toFixed(2)} x ${item.quantity}</div>
                                            <div class="text-primary fw-bold mt-1">
                                                Total: Tk${(parseFloat(item.price) * item.quantity).toFixed(2)}
                                            </div>
                                        </div>
                                        <div class="d-flex align-items-center gap-2">
                                            <button onclick="updateCart(${item.id}, ${item.quantity - 1})" 
                                                    class="btn btn-quantity btn-outline-secondary">
                                                <i class="fas fa-minus"></i>
                                            </button>
                                            <span class="fw-bold mx-2">${item.quantity}</span>
                                            <button onclick="updateCart(${item.id}, ${item.quantity + 1})" 
                                                    class="btn btn-quantity btn-outline-secondary">
                                                <i class="fas fa-plus"></i>
                                            </button>
                                            <button onclick="removeFromCart(${item.id})" 
                                                    class="btn btn-quantity btn-outline-danger ms-2">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            `;
                        });
                        modalBody.innerHTML = cartHtml;
                        
                        modalFooter.innerHTML = `
                            <div class="d-flex justify-content-between w-100 align-items-center">
                                <h5 class="mb-0">Total: Tk${parseFloat(data.total).toFixed(2)}</h5>
                                <div>
                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Continue Shopping</button>
                                    <a href="checkout.php" class="btn btn-primary">Checkout</a>
                                </div>
                            </div>
                        `;
                    } else {
                        modalBody.innerHTML = '<p class="text-muted text-center">Your cart is empty</p>';
                        modalFooter.innerHTML = `
                            <div class="d-flex justify-content-between w-100 align-items-center">
                                <h5 class="mb-0">Total: Tk0.00</h5>
                                <div>
                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Continue Shopping</button>
                                </div>
                            </div>
                        `;
                    }
                })
                .catch(error => {
                    modalBody.innerHTML = '<p class="text-danger text-center">Error loading cart</p>';
                });
        }

        // Function to show toast notification
        function showNotification(message, type = 'success') {
            const toast = document.createElement('div');
            toast.className = `toast align-items-center text-white bg-${type} border-0 position-fixed bottom-0 end-0 m-3`;
            toast.setAttribute('role', 'alert');
            toast.innerHTML = `
                <div class="d-flex">
                    <div class="toast-body">${message}</div>
                    <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
                </div>
            `;
            document.body.appendChild(toast);
            const bsToast = new bootstrap.Toast(toast);
            bsToast.show();
            toast.addEventListener('hidden.bs.toast', () => toast.remove());
        }

        // Function to update cart display and refresh modal
        function updateCartDisplay(cartCount, cartTotal) {
            // Update cart badge
            const cartBadge = document.querySelector('.cart-badge');
            if (cartCount > 0) {
                if (!cartBadge) {
                    const newBadge = document.createElement('span');
                    newBadge.className = 'cart-badge';
                    document.querySelector('.fa-shopping-cart').parentElement.appendChild(newBadge);
                }
                document.querySelector('.cart-badge').textContent = cartCount;
            } else if (cartBadge) {
                cartBadge.remove();
            }

            // Refresh cart modal if it's open
            const cartModal = document.getElementById('cartModal');
            if (cartModal.classList.contains('show')) {
                refreshCartModal();
            }
        }

        // Add event listener for cart modal opening
        document.getElementById('cartModal').addEventListener('show.bs.modal', function () {
            refreshCartModal();
        });

        // Function to add item to cart
        function addToCart(itemId) {
            fetch('php/api/cart.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `action=add&item_id=${itemId}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showNotification(data.message);
                    updateCartDisplay(data.cartCount, data.cartTotal);
                    // Refresh cart modal content if it's open
                    if (document.querySelector('#cartModal.show')) {
                        location.reload();
                    }
                } else {
                    showNotification(data.message, 'danger');
                }
            })
            .catch(error => {
                showNotification('Error adding item to cart', 'danger');
            });
        }

        // Function to update cart quantity
        function updateCart(itemId, quantity) {
            fetch('php/api/cart.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `action=update&item_id=${itemId}&quantity=${quantity}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    updateCartDisplay(data.cartCount, data.cartTotal);
                    location.reload(); // Refresh to update cart modal
                } else {
                    showNotification(data.message, 'danger');
                }
            })
            .catch(error => {
                showNotification('Error updating cart', 'danger');
            });
        }

        // Function to remove item from cart
        function removeFromCart(itemId) {
            fetch('php/api/cart.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `action=remove&item_id=${itemId}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    updateCartDisplay(data.cartCount, data.cartTotal);
                    location.reload(); // Refresh to update cart modal
                } else {
                    showNotification(data.message, 'danger');
                }
            })
            .catch(error => {
                showNotification('Error removing item from cart', 'danger');
            });
        }

        function viewItem(itemId) {
            const item = menuItems.find(item => item.id === itemId);
            if (!item) return;

            currentItemId = itemId;

            // Update modal content
            document.getElementById('modalItemName').textContent = item.name;
            document.getElementById('modalItemDescription').textContent = item.description;
            document.getElementById('modalItemPrice').textContent = parseFloat(item.price).toFixed(2);
            document.getElementById('modalItemCategory').textContent = item.category_name;
            
            // Update image source
            let imageSrc = 'assets/images/';
            if (item.image) {
                imageSrc += item.image;
            } else {
                const safeName = item.name.replace(/[^A-Za-z0-9 _\.-]/g, '');
                imageSrc += `${safeName}.jpeg`;
            }

            const modalImg = document.getElementById('modalItemImage');
            modalImg.src = imageSrc;
            modalImg.alt = item.name;
            modalImg.onerror = function() {
                this.src = 'assets/images/logo.jpeg';
            };

            // Show modal
            new bootstrap.Modal(document.getElementById('itemDetailsModal')).show();
        }
    </script>
</body>
</html> 