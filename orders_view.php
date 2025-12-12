<?php
session_start();
require_once 'php/config.php';

if (!isset($_SESSION['logged_in']) || !$_SESSION['logged_in']) {
    header('Location: login.html');
    exit;
}

$userId = $_SESSION['user_id'] ?? null;
$orderId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$orderId || !$userId) {
    header('Location: orders.php');
    exit;
}

// Handle inline review submission from order view
$reviewSuccess = false;
$reviewMessage = '';
try {
    $pdo = getDBConnection();
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submitReview'])) {
        // Sanitize and validate
        $rating = isset($_POST['rating']) ? (int)$_POST['rating'] : 0;
        $title = trim($_POST['title'] ?? '');
        $reviewText = trim($_POST['reviewText'] ?? '');
        $reviewTypes = $_POST['reviewType'] ?? ['restaurant'];
        $reviewType = is_array($reviewTypes) ? implode(',', $reviewTypes) : $reviewTypes;

        if ($rating < 1 || $rating > 5) {
            $reviewMessage = 'Please provide a valid rating (1-5 stars).';
        } elseif ($title === '') {
            $reviewMessage = 'Please provide a review title.';
        } elseif ($reviewText === '') {
            $reviewMessage = 'Please provide review details.';
        } else {
            // Ensure order belongs to user and is delivered
            $checkStmt = $pdo->prepare("SELECT id, status FROM orders WHERE id = ? AND user_id = ?");
            $checkStmt->execute([$orderId, $userId]);
            $ord = $checkStmt->fetch(PDO::FETCH_ASSOC);
            if (!$ord) {
                $reviewMessage = 'Order not found or access denied.';
            } elseif ($ord['status'] !== 'delivered') {
                $reviewMessage = 'You can only review delivered orders.';
            } else {
                // Check if review already exists for this order by this user
                $existsStmt = $pdo->prepare("SELECT id FROM reviews WHERE order_id = ? AND user_id = ?");
                $existsStmt->execute([$orderId, $userId]);
                if ($existsStmt->fetch()) {
                    $reviewMessage = 'You have already reviewed this order.';
                } else {
                    $ins = $pdo->prepare("INSERT INTO reviews (user_id, order_id, rating, title, review_text, review_type, status, created_at) VALUES (?, ?, ?, ?, ?, ?, 'approved', CURRENT_TIMESTAMP)");
                    $res = $ins->execute([$userId, $orderId, $rating, $title, $reviewText, $reviewType]);
                    if ($res) {
                        $reviewSuccess = true;
                        $reviewMessage = 'Thank you — your review has been submitted.';
                        // reload to avoid double POST
                        header('Location: orders_view.php?id=' . $orderId . '&review_ok=1');
                        exit;
                    } else {
                        $reviewMessage = 'Failed to submit review. Please try again.';
                    }
                }
            }
        }
    }
} catch (Exception $e) {
    $reviewMessage = 'An error occurred: ' . $e->getMessage();
}

$order = null;
$items = [];
try {
    $pdo = getDBConnection();
    $stmt = $pdo->prepare("SELECT * FROM orders WHERE id = ? AND user_id = ?");
    $stmt->execute([$orderId, $userId]);
    $order = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($order) {
        $stmt = $pdo->prepare("\n            SELECT oi.*, mi.name, mi.description\n            FROM order_items oi\n            LEFT JOIN menu_items mi ON oi.menu_item_id = mi.id\n            WHERE oi.order_id = ?\n        ");
        $stmt->execute([$orderId]);
        $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
} catch (Exception $e) {
    $order = null;
}

if (!$order) {
    header('Location: orders.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order #<?php echo (int)$order['id']; ?> - Smart Bites</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
</head>
<body class="bg-light">
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <i class="fas fa-utensils me-2"></i>Smart Bites
            </a>
            <div class="navbar-nav ms-auto">
                <a class="nav-link" href="orders.php">Back to Orders</a>
            </div>
        </div>
    </nav>

    <div class="container py-5">
        <div class="row mb-4">
            <div class="col-12">
                <h1 class="mb-0">Order #SB<?php echo (int)$order['id']; ?></h1>
                <p class="text-muted mb-0">Placed on <?php echo htmlspecialchars(date('M j, Y g:i A', strtotime($order['created_at']))); ?></p>
            </div>
        </div>

        <div class="row g-4">
            <div class="col-lg-8">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white">
                        <strong>Items</strong>
                    </div>
                    <div class="card-body">
                        <?php foreach ($items as $it): ?>
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <div>
                                <div class="fw-semibold"><?php echo htmlspecialchars($it['name']); ?></div>
                                <div class="text-muted small"><?php echo htmlspecialchars($it['description']); ?></div>
                            </div>
                            <div class="text-end">
                                <div class="text-muted">x<?php echo (int)$it['quantity']; ?></div>
                                <div>Tk<?php echo number_format($it['price'], 2); ?></div>
                            </div>
                        </div>
                        <hr>
                        <?php endforeach; ?>
                        <div class="d-flex justify-content-between">
                            <strong>Total</strong>
                            <strong>Tk<?php echo number_format($order['total_amount'], 2); ?></strong>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white">
                        <strong>Status</strong>
                    </div>
                    <div class="card-body">
                        <p class="mb-2"><strong>Order status:</strong> <span class="badge bg-secondary"><?php echo htmlspecialchars($order['status']); ?></span></p>
                        <p class="mb-2"><strong>Payment status:</strong> <span class="badge bg-<?php echo $order['payment_status'] === 'paid' ? 'success' : ($order['payment_status'] === 'failed' ? 'danger' : 'warning'); ?>"><?php echo htmlspecialchars($order['payment_status']); ?></span></p>
                        <p class="mb-2"><strong>Delivery address:</strong><br><?php echo nl2br(htmlspecialchars($order['delivery_address'])); ?></p>
                        <p class="mb-0"><strong>Phone:</strong> <?php echo htmlspecialchars($order['delivery_phone']); ?></p>
                        
                        <!-- Inline review form (show only when delivered and not yet reviewed) -->
                        <?php
                        // Check if order is delivered and whether user already reviewed this order
                        $canReview = false;
                        $existingReview = null;
                        if ($order['status'] === 'delivered') {
                            $rvStmt = $pdo->prepare("SELECT * FROM reviews WHERE order_id = ? AND user_id = ? LIMIT 1");
                            $rvStmt->execute([$orderId, $userId]);
                            $existingReview = $rvStmt->fetch(PDO::FETCH_ASSOC);
                            if (!$existingReview) {
                                $canReview = true;
                            }
                        }

                        if ($canReview):
                        ?>
                            <hr>
                            <?php if (!empty($_GET['review_ok'])): ?>
                                <div class="alert alert-success">Thank you — your review has been submitted.</div>
                            <?php endif; ?>
                            <?php if ($reviewMessage && !$reviewSuccess): ?>
                                <div class="alert alert-danger"><?php echo htmlspecialchars($reviewMessage); ?></div>
                            <?php endif; ?>

                            <div id="review"></div>
                            <form id="orderReviewForm" method="post" action="orders_view.php?id=<?php echo $orderId; ?>">
                                <h6 class="mt-3">Leave a review for this order</h6>

                                <div class="mb-2">
                                    <label class="form-label">Rating</label>
                                    <div class="rating-input">
                                        <i class="fas fa-star fa-2x text-muted" data-rating="1"></i>
                                        <i class="fas fa-star fa-2x text-muted" data-rating="2"></i>
                                        <i class="fas fa-star fa-2x text-muted" data-rating="3"></i>
                                        <i class="fas fa-star fa-2x text-muted" data-rating="4"></i>
                                        <i class="fas fa-star fa-2x text-muted" data-rating="5"></i>
                                    </div>
                                    <input type="hidden" id="selectedRating" name="rating" value="0">
                                </div>

                                <div class="mb-2">
                                    <label for="reviewTitle" class="form-label">Title</label>
                                    <input type="text" name="title" id="reviewTitle" class="form-control" required>
                                </div>

                                <div class="mb-2">
                                    <label for="reviewText" class="form-label">Review</label>
                                    <textarea name="reviewText" id="reviewText" class="form-control" rows="3" required></textarea>
                                </div>

                                <div class="mb-2">
                                    <label class="form-label">Review Type</label>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="reviewType[]" id="restaurantReview" value="restaurant" checked>
                                        <label class="form-check-label" for="restaurantReview">Restaurant</label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="reviewType[]" id="foodReview" value="food">
                                        <label class="form-check-label" for="foodReview">Food</label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="reviewType[]" id="deliveryReview" value="delivery">
                                        <label class="form-check-label" for="deliveryReview">Delivery</label>
                                    </div>
                                </div>

                                <input type="hidden" name="submitReview" value="1">
                                <div class="d-grid">
                                    <button type="button" class="btn btn-primary" id="submitOrderReview">Submit Review</button>
                                </div>
                            </form>
                        <?php endif; ?>
                            <?php if (!$canReview && $existingReview): ?>
                                <hr>
                                <h6 class="mt-3">Your review for this order</h6>
                                <p class="mb-1"><strong>Rating:</strong>
                                    <?php for ($i=1;$i<=5;$i++): ?>
                                        <i class="fas fa-star <?php echo $i <= (int)$existingReview['rating'] ? 'text-warning' : 'text-muted'; ?>"></i>
                                    <?php endfor; ?>
                                    &nbsp;<small>(<?php echo (int)$existingReview['rating']; ?>/5)</small>
                                </p>
                                <p class="mb-1"><strong><?php echo htmlspecialchars($existingReview['title']); ?></strong></p>
                                <p class="text-muted small mb-2"><?php echo nl2br(htmlspecialchars($existingReview['review_text'])); ?></p>
                                <p class="text-muted"><small>Submitted on <?php echo htmlspecialchars(date('M j, Y g:i A', strtotime($existingReview['created_at']))); ?></small></p>
                            <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Star rating UI for inline reviews
        (function() {
            function setupRatingInput(containerSelector) {
                const container = document.querySelector(containerSelector || 'body');
                if (!container) return;
                const stars = container.querySelectorAll('.rating-input i');
                const ratingInput = container.querySelector('#selectedRating');
                if (!stars || !ratingInput) return;

                stars.forEach(star => {
                    star.addEventListener('mouseenter', function() {
                        const rating = this.getAttribute('data-rating');
                        highlightStars(container, rating);
                    });
                    star.addEventListener('click', function() {
                        const rating = this.getAttribute('data-rating');
                        ratingInput.value = rating;
                        highlightStars(container, rating);
                    });
                });

                const host = container.querySelector('.rating-input');
                if (host) host.addEventListener('mouseleave', function() {
                    const currentRating = ratingInput.value;
                    highlightStars(container, currentRating);
                });
            }

            function highlightStars(container, rating) {
                const stars = container.querySelectorAll('.rating-input i');
                stars.forEach((star, index) => {
                    if (index < rating) {
                        star.classList.remove('text-muted');
                        star.classList.add('text-warning');
                    } else {
                        star.classList.remove('text-warning');
                        star.classList.add('text-muted');
                    }
                });
            }

            document.addEventListener('DOMContentLoaded', function() {
                setupRatingInput('#orderReviewForm');

                const submitBtn = document.getElementById('submitOrderReview');
                if (submitBtn) {
                    submitBtn.addEventListener('click', function() {
                        const form = document.getElementById('orderReviewForm');
                        if (!form) return;

                        const rating = document.getElementById('selectedRating').value;
                        if (!rating || rating == 0) {
                            alert('Please select a rating (1-5 stars)');
                            return;
                        }

                        const checkedTypes = form.querySelectorAll('input[name="reviewType[]"]:checked');
                        if (checkedTypes.length === 0) {
                            alert('Please select at least one review type');
                            return;
                        }

                        // Submit form
                        form.submit();
                    });
                }
            });
        })();
    </script>
</body>
</html>


