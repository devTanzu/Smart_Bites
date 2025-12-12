<?php
session_start();
// Only allow super admins
if (!isset($_SESSION['logged_in']) || !$_SESSION['logged_in'] || $_SESSION['user_role'] !== 'super_admin') {
	// Redirect to correct dashboard if logged in, otherwise to login
	if (isset($_SESSION['logged_in']) && $_SESSION['logged_in']) {
		switch ($_SESSION['user_role']) {
			case 'restaurant_admin':
				header('Location: restaurant-admin.php');
				exit();
			case 'delivery_person':
				header('Location: delivery-person-dashboard.php');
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
// Add debug message at top of page
echo "<!-- Debug info: User role: {$_SESSION['user_role']} -->\n";

// Output the dashboard HTML
readfile(__DIR__ . DIRECTORY_SEPARATOR . 'super-admin-dashboard.html');
?>
