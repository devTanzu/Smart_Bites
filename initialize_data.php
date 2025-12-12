<?php
// This script runs the sample data initialization and redirects back to the dashboard
header('Content-Type: text/html');

// Set the path to the API endpoint
$apiEndpoint = '../php/api/init_sample_data.php';

// Make the API call
$ch = curl_init($apiEndpoint);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
$response = curl_exec($ch);
curl_close($ch);

// Output debug information
echo "<!DOCTYPE html>
<html>
<head>
    <title>Initializing Sample Data</title>
    <meta http-equiv='refresh' content='3;url=super-admin-dashboard.php'>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        .container { max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #ddd; border-radius: 5px; }
        .success { color: green; }
        .error { color: red; }
        pre { background: #f5f5f5; padding: 10px; border-radius: 3px; overflow: auto; }
    </style>
</head>
<body>
    <div class='container'>
        <h1>Initializing Sample Data</h1>";

if ($response) {
    $data = json_decode($response, true);
    if ($data && isset($data['success']) && $data['success']) {
        echo "<p class='success'>Sample data initialized successfully!</p>";
        if (isset($data['counts'])) {
            echo "<p>The following data is now available:</p>
            <ul>
                <li>Restaurants: {$data['counts']['restaurants']}</li>
                <li>Users: {$data['counts']['users']}</li>
                <li>Orders: {$data['counts']['orders']}</li>
                <li>Reviews: {$data['counts']['reviews']}</li>
            </ul>";
        }
    } else {
        echo "<p class='error'>Error initializing data: " . ($data['message'] ?? 'Unknown error') . "</p>";
    }
    echo "<pre>" . htmlspecialchars($response) . "</pre>";
} else {
    echo "<p class='error'>Failed to call the API endpoint</p>";
}

echo "<p>Redirecting to dashboard in 3 seconds...</p>
    </div>
</body>
</html>";
?>