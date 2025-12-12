<?php
session_start();
require_once 'php/config.php';

// Require login
if (!isset($_SESSION['logged_in']) || !$_SESSION['logged_in']) {
    header('Location: login.html');
    exit;
}

$userId = $_SESSION['user_id'] ?? null;
if (!$userId) {
    header('Location: login.html');
    exit;
}

// Fetch user's orders
$orders = [];
try {
    $pdo = getDBConnection();
    // Also check for any review this user has left for each order (user_review_count, user_rating)
    $stmt = $pdo->prepare("\n        SELECT o.*, COUNT(oi.id) AS item_count, COUNT(r.id) AS user_review_count, MAX(r.rating) AS user_rating\n        FROM orders o\n        LEFT JOIN order_items oi ON o.id = oi.order_id\n        LEFT JOIN reviews r ON r.order_id = o.id AND r.user_id = ?\n        WHERE o.user_id = ?\n        GROUP BY o.id\n        ORDER BY o.created_at DESC\n    ");
    $stmt->execute([$userId, $userId]);
    $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $orders = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Orders - Smart Bites</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
    <style>
        .status-badge { text-transform: capitalize; }
    </style>
    </head>
<body class="bg-light">
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <i class="fas fa-utensils me-2"></i>Smart Bites
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item"><a class="nav-link" href="customer-dashboard.php">Dashboard</a></li>
                    <li class="nav-item"><a class="nav-link" href="menu.php">Menu</a></li>
                    <li class="nav-item"><a class="nav-link active" href="orders.php">My Orders</a></li>
                    <li class="nav-item"><a class="nav-link" href="favorites.php">Favorites</a></li>
                    <li class="nav-item"><a class="nav-link" href="customer-profile-settings.php">Profile</a></li>
                    <li class="nav-item"><a class="nav-link" href="logout.php">Logout</a></li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container py-5">
        <div class="row mb-4">
            <div class="col-12">
                <h1 class="mb-0">Order History</h1>
                <p class="text-muted">View your recent orders and track their status.</p>
            </div>
        </div>

        <?php if (empty($orders)): ?>
        <div class="card border-0 shadow-sm">
            <div class="card-body text-center py-5">
                <i class="fas fa-box-open fa-3x text-muted mb-3"></i>
                <h5 class="text-muted">You have no orders yet.</h5>
                <a href="menu.php" class="btn btn-primary mt-3"><i class="fas fa-utensils me-2"></i>Order Now</a>
            </div>
        </div>
        <?php else: ?>
        <div class="card border-0 shadow-sm">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0 align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>#</th>
                                <th>Date</th>
                                <th>Items</th>
                                <th>Total</th>
                                <th>Status</th>
                                <th>Payment</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($orders as $order): ?>
                            <tr>
                                <td>SB<?php echo htmlspecialchars($order['id']); ?></td>
                                <td><?php echo htmlspecialchars(date('M j, Y g:i A', strtotime($order['created_at']))); ?></td>
                                <td><?php echo (int)$order['item_count']; ?></td>
                                <td>Tk<?php echo number_format($order['total_amount'], 2); ?></td>
                                <td><span class="badge bg-secondary status-badge"><?php echo htmlspecialchars($order['status']); ?></span></td>
                                <td><span class="badge bg-<?php echo $order['payment_status'] === 'paid' ? 'success' : ($order['payment_status'] === 'failed' ? 'danger' : 'warning'); ?> status-badge"><?php echo htmlspecialchars($order['payment_status']); ?></span></td>
                                <td>
                                    <a href="orders_view.php?id=<?php echo (int)$order['id']; ?>" class="btn btn-sm btn-outline-primary me-2">
                                        <i class="fas fa-eye me-1"></i>View
                                    </a>
                                    <?php if ($order['status'] === 'delivered' && (int)$order['user_review_count'] === 0): ?>
                                        <a href="orders_view.php?id=<?php echo (int)$order['id']; ?>#review" class="btn btn-sm btn-outline-success">
                                            <i class="fas fa-star me-1"></i>Write review
                                        </a>
                                    <?php else: ?>
                                        <?php if ((int)$order['user_review_count'] > 0): ?>
                                            <span class="badge bg-success">Reviewed<?php if (!empty($order['user_rating'])): ?> &nbsp;<?php echo (int)$order['user_rating']; ?>/5<?php endif; ?></span>
                                        <?php else: ?>
                                            <span class="text-muted">-</span>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>


