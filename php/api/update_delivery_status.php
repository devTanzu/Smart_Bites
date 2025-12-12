<?php
/**
 * API to update delivery person availability status
 * This endpoint toggles a delivery person's availability status
 */

// Prevent PHP errors and warnings from being displayed in the output
error_reporting(0);
ini_set('display_errors', 0);

// Set headers
header('Content-Type: application/json');

// Include the config file
require_once '../../php/config.php';

// Check if user is logged in and is a delivery person
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'delivery_person') {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized access']);
    exit;
}

// Get the current user (delivery person) ID
$userId = $_SESSION['user_id'];

try {
    $pdo = getDBConnection();
    
    // Get and log the raw input
    $rawInput = file_get_contents('php://input');
    error_log("Raw input: " . $rawInput);
    
    // Get input data
    $input = json_decode($rawInput, true);
    
    // Log the decoded input
    error_log("Decoded input: " . print_r($input, true));
    
    // Check if the availability status was provided
    if (!isset($input['is_available'])) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'Availability status is required']);
        exit;
    }
    
    // Get the new availability status (convert to boolean)
    $isAvailable = (bool)$input['is_available'];
    
    // Get the delivery person ID from user_id
    $stmt = $pdo->prepare("SELECT id FROM delivery_persons WHERE user_id = ?");
    $stmt->execute([$userId]);
    $deliveryPerson = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$deliveryPerson) {
        http_response_code(404);
        echo json_encode(['status' => 'error', 'message' => 'Delivery person not found']);
        exit;
    }
    
    $deliveryPersonId = $deliveryPerson['id'];
    
    // Update the delivery person's availability status
    $stmt = $pdo->prepare("UPDATE delivery_persons SET is_available = ? WHERE id = ?");
    $stmt->execute([$isAvailable ? 1 : 0, $deliveryPersonId]);
    
    // Return success response
    echo json_encode([
        'status' => 'success', 
        'message' => 'Availability status updated successfully',
        'data' => ['is_available' => $isAvailable]
    ]);
    
} catch (PDOException $e) {
    error_log("PDO Exception: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
} catch (Exception $e) {
    error_log("General Exception: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Server error: ' . $e->getMessage()]);
}