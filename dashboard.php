<?php
session_start();
require_once 'php/config.php';

// Check if user is logged in
if (!isset($_SESSION['logged_in']) || !$_SESSION['logged_in']) {
    header('Location: login.html');
    exit;
}

// Redirect to appropriate dashboard based on role
if (isset($_SESSION['user_role'])) {
    $role = $_SESSION['user_role'];
    if ($role === 'restaurant_admin') {
        header('Location: restaurant-admin.php');
        exit;
    } elseif ($role === 'delivery_person') {
        header('Location: delivery-person-dashboard.php');
        exit;
    } elseif ($role === 'super_admin') {
        header('Location: super-admin-dashboard.php');
        exit;
    } elseif ($role === 'customer') {
        header('Location: customer-dashboard.php');
        exit;
    }
}

// Get user info
$userName = $_SESSION['user_name'] ?? 'User';
$userRole = $_SESSION['user_role'] ?? 'customer';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Smart Bites</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
</head>
<body class="bg-light">
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <i class="fas fa-utensils me-2"></i>Smart Bites
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <div class="navbar-nav">
                    <a class="nav-link active" href="dashboard.php">Dashboard</a>
                    <a class="nav-link" href="menu.php">Menu</a>
                    <a class="nav-link" href="orders.php">Orders</a>
                    <a class="nav-link" href="orders.php">Reviews</a>
                    <a class="nav-link" href="favorites.php">Favorites</a>
                </div>
                <div class="navbar-nav ms-auto">
                    <span class="navbar-text me-3">
                        Welcome, <?php echo htmlspecialchars($userName); ?> (<?php echo ucfirst(str_replace('_', ' ', $userRole)); ?>)
                    </span>
                    <a class="nav-link" href="logout.php">Logout</a>
                </div>
            </div>
        </div>
    </nav>

    <!-- Dashboard Content -->
    <div class="container mt-4">
        <div class="row">
            <div class="col-12">
                <h1 class="mb-4">Dashboard</h1>
                
                <div class="row g-4">
                    <div class="col-md-6 col-lg-3">
                        <div class="card border-0 shadow-sm">
                            <div class="card-body text-center">
                                <i class="fas fa-utensils fa-3x text-primary mb-3"></i>
                                <h5 class="card-title">Order Food</h5>
                                <p class="card-text">Browse our menu and place orders</p>
                                <a href="menu.php" class="btn btn-primary">View Menu</a>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-6 col-lg-3">
                        <div class="card border-0 shadow-sm">
                            <div class="card-body text-center">
                                <i class="fas fa-history fa-3x text-success mb-3"></i>
                                <h5 class="card-title">Order History</h5>
                                <p class="card-text">View your previous orders</p>
                                <a href="orders.php" class="btn btn-success">View History</a>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-6 col-lg-3">
                        <div class="card border-0 shadow-sm">
                            <div class="card-body text-center">
                                <i class="fas fa-heart fa-3x text-danger mb-3"></i>
                                <h5 class="card-title">Favorites</h5>
                                <p class="card-text">Your favorite dishes</p>
                                <a href="favorites.php" class="btn btn-danger">View Favorites</a>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-6 col-lg-3">
                        <div class="card border-0 shadow-sm">
                            <div class="card-body text-center">
                                <i class="fas fa-star fa-3x text-warning mb-3"></i>
                                <h5 class="card-title">Reviews</h5>
                                <p class="card-text">View and write your reviews</p>
                                <a href="orders.php" class="btn btn-warning">My Orders</a>
                            </div>
                        </div>
                    </div>
                </div>
                
                <?php if ($userRole === 'delivery_person'): ?>
                <div class="row mt-4">
                    <div class="col-12">
                        <div class="card border-0 shadow-sm">
                            <div class="card-header bg-primary text-white">
                                <h5 class="mb-0"><i class="fas fa-motorcycle me-2"></i>Delivery Dashboard</h5>
                            </div>
                            <div class="card-body">
                                <p>As a delivery person, you can view and manage delivery assignments here.</p>
                                <a href="delivery-dashboard.php" class="btn btn-primary">Go to Delivery Dashboard</a>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html> 