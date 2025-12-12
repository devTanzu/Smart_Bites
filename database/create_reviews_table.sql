-- Create reviews table for Smart Bites
CREATE TABLE IF NOT EXISTS reviews (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    rating INT NOT NULL CHECK (rating >= 1 AND rating <= 5),
    title VARCHAR(255) NOT NULL,
    review_text TEXT NOT NULL,
    review_type ENUM('restaurant', 'food', 'delivery') DEFAULT 'restaurant',
    order_id INT NULL,
    status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE SET NULL
);

-- Insert some sample reviews for testing
INSERT INTO reviews (user_id, rating, title, review_text, review_type, status, created_at) VALUES
(1, 5, 'Excellent food and service!', 'The pizza was absolutely delicious and the delivery was super fast. Will definitely order again!', 'restaurant', 'approved', '2024-01-15 10:30:00'),
(2, 4, 'Great food, good delivery', 'The chicken wings were crispy and flavorful. Delivery took a bit longer than expected but the food was worth the wait.', 'food', 'approved', '2024-01-14 18:45:00'),
(3, 5, 'Fast and friendly delivery', 'The delivery person was very polite and the food arrived hot and fresh. Highly recommend!', 'delivery', 'approved', '2024-01-13 20:15:00'),
(1, 4, 'Good variety of options', 'Nice menu selection and reasonable prices. The pasta was really good.', 'food', 'approved', '2024-01-12 14:20:00'),
(2, 5, 'Outstanding service', 'Quick ordering process and excellent customer service. Food quality is top-notch.', 'restaurant', 'approved', '2024-01-11 19:30:00');
