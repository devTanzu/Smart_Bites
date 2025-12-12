<?php
session_start();
// Only allow delivery persons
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
readfile(__DIR__ . DIRECTORY_SEPARATOR . 'delivery-dashboard.html');
?>
