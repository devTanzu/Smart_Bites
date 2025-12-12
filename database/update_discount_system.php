<?php
// Apply discount tables updates
require_once '../php/config.php';

try {
    $pdo = getDBConnection();
    
    // Read the SQL file
    $sql = file_get_contents(__DIR__ . '/update_discount_tables.sql');
    
    // Execute each statement
    $pdo->exec($sql);
    
    echo "<h3>Discount table updates applied successfully!</h3>";
    echo "<p>Added discount fields to categories and menu_items tables.</p>";
    echo "<p>Updated coupons table to support different discount scopes.</p>";
    echo "<p>Created view for easier menu item price calculations.</p>";
    echo "<p><a href='../restaurant-admin.php'>Return to admin dashboard</a></p>";
    
} catch (PDOException $e) {
    echo "<h3>Error applying discount table updates</h3>";
    echo "<p>Error: " . $e->getMessage() . "</p>";
}
?>