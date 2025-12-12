<?php
// Update discount system to support both percentage and fixed amount discounts
require_once 'php/config.php';

try {
    $pdo = getDBConnection();
    
    // Check if discount_type column already exists
    $checkColumn1 = $pdo->query("SHOW COLUMNS FROM categories LIKE 'discount_type'");
    $columnExists1 = $checkColumn1->fetchColumn();
    
    $checkColumn2 = $pdo->query("SHOW COLUMNS FROM menu_items LIKE 'discount_type'");
    $columnExists2 = $checkColumn2->fetchColumn();
    
    $changes = false;
    
    // Add discount_type column to categories table if it doesn't exist
    if (!$columnExists1) {
        $pdo->exec("ALTER TABLE categories 
            MODIFY COLUMN discount_percent DECIMAL(10,2) DEFAULT 0 COMMENT 'Used for both percentage and fixed amount',
            ADD COLUMN discount_type ENUM('percentage', 'fixed') NOT NULL DEFAULT 'percentage' AFTER discount_percent");
        $changes = true;
    }
    
    // Add discount_type column to menu_items table if it doesn't exist
    if (!$columnExists2) {
        $pdo->exec("ALTER TABLE menu_items 
            MODIFY COLUMN discount_percent DECIMAL(10,2) DEFAULT 0 COMMENT 'Used for both percentage and fixed amount',
            ADD COLUMN discount_type ENUM('percentage', 'fixed') NOT NULL DEFAULT 'percentage' AFTER discount_percent");
        $changes = true;
    }
    
    // Update view_menu_item_prices to support fixed amount discounts
    $pdo->exec("DROP VIEW IF EXISTS view_menu_item_prices");
    $pdo->exec("CREATE VIEW view_menu_item_prices AS
        SELECT 
            m.id,
            m.name,
            m.price as original_price,
            c.id as category_id,
            c.name as category_name,
            CASE 
                WHEN m.discount_active = TRUE AND m.discount_type = 'percentage' THEN 
                    ROUND(m.price - (m.price * m.discount_percent / 100), 2)
                WHEN m.discount_active = TRUE AND m.discount_type = 'fixed' THEN 
                    GREATEST(ROUND(m.price - m.discount_percent, 2), 0)
                WHEN c.discount_active = TRUE AND c.discount_type = 'percentage' THEN 
                    ROUND(m.price - (m.price * c.discount_percent / 100), 2)
                WHEN c.discount_active = TRUE AND c.discount_type = 'fixed' THEN 
                    GREATEST(ROUND(m.price - c.discount_percent, 2), 0)
                ELSE m.price
            END as discounted_price,
            CASE 
                WHEN m.discount_active = TRUE AND m.discount_type = 'percentage' THEN 
                    CONCAT(m.discount_percent, '%')
                WHEN m.discount_active = TRUE AND m.discount_type = 'fixed' THEN 
                    CONCAT('tk', m.discount_percent)
                WHEN c.discount_active = TRUE AND c.discount_type = 'percentage' THEN 
                    CONCAT(c.discount_percent, '%')
                WHEN c.discount_active = TRUE AND c.discount_type = 'fixed' THEN 
                    CONCAT('tk', c.discount_percent)
                ELSE NULL
            END as discount_display,
            CASE 
                WHEN m.discount_active = TRUE THEN 'item'
                WHEN c.discount_active = TRUE THEN 'category'
                ELSE NULL
            END as discount_source
        FROM 
            menu_items m
        LEFT JOIN 
            categories c ON m.category_id = c.id");
    
    echo "<div style='font-family: Arial, sans-serif; max-width: 800px; margin: 50px auto; padding: 20px; border: 1px solid #ddd; border-radius: 8px;'>";
    
    if ($changes) {
        echo "<h2 style='color: #4CAF50;'>Database Updated Successfully!</h2>";
        echo "<p>The discount system has been updated to support both percentage and fixed amount discounts.</p>";
    } else {
        echo "<h2 style='color: #2196F3;'>No Database Changes Needed</h2>";
        echo "<p>The discount system already supports both percentage and fixed amount discounts.</p>";
    }
    
    echo "<p>The view_menu_item_prices has been updated to handle both discount types.</p>";
    echo "<p><a href='restaurant-admin.php' style='background-color: #4CAF50; color: white; padding: 10px 15px; text-decoration: none; border-radius: 4px;'>Return to Admin Dashboard</a></p>";
    echo "</div>";
    
} catch (PDOException $e) {
    echo "<div style='font-family: Arial, sans-serif; max-width: 800px; margin: 50px auto; padding: 20px; border: 1px solid #ddd; border-radius: 8px;'>";
    echo "<h2 style='color: #F44336;'>Error Updating Database</h2>";
    echo "<p>An error occurred while updating the database:</p>";
    echo "<p><code>" . $e->getMessage() . "</code></p>";
    echo "<p><a href='restaurant-admin.php' style='background-color: #2196F3; color: white; padding: 10px 15px; text-decoration: none; border-radius: 4px;'>Return to Admin Dashboard</a></p>";
    echo "</div>";
}
?>