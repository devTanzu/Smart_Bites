<?php
session_start();
if (isset($_SESSION['logged_in']) && $_SESSION['logged_in']) {
	// Redirect based on user role
	if (isset($_SESSION['user_role'])) {
		switch ($_SESSION['user_role']) {
			case 'restaurant_admin':
				header('Location: restaurant-admin.php');
				exit();
			case 'delivery_person':
				header('Location: delivery-person-dashboard.php');
				exit();
			case 'super_admin':
				header('Location: super-admin-dashboard.php');
				exit();
			case 'customer':
				header('Location: customer-dashboard.php');
				exit();
			default:
				header('Location: customer-dashboard.php');  // Default to customer dashboard
				exit();
		}
	} else {
		header('Location: login.html');  // If no role set, go back to login
		exit();
	}
}
readfile(__DIR__ . DIRECTORY_SEPARATOR . 'login.html');