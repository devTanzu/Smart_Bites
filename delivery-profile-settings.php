<?php
// Delivery person profile settings page
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'php/config.php';
$pdo = getDBConnection();

// Fetch user data
if (isset($_SESSION['user_id'])) {
    $user_id = $_SESSION['user_id'];
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($user) {
        $_SESSION['first_name'] = $user['first_name'];
        $_SESSION['last_name'] = $user['last_name'];
        $_SESSION['email'] = $user['email'];
        $_SESSION['phone'] = $user['phone'];
        $_SESSION['address'] = $user['address'];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Delivery Person Profile Settings - Smart Bites</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
</head>
<body class="bg-light">
    <!-- Top Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container">
            <a class="navbar-brand" href="index.html">
                <i class="fas fa-utensils me-2"></i>Smart Bites
            </a>
            <div class="navbar-nav ms-auto">
                <a class="nav-link" href="delivery-person-dashboard.php">Dashboard</a>
                <a class="nav-link active" href="delivery-profile-settings.php">Profile Settings</a>
                <a class="nav-link" href="logout.php">Logout</a>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <div id="alert-container"></div>
        <h2 class="mb-4">Profile Settings</h2>
        
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-light">
                <h5 class="card-title mb-0">Personal Information</h5>
            </div>
            <div class="card-body">
                <form id="profile-form">
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="firstName" class="form-label">First Name</label>
                            <input type="text" class="form-control" id="firstName" value="<?php echo $_SESSION['first_name'] ?? ''; ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label for="lastName" class="form-label">Last Name</label>
                            <input type="text" class="form-control" id="lastName" value="<?php echo $_SESSION['last_name'] ?? ''; ?>" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="email" class="form-label">Email Address</label>
                        <input type="email" class="form-control" id="email" value="<?php echo $_SESSION['email'] ?? ''; ?>" readonly>
                        <small class="text-muted">Email cannot be changed</small>
                    </div>
                    <div class="mb-3">
                        <label for="phone" class="form-label">Phone Number</label>
                        <input type="tel" class="form-control" id="phone" value="<?php echo $_SESSION['phone'] ?? ''; ?>" required>
                        <small class="text-muted">This number will be used for delivery coordination</small>
                    </div>
                    <div class="mb-3">
                        <label for="address" class="form-label">Home Address</label>
                        <textarea class="form-control" id="address" rows="3"><?php echo $_SESSION['address'] ?? ''; ?></textarea>
                    </div>
                    <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                        <button type="submit" class="btn btn-primary">Update Profile</button>
                    </div>
                </form>
            </div>
        </div>
        
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-light">
                <h5 class="card-title mb-0">Change Password</h5>
            </div>
            <div class="card-body">
                <form id="password-form">
                    <div class="mb-3">
                        <label for="currentPassword" class="form-label">Current Password</label>
                        <input type="password" class="form-control" id="currentPassword" required>
                    </div>
                    <div class="mb-3">
                        <label for="newPassword" class="form-label">New Password</label>
                        <input type="password" class="form-control" id="newPassword" required>
                    </div>
                    <div class="mb-3">
                        <label for="confirmPassword" class="form-label">Confirm New Password</label>
                        <input type="password" class="form-control" id="confirmPassword" required>
                    </div>
                    <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                        <button type="submit" class="btn btn-primary">Update Password</button>
                    </div>
                </form>
            </div>
        </div>
        
        
        <div class="d-flex justify-content-end mt-4">
            <button class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#deactivateModal"><i class="fas fa-user-times me-1"></i>Deactivate Account</button>
        </div>
    </div>
    
    <!-- Deactivate Account Modal -->
    <div class="modal fade" id="deactivateModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Confirm Account Deactivation</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p>Are you sure you want to deactivate your account? This action cannot be undone.</p>
                    <div class="mb-3">
                        <label for="deactivatePassword" class="form-label">Enter your password to confirm</label>
                        <input type="password" class="form-control" id="deactivatePassword" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-danger">Deactivate Account</button>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Bootstrap & jQuery JS -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // Form submission handlers
        $(document).ready(function() {
            // Profile form
            $("#profile-form").submit(function(e) {
                e.preventDefault();
                
                // Get form data
                const formData = {
                    action: "update_profile",
                    firstName: $("#firstName").val(),
                    lastName: $("#lastName").val(),
                    phone: $("#phone").val(),
                    address: $("#address").val()
                };
                
                // Send AJAX request to update profile
                $.ajax({
                    url: 'php/update-profile.php',
                    type: 'POST',
                    dataType: 'json',
                    data: formData,
                    success: function(result) {
                        if (result.status === 'success') {
                            showAlert('success', result.message);
                        } else {
                            showAlert('danger', result.message || 'An error occurred');
                        }
                    },
                    error: function(xhr, status, error) {
                        console.error(xhr.responseText);
                        showAlert('danger', 'Failed to connect to server: ' + error);
                    }
                });
            });
            
            // Password form
            $("#password-form").submit(function(e) {
                e.preventDefault();
                
                if ($("#newPassword").val() !== $("#confirmPassword").val()) {
                    showAlert('danger', 'New passwords do not match!');
                    return;
                }
                
                // Get form data
                const formData = {
                    action: "update_password",
                    currentPassword: $("#currentPassword").val(),
                    newPassword: $("#newPassword").val()
                };
                
                // Send AJAX request to update password
                $.ajax({
                    url: 'php/update-profile.php',
                    type: 'POST',
                    dataType: 'json',
                    data: formData,
                    success: function(result) {
                        if (result.status === 'success') {
                            $("#password-form")[0].reset();
                            showAlert('success', result.message);
                        } else {
                            showAlert('danger', result.message || 'An error occurred');
                        }
                    },
                    error: function(xhr, status, error) {
                        console.error(xhr.responseText);
                        showAlert('danger', 'Failed to connect to server: ' + error);
                    }
                });
            });
            
            // Helper function to show alerts
            function showAlert(type, message) {
                const alertHTML = `
                    <div class="alert alert-${type} alert-dismissible fade show" role="alert">
                        ${message}
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                `;
                
                const alertContainer = $('#alert-container');
                alertContainer.html(alertHTML);
                
                setTimeout(function() {
                    $('.alert').alert('close');
                }, 5000);
                
                window.scrollTo(0, 0);
            }
        });
        
        function saveDeliveryPreferences() {
            const preferences = {
                vehicleType: $("#vehicleType").val(),
                maxDeliveryDistance: $("#maxDeliveryDistance").val(),
                startTime: $("#startTime").val(),
                endTime: $("#endTime").val(),
                weekendAvailable: $("#weekendAvailable").is(':checked')
            };
            
            // Here you would send the preferences to the server
            showAlert('success', 'Delivery preferences saved successfully!');
        }
    </script>
</body>
</html>
