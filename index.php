<?php
session_start();
require_once 'php/config.php';


$popularItems = [];
$platformSettings = [];
try {
    $pdo = getDBConnection();
    

    // Get popular items with their actual prices from the view
    $stmt = $pdo->prepare("SELECT m.*, c.name as category_name,
                          COALESCE(v.discounted_price, m.price) as final_price
                          FROM menu_items m
                          LEFT JOIN categories c ON m.category_id = c.id
                          LEFT JOIN view_menu_item_prices v ON m.id = v.menu_item_id
                          WHERE m.is_available = 1 AND m.is_popular = 1
                          ORDER BY m.name ASC
                          LIMIT 4");
    $stmt->execute();
    $popularItems = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $stmt = $pdo->query("SELECT * FROM platform_settings LIMIT 1");
    $platformSettings = $stmt->fetch(PDO::FETCH_ASSOC);
    
} catch (Exception $e) {
    // Get sample items from the database with a simpler query that includes category
    try {
        $stmt = $pdo->prepare("SELECT mi.*, c.name as category_name 
                              FROM menu_items mi 
                              LEFT JOIN categories c ON mi.category_id = c.id 
                              WHERE mi.is_popular = 1 
                              LIMIT 4");
        $stmt->execute();
        $popularItems = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Ensure we have all required fields to prevent warnings
        foreach ($popularItems as &$item) {
            $item['price'] = $item['price'] ?? 0;
            $item['final_price'] = $item['price'];
            $item['category_name'] = $item['category_name'] ?? 'Uncategorized';
            $item['description'] = $item['description'] ?? '';
        }
        unset($item); // Break the reference
    } catch (Exception $innerE) {
        $popularItems = [];  // Empty array if both queries fail
    }
}


$contactMessage = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['contact_submit'])) {
    $name = $_POST['name'] ?? '';
    $email = $_POST['email'] ?? '';
    $subject = $_POST['subject'] ?? '';
    $message = $_POST['message'] ?? '';
    
    if (!empty($name) && !empty($email) && !empty($subject) && !empty($message)) {

        $contactMessage = 'Thank you for your message! We\'ll get back to you soon.';
    } else {
        $contactMessage = 'Please fill in all fields.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Smart Bites - Online Food Ordering</title>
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
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link active" href="index.php">Home</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="menu.php">Menu</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#about">About</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#contact">Contact</a>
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
                                    <li><a class="dropdown-item" href="customer-dashboard.php">Dashboard</a></li>
                                    <li><a class="dropdown-item" href="orders.php">My Orders</a></li>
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
                        <li class="nav-item">
                            <a class="nav-link btn btn-success ms-2" href="register.php">Register</a>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>

   
    <section class="hero-section">
        <div class="container">
            <div class="row align-items-center min-vh-100">
                <div class="col-lg-6">
                    <h1 class="display-4 fw-bold text-white mb-4">
                        Delicious Food Delivered to Your Doorstep
                    </h1>
                    <p class="lead text-white mb-4">
                        Order your favorite meals from the best restaurants in town. 
                        Fast delivery, great prices, and amazing taste!
                    </p>
                    <a href="menu.php" class="btn btn-primary btn-lg me-3">
                        <i class="fas fa-shopping-cart me-2"></i>Order Now
                    </a>
                    <a href="#menu" class="btn btn-outline-light btn-lg">
                        <i class="fas fa-utensils me-2"></i>View Menu
                    </a>
                </div>
                <div class="col-lg-6">
                    <img src="assets/images/Margherita Pizza.jpeg" alt="Delicious Food" class="img-fluid rounded">
                </div>
            </div>
        </div>
    </section>

    <!-- Features Section -->
    <section class="py-5 bg-light">
        <div class="container">
            <div class="row text-center mb-5">
                <div class="col-12">
                    <h2 class="display-5 fw-bold">Why Choose Smart Bites?</h2>
                    <p class="lead text-muted">We provide the best food ordering experience</p>
                </div>
            </div>
            <div class="row g-4">
                <div class="col-md-4">
                    <div class="card h-100 border-0 shadow-sm">
                        <div class="card-body text-center p-4">
                            <i class="fas fa-clock fa-3x text-primary mb-3"></i>
                            <h5 class="card-title">Fast Delivery</h5>
                            <p class="card-text">Get your food delivered within 30 minutes or it's free!</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card h-100 border-0 shadow-sm">
                        <div class="card-body text-center p-4">
                            <i class="fas fa-star fa-3x text-warning mb-3"></i>
                            <h5 class="card-title">Quality Food</h5>
                            <p class="card-text">Fresh ingredients and delicious recipes from top chefs.</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card h-100 border-0 shadow-sm">
                        <div class="card-body text-center p-4">
                            <i class="fas fa-mobile-alt fa-3x text-success mb-3"></i>
                            <h5 class="card-title">Easy Ordering</h5>
                            <p class="card-text">Order with just a few clicks from your phone or computer.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Popular Menu Section -->
    <section id="menu" class="py-5">
        <div class="container">
            <div class="row text-center mb-5">
                <div class="col-12">
                    <h2 class="display-5 fw-bold">Popular Menu Items</h2>
                    <p class="lead text-muted">Our most loved dishes</p>
                </div>
            </div>
            <div class="row g-4">
                <?php foreach ($popularItems as $item): ?>
                <div class="col-lg-3 col-md-6">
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
                            <h5 class="card-title"><?php echo htmlspecialchars($item['name']); ?></h5>
                            <p class="card-text text-muted"><?php echo htmlspecialchars($item['description']); ?></p>
                            <div class="mt-auto">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span class="menu-price">tk<?php echo number_format($item['final_price'] ?? $item['price'], 2); ?></span>
                                    <span class="badge bg-secondary"><?php echo htmlspecialchars($item['category_name']); ?></span>
                                </div>
                                <a href="menu.php?add_to_cart=<?php echo $item['id']; ?>" class="btn btn-primary w-100">
                                    <i class="fas fa-shopping-cart me-2"></i>Add to Cart
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <div class="text-center mt-4">
                <a href="menu.php" class="btn btn-primary btn-lg">View Full Menu</a>
            </div>
        </div>
    </section>

    <!-- About Section -->
    <section id="about" class="py-5 bg-light">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-6">
                    <!-- Logo Section -->
                    <div class="text-center mb-4">
                        <img src="assets/images/logo.jpeg" alt="logo" class="img-fluid rounded-circle" style="width: 120px; height: 120px; object-fit: cover; border: 4px solid #007bff; box-shadow: 0 4px 15px rgba(0,123,255,0.3);">
                    </div>
                    <h2 class="display-5 fw-bold mb-4 text-center">About Smart Bites</h2>
                    <p class="lead mb-4">
                        Smart Bites is your premier online food ordering platform, connecting you with the best restaurants in your area. 
                        We believe that great food should be accessible to everyone, anytime, anywhere.
                    </p>
                    <p class="mb-4">
                        Our mission is to provide a seamless ordering experience with fast delivery, 
                        quality food, and excellent customer service. We partner with top-rated restaurants 
                        to bring you a diverse menu of delicious options.
                    </p>
                    <div class="row text-center">
                        <div class="col-4">
                            <h4 class="fw-bold text-primary">1000+</h4>
                            <p class="text-muted">Happy Customers</p>
                        </div>
                        <div class="col-4">
                            <h4 class="fw-bold text-primary">50+</h4>
                            <p class="text-muted">Restaurant Partners</p>
                        </div>
                        <div class="col-4">
                            <h4 class="fw-bold text-primary">30min</h4>
                            <p class="text-muted">Average Delivery</p>
                        </div>
                    </div>
                </div>
                <div class="col-lg-6">
                    <img src="assets/images/About Smart Bites.jpeg" alt="About Smart Bites" class="img-fluid rounded">
                </div>
            </div>
        </div>
    </section>

    <!-- Contact Section -->
    <section id="contact" class="py-5">
        <div class="container">
            <div class="row text-center mb-5">
                <div class="col-12">
                    <h2 class="display-5 fw-bold">Contact Us</h2>
                    <p class="lead text-muted">Get in touch with us</p>
                </div>
            </div>
            <?php if ($contactMessage): ?>
            <div class="alert alert-info alert-dismissible fade show" role="alert">
                <?php echo htmlspecialchars($contactMessage); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php endif; ?>
            <div class="row">
                <div class="col-lg-6">
                    <div class="card border-0 shadow-sm">
                        <div class="card-body p-4">
                            <h5 class="card-title mb-4">Send us a message</h5>
                            <form method="POST" action="#contact">
                                <div class="mb-3">
                                    <input type="text" class="form-control" name="name" placeholder="Your Name" required>
                                </div>
                                <div class="mb-3">
                                    <input type="email" class="form-control" name="email" placeholder="Your Email" required>
                                </div>
                                <div class="mb-3">
                                    <input type="text" class="form-control" name="subject" placeholder="Subject" required>
                                </div>
                                <div class="mb-3">
                                    <textarea class="form-control" name="message" rows="5" placeholder="Your Message" required></textarea>
                                </div>
                                <button type="submit" name="contact_submit" class="btn btn-primary">Send Message</button>
                            </form>
                        </div>
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="card border-0 shadow-sm">
                        <div class="card-body p-4">
                            <h5 class="card-title mb-4">Contact Information</h5>
                            <div class="d-flex mb-3">
                                <i class="fas fa-map-marker-alt fa-2x text-primary me-3"></i>
                                <div>
                                    <h6>Address</h6>
                                    <p class="text-muted"><?php echo htmlspecialchars($platformSettings['platform_address'] ?? '123 Food Street, Cuisine City, CC 12345'); ?></p>
                                </div>
                            </div>
                            <div class="d-flex mb-3">
                                <i class="fas fa-phone fa-2x text-primary me-3"></i>
                                <div>
                                    <h6>Phone</h6>
                                    <p class="text-muted"><?php echo htmlspecialchars($platformSettings['contact_phone'] ?? '+1 (555) 123-4567'); ?></p>
                                </div>
                            </div>
                            <div class="d-flex mb-3">
                                <i class="fas fa-envelope fa-2x text-primary me-3"></i>
                                <div>
                                    <h6>Email</h6>
                                    <p class="text-muted"><?php echo htmlspecialchars($platformSettings['support_email'] ?? 'info@smartbites.com'); ?></p>
                                </div>
                            </div>
                            <div class="d-flex">
                                <i class="fas fa-clock fa-2x text-primary me-3"></i>
                                <div>
                                    <h6>Hours</h6>
                                    <p class="text-muted">Mon-Sun: <?php 
                                        if (!$platformSettings) {
                                            $platformSettings = [
                                                'platform_name' => 'Smart Bites',
                                                'support_email' => 'info@smartbites.com',
                                                'contact_phone' => '+1 (555) 123-4567',
                                                'platform_address' => '123 Food Street, Cuisine City, CC 12345',
                                                'operating_from' => '08:00',
                                                'operating_to' => '22:00'
                                            ];
                                        }
                                        $fromTime = date('g:i A', strtotime($platformSettings['operating_from']));
                                        $toTime = date('g:i A', strtotime($platformSettings['operating_to']));
                                        echo $fromTime . ' - ' . $toTime;
                                    ?></p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
    </section>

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
                    <div class="social-links">
                        <a href="#" class="text-white me-3"><i class="fab fa-facebook"></i></a>
                        <a href="#" class="text-white me-3"><i class="fab fa-twitter"></i></a>
                        <a href="#" class="text-white me-3"><i class="fab fa-instagram"></i></a>
                        <a href="#" class="text-white"><i class="fab fa-linkedin"></i></a>
                    </div>
                </div>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="assets/js/main.js"></script>
</body>
</html> 