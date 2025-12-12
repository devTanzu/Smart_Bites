-- Add delivery_person_id to orders table for delivery assignment
ALTER TABLE orders 
ADD COLUMN delivery_person_id INT DEFAULT NULL AFTER status,
ADD COLUMN assigned_at TIMESTAMP NULL AFTER delivery_person_id,
ADD FOREIGN KEY (delivery_person_id) REFERENCES delivery_persons(id) ON DELETE SET NULL;

-- Update status enum to include 'assigned' status
ALTER TABLE orders 
MODIFY COLUMN status ENUM('pending', 'preparing', 'ready', 'assigned', 'out_for_delivery', 'delivered', 'cancelled') DEFAULT 'pending';