<?php
session_start();
require_once '../config.php';

header('Content-Type: application/json');

// Check if user is logged in and is super admin
if (!isset($_SESSION['logged_in']) || !$_SESSION['logged_in'] || $_SESSION['user_role'] !== 'super_admin') {
    echo json_encode(['success' => false, 'error' => 'Unauthorized access']);
    exit;
}

try {
    $pdo = getDBConnection();
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input || !isset($input['action'])) {
        echo json_encode(['success' => false, 'error' => 'Invalid request']);
        exit;
    }
    
    $action = $input['action'];
    
    switch ($action) {
        case 'get_settings':
            // Get platform settings from database or return defaults
            $stmt = $pdo->query("SELECT * FROM platform_settings LIMIT 1");
            $settings = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$settings) {
                // Return default settings matching index.php contact information
                $settings = [
                    'platform_name' => 'Smart Bites',
                    'support_email' => 'info@smartbites.com',
                    'contact_phone' => '+1 (555) 123-4567',
                    'platform_address' => '123 Food Street, Cuisine City, CC 12345',
                    'operating_from' => '08:00',
                    'operating_to' => '22:00'
                ];
            }
            
            echo json_encode(['success' => true, 'settings' => $settings]);
            break;
            
        case 'update_settings':
            // Validate required fields
            $required_fields = ['platformName', 'supportEmail', 'contactPhone', 'platformAddress', 'operatingFrom', 'operatingTo'];
            
            foreach ($required_fields as $field) {
                if (!isset($input[$field])) {
                    echo json_encode(['success' => false, 'error' => "Missing field: $field"]);
                    exit;
                }
            }
            
            // Create platform_settings table if it doesn't exist
            $pdo->exec("CREATE TABLE IF NOT EXISTS platform_settings (
                id INT AUTO_INCREMENT PRIMARY KEY,
                platform_name VARCHAR(100) NOT NULL,
                support_email VARCHAR(100) NOT NULL,
                contact_phone VARCHAR(20),
                platform_address TEXT,
                operating_from TIME,
                operating_to TIME,
                delivery_fee DECIMAL(10,2),
                commission_rate INT,
                min_order_amount DECIMAL(10,2),
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            )");
            
            // Check if settings exist
            $stmt = $pdo->query("SELECT COUNT(*) FROM platform_settings");
            $exists = $stmt->fetchColumn() > 0;
            
            if ($exists) {
                // Update existing settings
                $stmt = $pdo->prepare("UPDATE platform_settings SET 
                    platform_name = ?, support_email = ?, contact_phone = ?, 
                    platform_address = ?, operating_from = ?, operating_to = ?
                    WHERE id = 1");
                
                $result = $stmt->execute([
                    $input['platformName'],
                    $input['supportEmail'],
                    $input['contactPhone'],
                    $input['platformAddress'],
                    $input['operatingFrom'],
                    $input['operatingTo']
                ]);
            } else {
                // Insert new settings
                $stmt = $pdo->prepare("INSERT INTO platform_settings 
                    (platform_name, support_email, contact_phone, platform_address, 
                     operating_from, operating_to) 
                    VALUES (?, ?, ?, ?, ?, ?)");
                
                $result = $stmt->execute([
                    $input['platformName'],
                    $input['supportEmail'],
                    $input['contactPhone'],
                    $input['platformAddress'],
                    $input['operatingFrom'],
                    $input['operatingTo']
                ]);
            }
            
            if ($result) {
                echo json_encode(['success' => true, 'message' => 'Settings updated successfully']);
            } else {
                echo json_encode(['success' => false, 'error' => 'Failed to update settings']);
            }
            break;
            
        case 'update_notifications':
            // Handle notification settings
            $emailNotifications = isset($input['emailNotifications']) ? 1 : 0;
            $smsNotifications = isset($input['smsNotifications']) ? 1 : 0;
            $pushNotifications = isset($input['pushNotifications']) ? 1 : 0;
            
            // Create notification_settings table if it doesn't exist
            $pdo->exec("CREATE TABLE IF NOT EXISTS notification_settings (
                id INT AUTO_INCREMENT PRIMARY KEY,
                email_notifications BOOLEAN DEFAULT 1,
                sms_notifications BOOLEAN DEFAULT 0,
                push_notifications BOOLEAN DEFAULT 1,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            )");
            
            // Check if notification settings exist
            $stmt = $pdo->query("SELECT COUNT(*) FROM notification_settings");
            $exists = $stmt->fetchColumn() > 0;
            
            if ($exists) {
                // Update existing notification settings
                $stmt = $pdo->prepare("UPDATE notification_settings SET 
                    email_notifications = ?, sms_notifications = ?, push_notifications = ?
                    WHERE id = 1");
                
                $result = $stmt->execute([$emailNotifications, $smsNotifications, $pushNotifications]);
            } else {
                // Insert new notification settings
                $stmt = $pdo->prepare("INSERT INTO notification_settings 
                    (email_notifications, sms_notifications, push_notifications) 
                    VALUES (?, ?, ?)");
                
                $result = $stmt->execute([$emailNotifications, $smsNotifications, $pushNotifications]);
            }
            
            if ($result) {
                echo json_encode(['success' => true, 'message' => 'Notification settings updated successfully']);
            } else {
                echo json_encode(['success' => false, 'error' => 'Failed to update notification settings']);
            }
            break;
            
        case 'get_notifications':
            // Get notification settings from database
            $stmt = $pdo->query("SELECT * FROM notification_settings LIMIT 1");
            $notifications = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$notifications) {
                // Return default notification settings
                $notifications = [
                    'email_notifications' => 1,
                    'sms_notifications' => 0,
                    'push_notifications' => 1
                ];
            }
            
            echo json_encode(['success' => true, 'notifications' => $notifications]);
            break;
            
        default:
            echo json_encode(['success' => false, 'error' => 'Invalid action']);
            break;
    }
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
}
?>
