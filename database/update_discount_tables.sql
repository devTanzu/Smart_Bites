-- Add discount fields to categories table
ALTER TABLE categories 
ADD COLUMN discount_percent DECIMAL(5,2) DEFAULT NULL AFTER description,
ADD COLUMN discount_active BOOLEAN DEFAULT FALSE AFTER discount_percent;

-- Add discount fields to menu_items table
ALTER TABLE menu_items 
ADD COLUMN discount_percent DECIMAL(5,2) DEFAULT NULL AFTER price,
ADD COLUMN discount_active BOOLEAN DEFAULT FALSE AFTER discount_percent;

-- Update coupons table to support flat, category-wise, and item-wise discounts
ALTER TABLE coupons 
ADD COLUMN discount_scope ENUM('flat', 'category', 'item') NOT NULL DEFAULT 'flat' AFTER discount_value,
ADD COLUMN target_id INT DEFAULT NULL AFTER discount_scope,
ADD INDEX (discount_scope, target_id);

-- Create a view for easier menu item pricing
CREATE OR REPLACE VIEW view_menu_item_prices AS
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
    categories c ON m.category_id = c.id;