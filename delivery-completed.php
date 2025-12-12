<?php
session_start();
require_once 'php/config.php';

// Check role
if (!isset($_SESSION['logged_in']) || !$_SESSION['logged_in'] || $_SESSION['user_role'] !== 'delivery_person') {
    header('Location: login.php');
    exit();
}

$userName = $_SESSION['user_name'] ?? 'Delivery Person';
$userId = $_SESSION['user_id'] ?? 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Completed Orders - Delivery - Smart Bites</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
</head>
<body class="bg-light">
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container">
            <a class="navbar-brand" href="index.php"><i class="fas fa-utensils me-2"></i>Smart Bites</a>
            <div class="navbar-nav ms-auto">
                <a class="nav-link" href="delivery-person-dashboard.php">Dashboard</a>
                <a class="nav-link active" href="delivery-completed.php">Completed Orders</a>
                <a class="nav-link" href="delivery-profile-settings.php">Profile Settings</a>
                <a class="nav-link" href="logout.php">Logout</a>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <h1 class="mb-4">Completed Orders</h1>

        <div class="card">
            <div class="card-body">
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
                        <tbody id="completedOrdersList">
                            <tr><td colspan="6" class="text-center">Loading completed orders...</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            loadCompletedOrders();
        });

        function loadCompletedOrders() {
            fetch('php/api/orders.php?action=get_assigned_orders&status=completed')
                .then(r => r.json())
                .then(data => {
                    if (data.status === 'success') {
                        renderCompletedList(data.data);
                    } else {
                        console.error('Failed to load completed orders', data);
                        document.getElementById('completedOrdersList').innerHTML = '<tr><td colspan="6" class="text-center text-danger">Failed to load completed orders</td></tr>';
                    }
                })
                .catch(err => {
                    console.error('Error loading completed orders', err);
                    document.getElementById('completedOrdersList').innerHTML = '<tr><td colspan="6" class="text-center text-danger">Error loading completed orders</td></tr>';
                });
        }

    function formatMoney(v) { return 'tk' + parseFloat(v).toFixed(2); }

        function renderCompletedList(orders) {
            const tbody = document.getElementById('completedOrdersList');
            if (!orders || orders.length === 0) {
                tbody.innerHTML = '<tr><td colspan="6" class="text-center">No completed orders found</td></tr>';
                return;
            }

            tbody.innerHTML = orders.map(order => `
                <tr>
                    <td>#${order.id}</td>
                    <td>${order.customer_name}</td>
                    <td>${order.delivery_address}</td>
                    <td>${formatMoney(order.total_amount)}</td>
                    <td><span class="badge bg-success">${order.status}</span></td>
                    <td>
                        <button class="btn btn-sm btn-outline-primary" onclick="viewOrder(${order.id})">View</button>
                        <button class="btn btn-sm btn-warning ms-2" onclick="reopenOrder(${order.id})">Reopen</button>
                    </td>
                </tr>
            `).join('');
        }

        function viewOrder(id) {
            window.location.href = 'orders_view.php?id=' + id;
        }

        function reopenOrder(orderId) {
            showConfirmModal('Reopen this order for delivery? This will change status back to Out for Delivery.', function() {
                fetch('php/api/orders.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action: 'update', order_id: orderId, status: 'out_for_delivery' })
                }).then(r => r.json())
                .then(data => {
                    if (data.status === 'success') {
                        showAlertModal('Order reopened', function() { loadCompletedOrders(); });
                    } else {
                        showAlertModal('Failed to reopen order: ' + (data.message || 'unknown'));
                    }
                }).catch(err => { console.error(err); showAlertModal('Error reopening order'); });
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
    <!-- Reuse confirm modal from dashboard pages -->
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
