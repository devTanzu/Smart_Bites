-- Update orders table to add 'confirmed' status and additional fields for restaurant admin functionality

-- First, add the confirmed status to the enum
ALTER TABLE orders MODIFY COLUMN status ENUM('pending', 'confirmed', 'preparing', 'ready', 'delivered', 'cancelled') DEFAULT 'pending';

-- Add additional fields that may be needed for order management
ALTER TABLE orders 
ADD COLUMN IF NOT EXISTS city VARCHAR(100) AFTER delivery_address,
ADD COLUMN IF NOT EXISTS state VARCHAR(50) AFTER city,
ADD COLUMN IF NOT EXISTS zip_code VARCHAR(20) AFTER state,
ADD COLUMN IF NOT EXISTS special_instructions TEXT AFTER notes;

-- Update existing pending orders to have a more detailed status flow
-- (Optional - uncomment if you want to update existing data)
-- UPDATE orders SET status = 'pending' WHERE status = 'pending';
