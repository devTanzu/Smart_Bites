<?php

// Database configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'smart_bites');

// Create database connection
function getDBConnection() {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        } catch(PDOException $e) {
            die("Connection failed: " . $e->getMessage());
        }
    }
    return $pdo;
}

// Initialize database tables
function initializeDatabase() {
    try {
        $pdo = new PDO("mysql:host=" . DB_HOST, DB_USER, DB_PASS);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        // Create database if not exists
        $pdo->exec("CREATE DATABASE IF NOT EXISTS " . DB_NAME);
        $pdo->exec("USE " . DB_NAME);
        
        // Clean up any pre-existing duplicate seed data before adding constraints
        // Categories: keep lowest id per name
        try {
            $pdo->exec("DELETE c1 FROM categories c1 INNER JOIN categories c2 ON c1.name = c2.name AND c1.id > c2.id");
        } catch (Exception $e) {
            // ignore
        }
        // Menu items: keep lowest id per (name, category_id)
        try {
            $pdo->exec("DELETE mi1 FROM menu_items mi1 INNER JOIN menu_items mi2 ON mi1.name = mi2.name AND IFNULL(mi1.category_id, 0) = IFNULL(mi2.category_id, 0) AND mi1.id > mi2.id");
        } catch (Exception $e) {
            // ignore
        }
        
        // Create users table (supports role and remember token for admin login)
        $pdo->exec("CREATE TABLE IF NOT EXISTS users (
            id INT AUTO_INCREMENT PRIMARY KEY,
            first_name VARCHAR(50) NOT NULL,
            last_name VARCHAR(50) NOT NULL,
            email VARCHAR(100) UNIQUE NOT NULL,
            password VARCHAR(255) NOT NULL,
            phone VARCHAR(20),
            address TEXT,
            role VARCHAR(30) DEFAULT 'customer',
            remember_token VARCHAR(255) NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        )");
        
        // Create categories table
        $pdo->exec("CREATE TABLE IF NOT EXISTS categories (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(50) NOT NULL,
            description TEXT,
            image VARCHAR(255),
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY idx_categories_name (name)
        )");
        
        // Create menu_items table
        $pdo->exec("CREATE TABLE IF NOT EXISTS menu_items (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(100) NOT NULL,
            description TEXT,
            price DECIMAL(10,2) NOT NULL,
            category_id INT,
            image VARCHAR(255),
            is_popular BOOLEAN DEFAULT FALSE,
            is_available BOOLEAN DEFAULT TRUE,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (category_id) REFERENCES categories(id),
            UNIQUE KEY idx_menu_items_name_category (name, category_id)
        )");
        
        // Backfill unique indexes for existing installations (ignore if they already exist)
        try {
            $pdo->exec("ALTER TABLE categories ADD UNIQUE KEY idx_categories_name (name)");
        } catch (Exception $e) {
            // ignore
        }
        try {
            $pdo->exec("ALTER TABLE menu_items ADD UNIQUE KEY idx_menu_items_name_category (name, category_id)");
        } catch (Exception $e) {
            // ignore
        }
        
        // Create orders table
        $pdo->exec("CREATE TABLE IF NOT EXISTS orders (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT,
            total_amount DECIMAL(10,2) NOT NULL,
            subtotal DECIMAL(10,2) DEFAULT 0.00,
            tax DECIMAL(10,2) DEFAULT 0.00,
            delivery_fee DECIMAL(10,2) DEFAULT 0.00,
            discount DECIMAL(10,2) DEFAULT 0.00,
            delivery_address TEXT NOT NULL,
            delivery_phone VARCHAR(20) NOT NULL,
            status ENUM('pending', 'preparing', 'ready', 'delivered', 'cancelled', 'confirmed') DEFAULT 'pending',
            payment_status ENUM('pending', 'paid', 'failed') DEFAULT 'pending',
            payment_method VARCHAR(50),
            notes TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id)
        )");
        
        // Create order_items table
        $pdo->exec("CREATE TABLE IF NOT EXISTS order_items (
            id INT AUTO_INCREMENT PRIMARY KEY,
            order_id INT,
            menu_item_id INT,
            quantity INT NOT NULL,
            price DECIMAL(10,2) NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (order_id) REFERENCES orders(id),
            FOREIGN KEY (menu_item_id) REFERENCES menu_items(id)
        )");
        
        // Create restaurants table
        $pdo->exec("CREATE TABLE IF NOT EXISTS restaurants (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(100) NOT NULL,
            description TEXT,
            address TEXT NOT NULL,
            phone VARCHAR(20),
            email VARCHAR(100),
            opening_hours TEXT,
            rating DECIMAL(3,2) DEFAULT 0,
            image VARCHAR(255),
            is_active BOOLEAN DEFAULT TRUE,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )");
        
        // Ensure default admin exists with fixed credentials
        $adminEmail = 'jannatulferdues2022@gmail.com';
        $adminFirst = 'Jannatul Ferdues';
        $adminLast = 'Kely';
        $adminHash = '$2y$10$dK4Kk5X1E3Nr0qRyVTkbceaCJj/m.QK47qOCgJtT7JI8TSrB0QZBK'; // password: Kely@2022

        $stmt = $pdo->prepare("INSERT INTO users (first_name, last_name, email, password, role)
                               VALUES (:first_name, :last_name, :email, :password, 'super_admin')
                               ON DUPLICATE KEY UPDATE first_name = VALUES(first_name), last_name = VALUES(last_name), password = VALUES(password), role = 'super_admin'");
        $stmt->execute([
            ':first_name' => $adminFirst,
            ':last_name' => $adminLast,
            ':email' => $adminEmail,
            ':password' => $adminHash,
        ]);
       

        // Ensure default restaurant admin exists with fixed credentials
        $restAdminEmail = 'tanz.akter@gmail.com';
        $restAdminFirst = 'Tanjina';
        $restAdminLast = 'Akter';
        $restAdminPassword = 'Tanjina@11';
        $restAdminHash = password_hash($restAdminPassword, PASSWORD_DEFAULT); // generate hash

        $stmt = $pdo->prepare("INSERT INTO users (first_name, last_name, email, password, role)
                               VALUES (:first_name, :last_name, :email, :password, 'restaurant_admin')
                               ON DUPLICATE KEY UPDATE first_name = VALUES(first_name), last_name = VALUES(last_name), password = VALUES(password), role = 'restaurant_admin'");
        $stmt->execute([
            ':first_name' => $restAdminFirst,
            ':last_name' => $restAdminLast,
            ':email' => $restAdminEmail,
            ':password' => $restAdminHash,
        ]);

        // Insert sample data
        insertSampleData($pdo);
        
        return true;
    } catch(PDOException $e) {
        die("Database initialization failed: " . $e->getMessage());
    }
}

// Lightweight maintenance to prevent duplicate rows on every request
function maintainDatabaseConstraints() {
    try {
        $pdo = getDBConnection();
        
        // Remove duplicate categories by name
        try {
            $pdo->exec("DELETE c1 FROM categories c1 INNER JOIN categories c2 ON c1.name = c2.name AND c1.id > c2.id");
        } catch (Exception $e) {}
        
        // Remove duplicate menu_items by (name, category_id)
        try {
            $pdo->exec("DELETE mi1 FROM menu_items mi1 INNER JOIN menu_items mi2 ON mi1.name = mi2.name AND IFNULL(mi1.category_id, 0) = IFNULL(mi2.category_id, 0) AND mi1.id > mi2.id");
        } catch (Exception $e) {}
        
        // Ensure unique indexes exist (ignore errors if already present)
        try { $pdo->exec("ALTER TABLE categories ADD UNIQUE KEY idx_categories_name (name)"); } catch (Exception $e) {}
        try { $pdo->exec("ALTER TABLE menu_items ADD UNIQUE KEY idx_menu_items_name_category (name, category_id)"); } catch (Exception $e) {}
    } catch (Exception $e) {
        // ignore maintenance errors
    }
}

// Insert sample data
function insertSampleData($pdo) {
    // Insert categories
    $categories = [
        ['name' => 'Pizza', 'description' => 'Delicious Italian pizzas'],
        ['name' => 'Burgers', 'description' => 'Juicy burgers and sandwiches'],
        ['name' => 'Pasta', 'description' => 'Italian pasta dishes'],
        ['name' => 'Salads', 'description' => 'Fresh and healthy salads'],
        ['name' => 'Desserts', 'description' => 'Sweet treats and desserts'],
        ['name' => 'Drinks', 'description' => 'Refreshing beverages']
    ];
    
    $stmt = $pdo->prepare("INSERT INTO categories (name, description) VALUES (?, ?) 
                           ON DUPLICATE KEY UPDATE description = VALUES(description)");
    foreach ($categories as $category) {
        $stmt->execute([$category['name'], $category['description']]);
    }
    
    // Insert menu items
    $menuItems = [
        ['name' => 'Margherita Pizza', 'description' => 'Classic tomato sauce with mozzarella cheese and fresh basil', 'price' => 12.99, 'category_id' => 1, 'is_popular' => true],
        ['name' => 'Pepperoni Pizza', 'description' => 'Spicy pepperoni with melted cheese and tomato sauce', 'price' => 14.99, 'category_id' => 1, 'is_popular' => true],
        ['name' => 'Chicken Burger', 'description' => 'Grilled chicken breast with lettuce, tomato, and special sauce', 'price' => 8.99, 'category_id' => 2, 'is_popular' => true],
        ['name' => 'Beef Burger', 'description' => 'Juicy beef patty with cheese, bacon, and fresh vegetables', 'price' => 9.99, 'category_id' => 2, 'is_popular' => false],
        ['name' => 'Caesar Salad', 'description' => 'Fresh romaine lettuce with caesar dressing and parmesan', 'price' => 6.99, 'category_id' => 4, 'is_popular' => true],
        ['name' => 'Greek Salad', 'description' => 'Mixed greens with feta cheese, olives, and olive oil', 'price' => 7.99, 'category_id' => 4, 'is_popular' => false],
        ['name' => 'Pasta Carbonara', 'description' => 'Creamy pasta with bacon, eggs, and parmesan cheese', 'price' => 11.99, 'category_id' => 3, 'image' => 'assets/images/Pasta Carbonara.jpeg', 'is_popular' => true],
        ['name' => 'Spaghetti Bolognese', 'description' => 'Classic spaghetti with rich meat sauce and herbs', 'price' => 10.99, 'category_id' => 3, 'is_popular' => false],
        ['name' => 'Chocolate Cake', 'description' => 'Rich chocolate cake with chocolate ganache', 'price' => 4.99, 'category_id' => 5, 'is_popular' => false],
        ['name' => 'Tiramisu', 'description' => 'Italian dessert with coffee-soaked ladyfingers', 'price' => 5.99, 'category_id' => 5, 'is_popular' => true],
        ['name' => 'Fresh Orange Juice', 'description' => 'Freshly squeezed orange juice', 'price' => 3.99, 'category_id' => 6, 'is_popular' => false],
        ['name' => 'Iced Coffee', 'description' => 'Cold brewed coffee with cream and sugar', 'price' => 4.99, 'category_id' => 6, 'is_popular' => true]
    ];
    
    $stmt = $pdo->prepare("INSERT INTO menu_items (name, description, price, category_id, image, is_popular) 
                           VALUES (?, ?, ?, ?, ?, ?) 
                           ON DUPLICATE KEY UPDATE description = VALUES(description), price = VALUES(price), image = VALUES(image), is_popular = VALUES(is_popular)");
    foreach ($menuItems as $item) {
        $imagePath = isset($item['image']) ? $item['image'] : NULL;
        $stmt->execute([$item['name'], $item['description'], $item['price'], $item['category_id'], $imagePath, $item['is_popular']]);
    }
    
    // Insert sample restaurant
    $stmt = $pdo->prepare("INSERT IGNORE INTO restaurants (name, description, address, phone, email, opening_hours, rating) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([
        'Smart Bites Restaurant',
        'Your favorite food delivery restaurant',
        '123 Food Street, Cuisine City, CC 12345',
        '+1 (555) 123-4567',
        'info@smartbites.com',
        'Mon-Sun: 8:00 AM - 10:00 PM',
        4.5
    ]);
}

// Initialize database on first run (only when necessary)
// Avoid relying solely on session to decide initialization because sessions can be cleared on logout
// Instead, check whether key tables exist or have any rows. If not, run initialization.
try {
    $pdo_check = getDBConnection();
    // Check if categories table exists and has rows
    $checkStmt = $pdo_check->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = '" . DB_NAME . "' AND table_name = 'categories'");
    $tableExists = (bool) $checkStmt->fetchColumn();

    $needsInit = false;
    if (!$tableExists) {
        $needsInit = true;
    } else {
        // If table exists but is empty, also initialize (to insert sample data)
        $countStmt = $pdo_check->query("SELECT COUNT(*) FROM categories");
        $catCount = (int) $countStmt->fetchColumn();
        if ($catCount === 0) {
            $needsInit = true;
        }
    }

    if ($needsInit) {
        initializeDatabase();
        // mark in session that initialization has been attempted to avoid repeated attempts in same session
        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }
        $_SESSION['db_initialized'] = true;
    }
} catch (Exception $e) {
    // If checking fails (e.g., DB not reachable), fall back to attempting initialization once
    if (session_status() === PHP_SESSION_NONE) {
        @session_start();
    }
    if (!isset($_SESSION['db_initialized'])) {
        initializeDatabase();
        $_SESSION['db_initialized'] = true;
    }
}

// Always run lightweight maintenance to keep data unique and clean
maintainDatabaseConstraints();
?>