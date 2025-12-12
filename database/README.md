# Smart Bites Database Documentation

## Overview
This document provides comprehensive information about the Smart Bites database structure, setup, and usage.

## Database Schema

### Tables Structure

#### 1. `users` Table
Stores user account information.

| Column | Type | Constraints | Description |
|--------|------|-------------|-------------|
| `id` | INT | PRIMARY KEY, AUTO_INCREMENT | Unique user identifier |
| `first_name` | VARCHAR(50) | NOT NULL | User's first name |
| `last_name` | VARCHAR(50) | NOT NULL | User's last name |
| `email` | VARCHAR(100) | UNIQUE, NOT NULL | User's email address |
| `password` | VARCHAR(255) | NOT NULL | Hashed password |
| `phone` | VARCHAR(20) | NULL | User's phone number |
| `address` | TEXT | NULL | User's delivery address |
| `created_at` | TIMESTAMP | DEFAULT CURRENT_TIMESTAMP | Account creation time |
| `updated_at` | TIMESTAMP | DEFAULT CURRENT_TIMESTAMP ON UPDATE | Last update time |

#### 2. `categories` Table
Stores menu item categories.

| Column | Type | Constraints | Description |
|--------|------|-------------|-------------|
| `id` | INT | PRIMARY KEY, AUTO_INCREMENT | Unique category identifier |
| `name` | VARCHAR(50) | NOT NULL | Category name |
| `description` | TEXT | NULL | Category description |
| `image` | VARCHAR(255) | NULL | Category image path |
| `created_at` | TIMESTAMP | DEFAULT CURRENT_TIMESTAMP | Category creation time |

#### 3. `menu_items` Table
Stores menu items information.

| Column | Type | Constraints | Description |
|--------|------|-------------|-------------|
| `id` | INT | PRIMARY KEY, AUTO_INCREMENT | Unique menu item identifier |
| `name` | VARCHAR(100) | NOT NULL | Menu item name |
| `description` | TEXT | NULL | Menu item description |
| `price` | DECIMAL(10,2) | NOT NULL | Item price |
| `category_id` | INT | FOREIGN KEY | Reference to categories table |
| `image` | VARCHAR(255) | NULL | Item image path |
| `is_popular` | BOOLEAN | DEFAULT FALSE | Popular item flag |
| `is_available` | BOOLEAN | DEFAULT TRUE | Availability status |
| `preparation_time` | VARCHAR(20) | DEFAULT '20-25 min' | Preparation time |
| `rating` | DECIMAL(3,2) | DEFAULT 4.5 | Item rating |
| `created_at` | TIMESTAMP | DEFAULT CURRENT_TIMESTAMP | Item creation time |
| `updated_at` | TIMESTAMP | DEFAULT CURRENT_TIMESTAMP ON UPDATE | Last update time |

#### 4. `orders` Table
Stores order information.

| Column | Type | Constraints | Description |
|--------|------|-------------|-------------|
| `id` | INT | PRIMARY KEY, AUTO_INCREMENT | Unique order identifier |
| `user_id` | INT | FOREIGN KEY | Reference to users table |
| `total_amount` | DECIMAL(10,2) | NOT NULL | Order total amount |
| `delivery_address` | TEXT | NOT NULL | Delivery address |
| `delivery_phone` | VARCHAR(20) | NOT NULL | Delivery phone |
| `status` | ENUM | DEFAULT 'pending' | Order status (pending, preparing, ready, delivered, cancelled) |
| `payment_status` | ENUM | DEFAULT 'pending' | Payment status (pending, paid, failed) |
| `payment_method` | VARCHAR(50) | NULL | Payment method used |
| `notes` | TEXT | NULL | Order notes |
| `created_at` | TIMESTAMP | DEFAULT CURRENT_TIMESTAMP | Order creation time |
| `updated_at` | TIMESTAMP | DEFAULT CURRENT_TIMESTAMP ON UPDATE | Last update time |

#### 5. `order_items` Table
Stores individual items in each order.

| Column | Type | Constraints | Description |
|--------|------|-------------|-------------|
| `id` | INT | PRIMARY KEY, AUTO_INCREMENT | Unique order item identifier |
| `order_id` | INT | FOREIGN KEY | Reference to orders table |
| `menu_item_id` | INT | FOREIGN KEY | Reference to menu_items table |
| `quantity` | INT | NOT NULL | Item quantity |
| `price` | DECIMAL(10,2) | NOT NULL | Item price at time of order |
| `created_at` | TIMESTAMP | DEFAULT CURRENT_TIMESTAMP | Order item creation time |

#### 6. `restaurants` Table
Stores restaurant information.

| Column | Type | Constraints | Description |
|--------|------|-------------|-------------|
| `id` | INT | PRIMARY KEY, AUTO_INCREMENT | Unique restaurant identifier |
| `name` | VARCHAR(100) | NOT NULL | Restaurant name |
| `description` | TEXT | NULL | Restaurant description |
| `address` | TEXT | NOT NULL | Restaurant address |
| `phone` | VARCHAR(20) | NULL | Restaurant phone |
| `email` | VARCHAR(100) | NULL | Restaurant email |
| `opening_hours` | TEXT | NULL | Opening hours |
| `rating` | DECIMAL(3,2) | DEFAULT 0 | Restaurant rating |
| `image` | VARCHAR(255) | NULL | Restaurant image path |
| `is_active` | BOOLEAN | DEFAULT TRUE | Active status |
| `created_at` | TIMESTAMP | DEFAULT CURRENT_TIMESTAMP | Restaurant creation time |

## Database Setup

### Prerequisites
- MySQL 5.7+ or MariaDB 10.2+
- PHP 7.4+ with PDO extension
- Web server (Apache/Nginx)

### Installation Steps

1. **Create Database**
   ```sql
   CREATE DATABASE smart_bites;
   USE smart_bites;
   ```

2. **Run SQL Script**
   ```bash
   mysql -u root -p smart_bites < database/smart_bites.sql
   ```

3. **Configure Database Connection**
   Edit `php/config.php` with your database credentials:
   ```php
   define('DB_HOST', 'localhost');
   define('DB_USER', 'your_username');
   define('DB_PASS', 'your_password');
   define('DB_NAME', 'smart_bites');
   ```

4. **Test Connection**
   ```php
   <?php
   require_once 'php/config.php';
   $pdo = getDBConnection();
   echo "Database connection successful!";
   ?>
   ```

## Sample Data

The database comes pre-populated with:

- **8 Categories**: Appetizers, Main Courses, Pizza, Burgers, Pasta, Salads, Desserts, Beverages
- **30+ Menu Items**: Various dishes across all categories
- **2 Sample Users**: john@example.com / jane@example.com (password: password123)
- **1 Restaurant**: Smart Bites Restaurant
- **3 Sample Orders**: For testing purposes

## Database Views

### 1. `popular_menu_items`
Shows all popular and available menu items with category names.

### 2. `order_summary`
Provides order overview with user information and item counts.

## Stored Procedures

### 1. `GetPopularItems(limit_count INT)`
Retrieves popular menu items with optional limit.

### 2. `GetUserOrders(user_id INT, limit_count INT)`
Retrieves orders for a specific user with optional limit.

### 3. `SearchMenuItems(search_term VARCHAR(100))`
Searches menu items by name, description, or category.

## Indexes

Performance indexes are created on:
- `menu_items.category_id`
- `menu_items.is_popular`
- `menu_items.is_available`
- `orders.user_id`
- `orders.status`
- `orders.created_at`
- `order_items.order_id`
- `users.email`

## API Endpoints

### Menu API (`php/api/menu.php`)

| Action | Method | Parameters | Description |
|--------|--------|------------|-------------|
| `list` | GET | `category_id`, `limit` | Get all menu items |
| `popular` | GET | `limit` | Get popular items |
| `category` | GET | `category` | Get items by category |
| `search` | GET | `q` | Search items |

### Orders API (`php/api/orders.php`)

| Action | Method | Parameters | Description |
|--------|--------|------------|-------------|
| `create` | POST | JSON body | Create new order |
| `list` | GET | `limit`, `offset` | Get user orders |
| `details` | GET | `order_id` | Get order details |
| `update` | PUT | JSON body | Update order status |
| `track` | GET | `order_id` | Track order |

## Database Utilities

The `database/database_utils.php` file provides:

### DatabaseUtils Class Methods
- `getCategories()` - Get all categories
- `getMenuItemsByCategory()` - Get items by category
- `getPopularItems()` - Get popular items
- `searchMenuItems()` - Search items
- `getUserOrders()` - Get user orders
- `createOrder()` - Create new order
- `updateOrderStatus()` - Update order status
- `createUser()` - Create new user
- `verifyUser()` - Verify user credentials
- `getOrderStats()` - Get order statistics

### Helper Functions
- `formatPrice()` - Format price display
- `formatDate()` - Format date display
- `getOrderStatusBadge()` - Get status badge HTML
- `getPaymentStatusBadge()` - Get payment status badge HTML
- `validateEmail()` - Validate email format
- `sanitizeInput()` - Sanitize user input
- `generateOrderNumber()` - Generate order number
- `calculateDeliveryTime()` - Calculate estimated delivery time

## Security Features

1. **Password Hashing**: All passwords are hashed using PHP's `password_hash()`
2. **Prepared Statements**: All database queries use prepared statements to prevent SQL injection
3. **Input Sanitization**: User inputs are sanitized before database operations
4. **Session Management**: Secure session handling for user authentication

## Backup and Maintenance

### Backup Database
```bash
mysqldump -u root -p smart_bites > backup_$(date +%Y%m%d_%H%M%S).sql
```

### Restore Database
```bash
mysql -u root -p smart_bites < backup_file.sql
```

### Regular Maintenance
```sql
-- Optimize tables
OPTIMIZE TABLE users, categories, menu_items, orders, order_items, restaurants;

-- Analyze tables
ANALYZE TABLE users, categories, menu_items, orders, order_items, restaurants;
```

## Troubleshooting

### Common Issues

1. **Connection Failed**
   - Check database credentials in `php/config.php`
   - Ensure MySQL service is running
   - Verify database exists

2. **Permission Denied**
   - Check MySQL user permissions
   - Ensure user has access to `smart_bites` database

3. **Table Not Found**
   - Run the SQL setup script again
   - Check if database was created properly

### Performance Tips

1. **Use Indexes**: The database includes optimized indexes for common queries
2. **Limit Results**: Use LIMIT clauses for large result sets
3. **Cache Queries**: Consider implementing query caching for frequently accessed data
4. **Regular Maintenance**: Run OPTIMIZE and ANALYZE commands regularly

## Support

For database-related issues:
1. Check the error logs
2. Verify database connectivity
3. Ensure all tables exist and have proper structure
4. Test with sample data provided

## Version History

- **v1.0**: Initial database schema with basic tables
- **v1.1**: Added indexes and views for performance
- **v1.2**: Added stored procedures and utility functions
- **v1.3**: Enhanced security features and sample data 