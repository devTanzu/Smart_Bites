<?php
session_start();
require_once 'php/config.php';

// Check if user is logged in and is a delivery person
if (!isset($_SESSION['logged_in']) || !$_SESSION['logged_in'] || $_SESSION['user_role'] !== 'delivery_person') {
    // Redirect to correct dashboard if logged in, otherwise to login
    if (isset($_SESSION['logged_in']) && $_SESSION['logged_in']) {
        switch ($_SESSION['user_role']) {
            case 'super_admin':
                header('Location: super-admin-dashboard.php');
                exit();
            case 'restaurant_admin':
                header('Location: restaurant-admin.php');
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

// Get user info
$userName = $_SESSION['user_name'] ?? 'Delivery Person';
$userEmail = $_SESSION['user_email'] ?? '';
$userId = $_SESSION['user_id'] ?? 0;

// Get delivery person info and current availability status
$pdo = getDBConnection();
$stmt = $pdo->prepare("
    SELECT dp.* 
    FROM delivery_persons dp 
    WHERE dp.user_id = ?
");
$stmt->execute([$userId]);
$deliveryPerson = $stmt->fetch(PDO::FETCH_ASSOC);
$isAvailable = $deliveryPerson ? (bool)$deliveryPerson['is_available'] : true;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Delivery Dashboard - Smart Bites</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
</head>
<body class="bg-light">
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container">
            <a class="navbar-brand" href="index.html">
                <i class="fas fa-utensils me-2"></i>Smart Bites
            </a>
            <div class="navbar-nav ms-auto">
                <a class="nav-link active" href="delivery-person-dashboard.php">Dashboard</a>
                <a class="nav-link" href="delivery-completed.php">Completed Orders</a>
                <a class="nav-link" href="delivery-profile-settings.php">Profile Settings</a>
                <a class="nav-link" href="logout.php">Logout</a>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <div class="container mt-4">
        <div class="row">
            <div class="col-12">
                <h1 class="mb-4">Welcome, <?php echo htmlspecialchars($userName); ?>!</h1>
                
                <!-- Status Toggle -->
                <div class="row mb-4">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-body text-center">
                                <h5 class="card-title">Delivery Status</h5>
                                <div class="form-check form-switch d-flex justify-content-center align-items-center">
                                    <input class="form-check-input me-3" type="checkbox" id="deliveryStatus" <?php echo $isAvailable ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="deliveryStatus">
                                        <span class="badge bg-<?php echo $isAvailable ? 'success' : 'secondary'; ?> fs-6">
                                            <?php echo $isAvailable ? 'Available for Delivery' : 'Not Available'; ?>
                                        </span>
                                    </label>
                                </div>
                                <small class="text-muted">Toggle to change your availability status</small>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Quick Stats -->
                <div class="row mb-4">
                    <div class="col-md-4">
                        <div class="card text-white bg-primary">
                            <div class="card-body text-center">
                                <h4 id="activeOrders">0</h4>
                                <p>Active Orders</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card text-white bg-success">
                            <div class="card-body text-center">
                                <h4 id="completedToday">0</h4>
                                <p>Completed Today</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card text-white bg-info">
                            <div class="card-body text-center">
                                <h4 id="totalEarnings">tk0</h4>
                                <p>Total Earnings</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Assigned Orders Section -->
    <div class="container mt-4">
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">Your Assigned Orders</h5>
                    </div>
                    <div class="card-body">
                        <div class="mb-3 d-flex justify-content-end">
                            <div class="btn-group" role="group" aria-label="Status filter">
                                <button id="filterActive" class="btn btn-outline-secondary btn-sm active">Active</button>
                                <button id="filterCompleted" class="btn btn-outline-secondary btn-sm">Completed</button>
                                <button id="filterAll" class="btn btn-outline-secondary btn-sm">All</button>
                            </div>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>Order ID</th>
                                        <th>Customer</th>
                                        <th>Address</th>
                                        <th>Total</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody id="assignedOrdersList">
                                    <tr>
                                        <td colspan="6" class="text-center">Loading assigned orders...</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="modal fade" id="editProfileModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Edit Profile</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="editProfileForm">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="firstName" class="form-label">First Name</label>
                                    <input type="text" class="form-control" id="firstName" value="<?php echo explode(' ', $userName)[0] ?? ''; ?>" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="lastName" class="form-label">Last Name</label>
                                    <input type="text" class="form-control" id="lastName" value="<?php echo explode(' ', $userName)[1] ?? ''; ?>" required>
                                </div>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="email" class="form-label">Email</label>
                            <input type="email" class="form-control" id="email" value="<?php echo htmlspecialchars($userEmail); ?>" required>
                        </div>
                        <div class="mb-3">
                            <label for="phone" class="form-label">Phone</label>
                            <input type="tel" class="form-control" id="phone" placeholder="Enter your phone number">
                        </div>
                        <div class="mb-3">
                            <label for="vehicle" class="form-label">Vehicle</label>
                            <input type="text" class="form-control" id="vehicle" placeholder="Enter your vehicle details">
                        </div>
                        <div class="mb-3">
                            <label for="address" class="form-label">Address</label>
                            <textarea class="form-control" id="address" rows="3" placeholder="Enter your address"></textarea>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary" onclick="saveProfile()">Save Changes</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Reset Password Modal -->
    <div class="modal fade" id="resetPasswordModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Reset Password</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="resetPasswordForm">
                        <div class="mb-3">
                            <label for="currentPassword" class="form-label">Current Password</label>
                            <input type="password" class="form-control" id="currentPassword" required>
                        </div>
                        <div class="mb-3">
                            <label for="newPassword" class="form-label">New Password</label>
                            <input type="password" class="form-control" id="newPassword" required>
                            <div class="form-text">Password must be at least 8 characters long</div>
                        </div>
                        <div class="mb-3">
                            <label for="confirmPassword" class="form-label">Confirm New Password</label>
                            <input type="password" class="form-control" id="confirmPassword" required>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary" onclick="saveNewPassword()">Reset Password</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Load assigned orders when page loads
        document.addEventListener('DOMContentLoaded', function() {
            loadAssignedOrders();
        });

        // Load assigned orders from API (accepts status: active, completed, all)
        function loadAssignedOrders(status = 'active') {
            fetch('php/api/orders.php?action=get_assigned_orders&status=' + encodeURIComponent(status), {
                method: 'GET'
            })
            .then(response => response.json())
            .then(data => {
                if (data.status === 'success') {
                    updateDashboardStats(data.data);
                } else {
                    console.error('Failed to load assigned orders:', data.message);
                }
            })
            .catch(error => {
                console.error('Error loading assigned orders:', error);
            });
        }

        // Filter button handlers
        document.addEventListener('DOMContentLoaded', function() {
            document.getElementById('filterActive').addEventListener('click', function() {
                setActiveFilter(this);
                loadAssignedOrders('active');
            });
            document.getElementById('filterCompleted').addEventListener('click', function() {
                setActiveFilter(this);
                loadAssignedOrders('completed');
            });
            document.getElementById('filterAll').addEventListener('click', function() {
                setActiveFilter(this);
                loadAssignedOrders('all');
            });
        });

        function setActiveFilter(btn) {
            document.querySelectorAll('#filterActive, #filterCompleted, #filterAll').forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
        }

        // Update dashboard statistics
        function updateDashboardStats(orders) {
                const activeOrders = orders.filter(order =>
                    ['assigned', 'out_for_delivery'].includes(order.status)
                ).length;
            
            const completedToday = orders.filter(order => {
                const today = new Date().toDateString();
                const orderDate = new Date(order.updated_at).toDateString();
                return order.status === 'delivered' && orderDate === today;
            }).length;

            // Calculate total earnings from completed orders
            const totalEarnings = orders
                .filter(order => order.status === 'delivered')
                .reduce((sum, order) => sum + parseFloat(order.total_amount), 0);

            // Update the display
            document.getElementById('activeOrders').textContent = activeOrders;
            document.getElementById('completedToday').textContent = completedToday;
            
            // Update total earnings if element exists
            const earningsElement = document.getElementById('totalEarnings');
            if (earningsElement) {
                earningsElement.textContent = 'tk' + totalEarnings.toFixed(2);
            }

            // Update orders list
            updateOrdersList(orders);
        }

        // Update the orders list table
        function updateOrdersList(orders) {
            const tbody = document.getElementById('assignedOrdersList');
            
            if (orders.length === 0) {
                tbody.innerHTML = '<tr><td colspan="6" class="text-center">No orders assigned yet</td></tr>';
                return;
            }

            tbody.innerHTML = orders.map(order => {
                const statusClass = getStatusClass(order.status);
                const canUpdateStatus = ['assigned', 'out_for_delivery'].includes(order.status);
                const isDelivered = order.status === 'delivered';
                const isOutForDelivery = order.status === 'out_for_delivery';
                
                return `
                    <tr>
                        <td>#${order.id}</td>
                        <td>${order.customer_name}</td>
                        <td>${order.delivery_address}</td>
                        <td>tk${parseFloat(order.total_amount).toFixed(2)}</td>
                        <td><span class="badge ${statusClass}">${order.status}</span></td>
                        <td>
                            ${canUpdateStatus ? `
                                <button class="btn btn-sm btn-primary" onclick="updateOrderStatus(${order.id}, '${order.status}')">
                                    Update Status
                                </button>
                            ` : ''}
                            
                            ${isDelivered ? `
                                <button class="btn btn-sm btn-warning ms-2" onclick="revertTo(${order.id}, 'out_for_delivery', 'Revert this delivered order back to Out for Delivery?')">Undo Delivered</button>
                            ` : ''}
                        </td>
                    </tr>
                `;
            }).join('');
        }

        // Get status badge class
        function getStatusClass(status) {
            const classes = {
                'assigned': 'bg-info',
                'out_for_delivery': 'bg-warning',
                'delivered': 'bg-success',
                'cancelled': 'bg-danger'
            };
            return classes[status] || 'bg-secondary';
        }

        // Update order status
        function updateOrderStatus(orderId, currentStatus) {
            const nextStatus = currentStatus === 'assigned' ? 'out_for_delivery' : 'delivered';
            const message = currentStatus === 'assigned' ? 
                'Mark this order as Out for Delivery?' : 
                'Mark this order as Delivered?';
            
            // show custom confirm modal
            showConfirmModal(message, function() {
                fetch('php/api/orders.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        action: 'update',
                        order_id: orderId,
                        status: nextStatus
                    })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.status === 'success') {
                        showAlertModal('Order status updated successfully!', function() {
                            loadAssignedOrders(); // Reload the orders
                        });
                    } else {
                        console.error('Update error response:', data);
                        showAlertModal('Error: ' + (data.message || 'Failed to update order status'));
                    }
                })
                .catch(error => {
                    console.error('Error updating order status:', error);
                    showAlertModal('Error updating order status');
                });
            });
        }

        // Revert a delivered order back to out_for_delivery (for mistakes)
        function revertDelivered(orderId) {
            // Delegate to the generic revertTo helper
            revertTo(orderId, 'out_for_delivery', 'Revert this delivered order back to Out for Delivery?');
        }

        // Generic revert function: revert to a target status (e.g., 'assigned' or 'out_for_delivery')
        function revertTo(orderId, targetStatus, message) {
            showConfirmModal(message || 'Are you sure?', function() {
                fetch('php/api/orders.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action: 'update', order_id: orderId, status: targetStatus })
                })
                .then(res => res.json())
                .then(data => {
                    if (data.status === 'success') {
                        showAlertModal('Order reverted successfully', function() {
                            loadAssignedOrders();
                        });
                    } else {
                        console.error('Revert error:', data);
                        showAlertModal('Failed to revert order: ' + (data.message || 'Unknown error'));
                    }
                })
                .catch(err => {
                    console.error('Error reverting order:', err);
                    showAlertModal('Error reverting order');
                });
            });
        }
        // Delivery status toggle
        document.getElementById('deliveryStatus').addEventListener('change', function() {
            const statusLabel = this.nextElementSibling.querySelector('.badge');
            const isAvailable = this.checked;
            
            // Update the UI immediately for better responsiveness
            if (isAvailable) {
                statusLabel.textContent = 'Available for Delivery';
                statusLabel.className = 'badge bg-success fs-6';
            } else {
                statusLabel.textContent = 'Not Available';
                statusLabel.className = 'badge bg-secondary fs-6';
            }
            
            // Send API request to update status in the database
            fetch('./php/api/update_delivery_status.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ is_available: isAvailable })
            })
            .then(response => response.json())
            .then(data => {
                if (data.status !== 'success') {
                    // Revert the UI changes if the API request fails
                    this.checked = !isAvailable;
                    statusLabel.textContent = isAvailable ? 'Not Available' : 'Available for Delivery';
                    statusLabel.className = 'badge bg-' + (isAvailable ? 'secondary' : 'success') + ' fs-6';
                    showAlertModal('Failed to update availability status: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error updating availability status:', error);
                
                // Revert the UI changes if there's an error
                this.checked = !isAvailable;
                statusLabel.textContent = isAvailable ? 'Not Available' : 'Available for Delivery';
                statusLabel.className = 'badge bg-' + (isAvailable ? 'secondary' : 'success') + ' fs-6';
                
                // Show a more descriptive error message
                fetch('./php/api/update_delivery_status.php')
                    .then(response => response.text())
                    .then(text => {
                        console.log('Raw API response:', text);
                        showAlertModal('Error updating availability status. Check console for details.');
                    })
                    .catch(e => {
                        showAlertModal('Error updating availability status: ' + error);
                    });
            });
        });

        function editProfile() {
            new bootstrap.Modal(document.getElementById('editProfileModal')).show();
        }

        function resetPassword() {
            new bootstrap.Modal(document.getElementById('resetPasswordModal')).show();
        }

        function saveProfile() {
            // Here you would implement the API call to save profile changes
            showAlertModal('Profile updated successfully!', function() {
                bootstrap.Modal.getInstance(document.getElementById('editProfileModal')).hide();
            });
        }

        function saveNewPassword() {
            const currentPassword = document.getElementById('currentPassword').value;
            const newPassword = document.getElementById('newPassword').value;
            const confirmPassword = document.getElementById('confirmPassword').value;

            if (newPassword !== confirmPassword) {
                showAlertModal('New passwords do not match!');
                return;
            }

            if (newPassword.length < 8) {
                showAlertModal('Password must be at least 8 characters long!');
                return;
            }

            // Here you would implement the API call to reset password
            showAlertModal('Password reset successfully!', function() {
                bootstrap.Modal.getInstance(document.getElementById('resetPasswordModal')).hide();
                // Clear the form
                document.getElementById('resetPasswordForm').reset();
            });
        }
    </script>
    <!-- Alert Modal (reusable) -->
    <div class="modal fade" id="alertModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Notice</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" id="alertModalBody">Message</div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-primary" id="alertModalOk">OK</button>
                </div>
            </div>
        </div>
    </div>
    <script>
        function showAlertModal(message, onOk) {
            const modalEl = document.getElementById('alertModal');
            const body = document.getElementById('alertModalBody');
            const okBtn = document.getElementById('alertModalOk');
            body.textContent = message;
            const modal = new bootstrap.Modal(modalEl);
            okBtn.onclick = function() {
                modal.hide();
                onOk && onOk();
            };
            modal.show();
        }
    </script>
    <!-- Confirmation Modal (reusable) -->
    <div class="modal fade" id="confirmModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Confirm</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" id="confirmModalBody">Are you sure?</div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary" id="confirmModalOk">OK</button>
                </div>
            </div>
        </div>
    </div>
    <script>
        function showConfirmModal(message, onOk) {
            const modalEl = document.getElementById('confirmModal');
            const body = document.getElementById('confirmModalBody');
            const okBtn = document.getElementById('confirmModalOk');
            body.textContent = message;
            const modal = new bootstrap.Modal(modalEl);
            okBtn.onclick = function() {
                modal.hide();
                onOk && onOk();
            };
            modal.show();
        }
    </script>
</body>
</html>
