<?php
session_start();
require_once 'php/config.php';

// Check if user is logged in
if (!isset($_SESSION['logged_in']) || !$_SESSION['logged_in']) {
    header('Location: login.php');
    exit;
}

// Get user info
$userName = $_SESSION['user_name'] ?? 'User';
$userRole = $_SESSION['user_role'] ?? 'customer';

// Include the HTML content
include __DIR__ . DIRECTORY_SEPARATOR . 'favorites.html';
?>
