<?php
session_start();
require_once 'php/config.php';

// Check if user is logged in and is a customer
if (!isset($_SESSION['logged_in']) || !$_SESSION['logged_in'] || $_SESSION['user_role'] !== 'customer') {
    // Redirect to correct dashboard if logged in, otherwise to login
    if (isset($_SESSION['logged_in']) && $_SESSION['logged_in']) {
        switch ($_SESSION['user_role']) {
            case 'super_admin':
                header('Location: super-admin-dashboard.php');
                exit();
            case 'restaurant_admin':
                header('Location: restaurant-admin.php');
                exit();
            case 'delivery_person':
                header('Location: delivery-person-dashboard.php');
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
$userName = $_SESSION['user_name'] ?? 'Customer';
$userEmail = $_SESSION['user_email'] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Dashboard - Smart Bites</title>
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
                <a class="nav-link active" href="customer-dashboard.php">Dashboard</a>
                <a class="nav-link" href="orders.php">My Orders</a>
                <a class="nav-link" href="customer-profile-settings.php">Profile Settings</a>
                <a class="nav-link" href="logout.php">Logout</a>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <div class="container mt-4">
        <div class="row">
            <div class="col-12">
                <h1 class="mb-4">Welcome, <?php echo htmlspecialchars($userName); ?>!</h1>
                
                <!-- Quick Actions -->
                <div class="row mb-4 dashboard-quick-row">
                    <div class="col-md-4">
                        <div class="card quick-card text-white bg-primary">
                            <div class="card-body text-center">
                                <i class="fas fa-utensils fa-3x mb-3"></i>
                                <h5>Order Food</h5>
                                <a href="menu.php" class="btn btn-light text-dark">Browse Menu</a>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card quick-card text-white bg-success">
                            <div class="card-body text-center">
                                <i class="fas fa-heart fa-3x mb-3"></i>
                                <h5>Favorites</h5>
                                <a href="favorites.php" class="btn btn-light text-dark">View Favorites</a>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card quick-card text-white bg-warning">
                            <div class="card-body text-center">
                                <i class="fas fa-history fa-3x mb-3"></i>
                                <h5>Order History</h5>
                                <a href="orders.php" class="btn btn-light text-dark">View History</a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Edit Profile Modal -->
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
                            <label for="address" class="form-label">Address</label>
                            <textarea class="form-control" id="address" rows="3" placeholder="Enter your delivery address"></textarea>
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
        function editProfile() {
            new bootstrap.Modal(document.getElementById('editProfileModal')).show();
        }

        function resetPassword() {
            new bootstrap.Modal(document.getElementById('resetPasswordModal')).show();
        }

        function saveProfile() {
            // Here you would implement the API call to save profile changes
            alert('Profile updated successfully!');
            bootstrap.Modal.getInstance(document.getElementById('editProfileModal')).hide();
        }

        function saveNewPassword() {
            const currentPassword = document.getElementById('currentPassword').value;
            const newPassword = document.getElementById('newPassword').value;
            const confirmPassword = document.getElementById('confirmPassword').value;

            if (newPassword !== confirmPassword) {
                alert('New passwords do not match!');
                return;
            }

            if (newPassword.length < 8) {
                alert('Password must be at least 8 characters long!');
                return;
            }

            // Here you would implement the API call to reset password
            alert('Password reset successfully!');
            bootstrap.Modal.getInstance(document.getElementById('resetPasswordModal')).hide();
            
            // Clear the form
            document.getElementById('resetPasswordForm').reset();
        }
    </script>
</body>
</html>
