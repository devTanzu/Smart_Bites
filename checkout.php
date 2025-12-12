<?php
session_start();
require_once 'php/config.php';

// Require login
if (!isset($_SESSION['logged_in']) || !$_SESSION['logged_in']) {
    header('Location: login.php');
    exit;
}

// Check if cart is empty
if (!isset($_SESSION['cart']) || empty($_SESSION['cart'])) {
    header('Location: menu.php');
    exit;
}

// Get user details
$userId = $_SESSION['user_id'];
$userDetails = [];
try {
    $pdo = getDBConnection();
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $userDetails = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    // Handle error silently
}

// Calculate cart totals
$subtotal = 0;
$cartItems = [];
foreach ($_SESSION['cart'] as $item) {
    $subtotal += $item['price'] * $item['quantity'];
    $cartItems[] = [
        'id' => $item['id'],
        'name' => $item['name'],
        'price' => $item['price'],
        'quantity' => $item['quantity']
    ];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout - Smart Bites</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
</head>
<body class="bg-light">
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand" href="index.php">Smart Bites</a>
            <div class="navbar-nav ms-auto">
                <a class="nav-link" href="menu.php">Back to Menu</a>
            </div>
        </div>
    </nav>

    <!-- Checkout Section -->
    <div class="container mt-4">
        <div class="row">
            <!-- Order Summary -->
            <div class="col-lg-4 mb-4">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0">
                            <i class="fas fa-shopping-cart me-2"></i>Order Summary
                        </h5>
                    </div>
                    <div class="card-body">
                        <div id="order-items">
                            <?php foreach ($cartItems as $item): ?>
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <div class="d-flex align-items-center">
                                    <div>
                                        <h6 class="mb-0"><?php echo htmlspecialchars($item['name']); ?></h6>
                                        <small class="text-muted">Qty: <?php echo $item['quantity']; ?></small>
                                    </div>
                                </div>
                                <span>Tk<?php echo number_format($item['price'] * $item['quantity'], 2); ?></span>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <hr>
                        <div class="d-flex justify-content-between mb-2">
                            <span>Subtotal:</span>
                            <span>Tk<span id="subtotal"><?php echo number_format($subtotal, 2); ?></span></span>
                        </div>
                        
                        <!-- Coupon Section -->
                        <div class="mb-3">
                            <div class="input-group">
                                <input type="text" class="form-control" id="couponCode" placeholder="Coupon Code">
                                <button class="btn btn-outline-primary" type="button" onclick="applyCoupon()">Apply</button>
                            </div>
                            <div id="coupon-message" class="small mt-1"></div>
                        </div>
                        
                        <div class="d-flex justify-content-between mb-2">
                            <span>Delivery Fee:</span>
                            <span>Tk<span id="delivery-fee">2.99</span></span>
                        </div>
                        <div class="d-flex justify-content-between mb-2" id="discount-row" style="display: none !important;">
                            <span>Discount:</span>
                            <span>-Tk<span id="discount">0.00</span></span>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span>Tax:</span>
                            <span>Tk<span id="tax">0.00</span></span>
                        </div>
                        <hr>
                        <div class="d-flex justify-content-between fw-bold">
                            <span>Total:</span>
                            <span>Tk<span id="grand-total">0.00</span></span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Checkout Form -->
            <div class="col-lg-8">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-success text-white">
                        <h5 class="mb-0">
                            <i class="fas fa-credit-card me-2"></i>Complete Your Order
                        </h5>
                    </div>
                    <div class="card-body">
                        <form id="checkout-form" method="post" action="php/api/orders.php">
                            <!-- Delivery Information -->
                            <h6 class="mb-3">
                                <i class="fas fa-truck me-2"></i>Delivery Information
                            </h6>
                            <div class="row mb-4">
                                <div class="col-md-6 mb-3">
                                    <label for="firstName" class="form-label">First Name</label>
                                    <input type="text" class="form-control" id="firstName" name="firstName" required 
                                           value="<?php echo htmlspecialchars($userDetails['first_name'] ?? ''); ?>">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="lastName" class="form-label">Last Name</label>
                                    <input type="text" class="form-control" id="lastName" name="lastName" required
                                           value="<?php echo htmlspecialchars($userDetails['last_name'] ?? ''); ?>">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="email" class="form-label">Email</label>
                                    <input type="email" class="form-control" id="email" name="email" required
                                           value="<?php echo htmlspecialchars($userDetails['email'] ?? ''); ?>">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="phone" class="form-label">Phone</label>
                                    <input type="tel" class="form-control" id="phone" name="phone" required
                                           value="<?php echo htmlspecialchars($userDetails['phone'] ?? ''); ?>">
                                </div>
                                <div class="col-12 mb-3">
                                    <label for="address" class="form-label">Delivery Address</label>
                                    <input type="text" class="form-control" id="address" name="address" required
                                           value="<?php echo htmlspecialchars($userDetails['address'] ?? ''); ?>">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="city" class="form-label">City</label>
                                    <input type="text" class="form-control" id="city" name="city" required
                                           value="<?php echo htmlspecialchars($userDetails['city'] ?? ''); ?>">
                                </div>
                                <div class="col-md-3 mb-3">
                                    <label for="state" class="form-label">State</label>
                                    <input type="text" class="form-control" id="state" name="state" required
                                           value="<?php echo htmlspecialchars($userDetails['state'] ?? ''); ?>">
                                </div>
                                <div class="col-md-3 mb-3">
                                    <label for="zip" class="form-label">ZIP Code</label>
                                    <input type="text" class="form-control" id="zip" name="zip" required
                                           value="<?php echo htmlspecialchars($userDetails['zip'] ?? ''); ?>">
                                </div>
                            </div>

                            <!-- Payment Method -->
                            <h6 class="mb-3">
                                <i class="fas fa-money-bill me-2"></i>Payment Method
                            </h6>
                            <div class="mb-4">
                                <div class="form-check mb-2">
                                    <input class="form-check-input" type="radio" name="paymentMethod" id="credit-card" value="credit-card" checked>
                                    <label class="form-check-label" for="credit-card">
                                        Credit Card
                                    </label>
                                </div>
                                <div id="credit-card-details">
                                    <div class="row">
                                        <div class="col-12 mb-3">
                                            <label for="cardNumber" class="form-label">Card Number</label>
                                            <input type="text" class="form-control" id="cardNumber" name="cardNumber">
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label for="expiryDate" class="form-label">Expiry Date</label>
                                            <input type="text" class="form-control" id="expiryDate" name="expiryDate" placeholder="MM/YY">
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label for="cvv" class="form-label">CVV</label>
                                            <input type="text" class="form-control" id="cvv" name="cvv">
                                        </div>
                                    </div>
                                </div>
                                <div class="form-check mb-2">
                                    <input class="form-check-input" type="radio" name="paymentMethod" id="cash" value="cash">
                                    <label class="form-check-label" for="cash">
                                        Cash on Delivery
                                    </label>
                                </div>
                            </div>

                            <!-- Order Notes -->
                            <h6 class="mb-3">
                                <i class="fas fa-sticky-note me-2"></i>Order Notes
                            </h6>
                            <div class="mb-4">
                                <textarea class="form-control" id="notes" name="notes" rows="3" placeholder="Special instructions for delivery"></textarea>
                            </div>

                            <!-- Submit Button -->
                            <button type="submit" class="btn btn-success w-100">
                                <i class="fas fa-lock me-2"></i>Place Order
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Order Confirmation Modal -->
    <div class="modal fade" id="orderConfirmationModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-success text-white">
                    <h5 class="modal-title">
                        <i class="fas fa-check-circle me-2"></i>Order Confirmed!
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p class="text-muted">Your order has been placed successfully. You will receive a confirmation email shortly.</p>
                    <div class="alert alert-info">
                        <strong>Order Number:</strong> <span id="order-number">#12345</span><br>
                        <strong>Estimated Delivery:</strong> <span id="estimated-delivery">30-45 minutes</span>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Continue Shopping</button>
                    <button type="button" class="btn btn-primary" onclick="trackOrder()">
                        <i class="fas fa-map-marker-alt me-2"></i>Track Order
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const taxRate = 0.085;
        const deliveryFee = 2.99;
        let appliedCoupon = null;
        
        const availableCoupons = [
            {
                code: 'WELCOME10',
                description: 'Welcome discount - 10% off your first order',
                type: 'percentage',
                value: 10,
                maxDiscount: 10,
                minOrder: 20,
                usageLimit: 1,
                isActive: true
            },
            {
                code: 'SAVE5',
                description: 'Save tk5 on orders over tk30',
                type: 'fixed',
                value: 5,
                maxDiscount: 5,
                minOrder: 30,
                usageLimit: 100,
                isActive: true
            },
            {
                code: 'FREEDELIVERY',
                description: 'Free delivery on orders over tk50',
                type: 'fixed',
                value: 2.99,
                maxDiscount: 2.99,
                minOrder: 50,
                isActive: true
            }
        ];

        document.addEventListener('DOMContentLoaded', function() {
            calculateTotals();
            setupPaymentMethodToggle();
            setupFormValidation();
        });

        function calculateTotals() {
            const subtotal = parseFloat(document.getElementById('subtotal').textContent);
            
            // Calculate discount
            let discount = 0;
            if (appliedCoupon) {
                if (appliedCoupon.type === 'percentage') {
                    discount = (subtotal * appliedCoupon.value / 100);
                    if (appliedCoupon.maxDiscount) {
                        discount = Math.min(discount, appliedCoupon.maxDiscount);
                    }
                } else {
                    discount = appliedCoupon.value;
                }
            }
            
            // Update discount display
            const discountRow = document.getElementById('discount-row');
            const discountAmount = document.getElementById('discount');
            if (discount > 0) {
                discountRow.style.display = 'flex';
                discountAmount.textContent = discount.toFixed(2);
            } else {
                discountRow.style.display = 'none';
            }
            
            // Calculate tax and total
            const tax = (subtotal - discount) * taxRate;
            const total = subtotal - discount + (appliedCoupon && appliedCoupon.code === 'FREEDELIVERY' ? 0 : deliveryFee) + tax;
            
            document.getElementById('tax').textContent = tax.toFixed(2);
            document.getElementById('grand-total').textContent = total.toFixed(2);
        }

        function setupPaymentMethodToggle() {
            const creditCardDetails = document.getElementById('credit-card-details');
            const creditCardRadio = document.getElementById('credit-card');
            
            function toggleCreditCardDetails() {
                creditCardDetails.style.display = creditCardRadio.checked ? 'block' : 'none';
                const inputs = creditCardDetails.querySelectorAll('input');
                inputs.forEach(input => {
                    input.required = creditCardRadio.checked;
                });
            }
            
            creditCardRadio.addEventListener('change', toggleCreditCardDetails);
            document.getElementById('cash').addEventListener('change', toggleCreditCardDetails);
            
            // Initial state
            toggleCreditCardDetails();
        }

        function setupFormValidation() {
            const checkoutForm = document.getElementById('checkout-form');
            
            checkoutForm.addEventListener('submit', function(e) {
                e.preventDefault();
                
                const submitBtn = this.querySelector('button[type="submit"]');
                const originalText = submitBtn.innerHTML;
                submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Processing...';
                submitBtn.disabled = true;
                
                // Prepare order data
                const orderData = {
                    action: 'create',
                    items: <?php echo json_encode($cartItems); ?>,
                    delivery_address: `${this.address.value}, ${this.city.value}, ${this.state.value} ${this.zip.value}`,
                    delivery_phone: this.phone.value,
                    payment_method: this.querySelector('input[name="paymentMethod"]:checked').value,
                    notes: this.notes.value || ''
                };
                
                // Send order to server
                fetch('php/api/orders.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify(orderData)
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        // Clear cart
                        <?php unset($_SESSION['cart']); ?>
                        
                        // Show confirmation
                        document.getElementById('order-number').textContent = '#' + data.order_id;
                        new bootstrap.Modal(document.getElementById('orderConfirmationModal')).show();
                        
                        // Redirect after modal close
                        document.getElementById('orderConfirmationModal').addEventListener('hidden.bs.modal', function () {
                            window.location.href = 'orders.php';
                        });
                    } else {
                        throw new Error(data.error || 'Failed to place order');
                    }
                })
                .catch(error => {
                    alert('Error: ' + error.message);
                    submitBtn.innerHTML = originalText;
                    submitBtn.disabled = false;
                });
            });
        }

        function applyCoupon() {
            const couponCode = document.getElementById('couponCode').value.trim().toUpperCase();
            
            // Find coupon
            const coupon = availableCoupons.find(c => c.code === couponCode && c.isActive);
            
            function showCouponMessage(message, type) {
                const messageDiv = document.getElementById('coupon-message');
                messageDiv.className = `small text-${type}`;
                messageDiv.textContent = message;
            }
            
            if (!coupon) {
                showCouponMessage('Invalid or expired coupon code', 'danger');
                return;
            }
            
            const subtotal = parseFloat(document.getElementById('subtotal').textContent);
            
            // Check minimum order requirement
            if (subtotal < coupon.minOrder) {
                showCouponMessage(`Minimum order amount of Tk${coupon.minOrder} required`, 'warning');
                return;
            }
            
            // Apply coupon
            appliedCoupon = coupon;
            showCouponMessage(`Coupon applied! ${coupon.description}`, 'success');
            document.getElementById('couponCode').value = couponCode;
            document.getElementById('couponCode').disabled = true;
            
            // Add remove coupon button
            const applyBtn = document.querySelector('button[onclick="applyCoupon()"]');
            applyBtn.innerHTML = '<i class="fas fa-times me-1"></i>Remove';
            applyBtn.onclick = removeCoupon;
            applyBtn.className = 'btn btn-outline-danger';
            
            calculateTotals();
        }
        
        function removeCoupon() {
            appliedCoupon = null;
            document.getElementById('couponCode').value = '';
            document.getElementById('couponCode').disabled = false;
            document.getElementById('coupon-message').textContent = '';
            
            const applyBtn = document.querySelector('button[onclick="removeCoupon()"]');
            applyBtn.innerHTML = 'Apply';
            applyBtn.onclick = applyCoupon;
            applyBtn.className = 'btn btn-outline-primary';
            
            calculateTotals();
        }

        // Card number formatting
        document.getElementById('cardNumber').addEventListener('input', function(e) {
            let value = e.target.value.replace(/\s+/g, '').replace(/[^0-9]/gi, '');
            let formattedValue = value.match(/.{1,4}/g)?.join(' ') || value;
            e.target.value = formattedValue;
        });

        // Expiry date formatting
        document.getElementById('expiryDate').addEventListener('input', function(e) {
            let value = e.target.value.replace(/\s+/g, '').replace(/[^0-9]/gi, '');
            if (value.length >= 2) {
                value = value.substr(0, 2) + '/' + value.substr(2);
            }
            e.target.value = value;
        });

        // CVV formatting
        document.getElementById('cvv').addEventListener('input', function(e) {
            let value = e.target.value.replace(/\s+/g, '').replace(/[^0-9]/gi, '');
            e.target.value = value.substr(0, 4);
        });

        function trackOrder() {
            window.location.href = 'orders.php';
        }
    </script>
</body>
</html>