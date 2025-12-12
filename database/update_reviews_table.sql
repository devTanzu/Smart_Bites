-- Update reviews table to ensure all necessary fields exist

-- Check if title column exists and add it if needed
SELECT COUNT(*) INTO @titleExists 
FROM INFORMATION_SCHEMA.COLUMNS 
WHERE TABLE_SCHEMA = DATABASE() 
AND TABLE_NAME = 'reviews' 
AND COLUMN_NAME = 'title';

-- Add title column if it doesn't exist
SET @addTitleSQL = CONCAT('ALTER TABLE reviews ADD COLUMN title VARCHAR(255) NULL AFTER rating');

-- Only execute if the title column doesn't exist
PREPARE stmt FROM @addTitleSQL;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Make sure review_text is NOT NULL
ALTER TABLE reviews MODIFY COLUMN review_text TEXT NOT NULL;

-- Make sure review_type has the correct enum values and default
ALTER TABLE reviews MODIFY COLUMN review_type ENUM('restaurant', 'food', 'delivery') DEFAULT 'restaurant' NOT NULL;

-- Check if status column exists
SELECT COUNT(*) INTO @statusExists 
FROM INFORMATION_SCHEMA.COLUMNS 
WHERE TABLE_SCHEMA = DATABASE() 
AND TABLE_NAME = 'reviews' 
AND COLUMN_NAME = 'status';

-- Check if is_approved column exists
SELECT COUNT(*) INTO @isApprovedExists 
FROM INFORMATION_SCHEMA.COLUMNS 
WHERE TABLE_SCHEMA = DATABASE() 
AND TABLE_NAME = 'reviews' 
AND COLUMN_NAME = 'is_approved';

-- Add status column if neither column exists
SET @addStatusSQL = CONCAT('ALTER TABLE reviews ADD COLUMN status ENUM("pending", "approved", "rejected") DEFAULT "approved"');

-- Execute only if neither status nor is_approved exists
PREPARE stmt FROM @addStatusSQL;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Create index on user_id if it doesn't exist
SET @createUserIdIndexSQL = CONCAT('CREATE INDEX idx_reviews_user_id ON reviews(user_id)');

PREPARE stmt FROM @createUserIdIndexSQL;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Create index on order_id if it doesn't exist
SET @createOrderIdIndexSQL = CONCAT('CREATE INDEX idx_reviews_order_id ON reviews(order_id)');

PREPARE stmt FROM @createOrderIdIndexSQL;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;