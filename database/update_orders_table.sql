ALTER TABLE orders 
ADD subtotal DECIMAL(10,2) DEFAULT 0.00 AFTER total_amount,
ADD tax DECIMAL(10,2) DEFAULT 0.00 AFTER subtotal,
ADD delivery_fee DECIMAL(10,2) DEFAULT 0.00 AFTER tax,
ADD discount DECIMAL(10,2) DEFAULT 0.00 AFTER delivery_fee;

-- Create trigger to update payment status when order is delivered
DELIMITER //
CREATE TRIGGER IF NOT EXISTS update_payment_on_delivery
BEFORE UPDATE ON orders
FOR EACH ROW
BEGIN
    IF NEW.status = 'delivered' THEN
        SET NEW.payment_status = 'paid';
    END IF;
END //
DELIMITER ;