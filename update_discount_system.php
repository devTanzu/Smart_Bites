<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Update Discount System - Smart Bites</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <div class="container mt-5">
        <div class="row">
            <div class="col-md-8 mx-auto">
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h3>Smart Bites - Update Discount System</h3>
                    </div>
                    <div class="card-body">
                        <div class="alert alert-info">
                            <strong>Information:</strong> This script will update your database to support the discount system.
                        </div>
                        
                        <?php
                        // Execute the SQL file
                        require_once 'php/config.php';
                        
                        try {
                            $pdo = getDBConnection();
                            
                            // Check if columns already exist (to avoid errors if run multiple times)
                            $checkColumn = $pdo->query("SHOW COLUMNS FROM categories LIKE 'discount_percent'");
                            $columnExists = $checkColumn->fetchColumn();
                            
                            if ($columnExists) {
                                echo '<div class="alert alert-warning">
                                    Discount columns already exist in the database. No changes were made.
                                </div>';
                            } else {
                                // Add discount fields to categories table
                                $pdo->exec("ALTER TABLE categories 
                                    ADD COLUMN discount_percent DECIMAL(5,2) DEFAULT NULL AFTER description,
                                    ADD COLUMN discount_active BOOLEAN DEFAULT FALSE AFTER discount_percent");
                                
                                // Add discount fields to menu_items table  
                                $pdo->exec("ALTER TABLE menu_items 
                                    ADD COLUMN discount_percent DECIMAL(5,2) DEFAULT NULL AFTER price,
                                    ADD COLUMN discount_active BOOLEAN DEFAULT FALSE AFTER discount_percent");
                                
                                // Update coupons table to support flat, category-wise, and item-wise discounts
                                $pdo->exec("ALTER TABLE coupons 
                                    ADD COLUMN discount_scope ENUM('flat', 'category', 'item') NOT NULL DEFAULT 'flat' AFTER discount_value,
                                    ADD COLUMN target_id INT DEFAULT NULL AFTER discount_scope,
                                    ADD INDEX (discount_scope, target_id)");
                                
                                echo '<div class="alert alert-success">
                                    <h4>Database updated successfully!</h4>
                                    <p>The following changes have been applied:</p>
                                    <ul>
                                        <li>Added discount fields to categories table</li>
                                        <li>Added discount fields to menu_items table</li>
                                        <li>Updated coupons table to support different discount scopes</li>
                                    </ul>
                                </div>';
                            }
                            
                            // Check if view exists and create it
                            $checkView = $pdo->query("SHOW TABLES LIKE 'view_menu_item_prices'");
                            $viewExists = $checkView->fetchColumn();
                            
                            if (!$viewExists) {
                                $pdo->exec("CREATE VIEW view_menu_item_prices AS
                                    SELECT 
                                        m.id,
                                        m.name,
                                        m.price as original_price,
                                        c.id as category_id,
                                        c.name as category_name,
                                        CASE 
                                            WHEN m.discount_active = TRUE AND m.discount_percent IS NOT NULL THEN 
                                                ROUND(m.price - (m.price * m.discount_percent / 100), 2)
                                            WHEN c.discount_active = TRUE AND c.discount_percent IS NOT NULL THEN 
                                                ROUND(m.price - (m.price * c.discount_percent / 100), 2)
                                            ELSE m.price
                                        END as discounted_price,
                                        CASE 
                                            WHEN m.discount_active = TRUE AND m.discount_percent IS NOT NULL THEN m.discount_percent
                                            WHEN c.discount_active = TRUE AND c.discount_percent IS NOT NULL THEN c.discount_percent
                                            ELSE 0
                                        END as applied_discount_percent,
                                        CASE 
                                            WHEN m.discount_active = TRUE AND m.discount_percent IS NOT NULL THEN 'item'
                                            WHEN c.discount_active = TRUE AND c.discount_percent IS NOT NULL THEN 'category'
                                            ELSE NULL
                                        END as discount_type
                                    FROM 
                                        menu_items m
                                    LEFT JOIN 
                                        categories c ON m.category_id = c.id");
                                        
                                echo '<div class="alert alert-success">
                                    <p>Created view_menu_item_prices view for easier price calculations.</p>
                                </div>';
                            }
                            
                        } catch (PDOException $e) {
                            echo '<div class="alert alert-danger">
                                <h4>Error updating database</h4>
                                <p>' . $e->getMessage() . '</p>
                            </div>';
                        }
                        ?>
                        
                        <div class="mt-4">
                            <a href="restaurant-admin.php" class="btn btn-primary">Return to Admin Dashboard</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>