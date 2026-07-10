CREATE DATABASE IF NOT EXISTS foodhub;
USE foodhub;

-- =========================
-- USERS TABLE
-- =========================
CREATE TABLE users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email_id VARCHAR(100) UNIQUE NOT NULL,
    phone VARCHAR(15),
    password VARCHAR(255) NOT NULL,
    address TEXT,
    city VARCHAR(50),
    postal_code VARCHAR(10),
    profile_image VARCHAR(255),
    is_active TINYINT DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_email (email_id),
    INDEX idx_phone (phone)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =========================
-- ADMIN/STAFF TABLE
-- =========================
CREATE TABLE admin_users (
    admin_id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'staff') DEFAULT 'staff',
    is_active TINYINT DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =========================
-- RESTAURANTS TABLE
-- =========================
CREATE TABLE restaurants (
    restaurant_id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    description TEXT,
    phone VARCHAR(15),
    email VARCHAR(100),
    address VARCHAR(255),
    city VARCHAR(50),
    latitude DECIMAL(10, 8),
    longitude DECIMAL(11, 8),
    delivery_fee DECIMAL(10,2) DEFAULT 50,
    delivery_time_min INT DEFAULT 30,
    delivery_time_max INT DEFAULT 60,
    logo_image VARCHAR(255),
    cover_image VARCHAR(255),
    rating DECIMAL(3,2) DEFAULT 5.0,
    total_reviews INT DEFAULT 0,
    is_active TINYINT DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_city (city),
    INDEX idx_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =========================
-- CATEGORIES TABLE
-- =========================
CREATE TABLE categories (
    category_id INT AUTO_INCREMENT PRIMARY KEY,
    restaurant_id INT,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    image VARCHAR(255),
    display_order INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (restaurant_id) REFERENCES restaurants(restaurant_id) ON DELETE CASCADE,
    INDEX idx_restaurant (restaurant_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =========================
-- FOODS/MENU ITEMS TABLE
-- =========================
CREATE TABLE foods (
    food_id INT AUTO_INCREMENT PRIMARY KEY,
    restaurant_id INT NOT NULL,
    category_id INT,
    name VARCHAR(150) NOT NULL,
    description TEXT,
    price DECIMAL(10,2) NOT NULL,
    discount_price DECIMAL(10,2),
    image VARCHAR(255),
    is_vegetarian TINYINT DEFAULT 0,
    is_vegan TINYINT DEFAULT 0,
    is_spicy TINYINT DEFAULT 0,
    availability TINYINT DEFAULT 1,
    rating DECIMAL(3,2) DEFAULT 5.0,
    total_reviews INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (restaurant_id) REFERENCES restaurants(restaurant_id) ON DELETE CASCADE,
    FOREIGN KEY (category_id) REFERENCES categories(category_id) ON DELETE SET NULL,
    INDEX idx_restaurant (restaurant_id),
    INDEX idx_category (category_id),
    INDEX idx_availability (availability)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =========================
-- ORDERS TABLE
-- =========================
CREATE TABLE orders (
    order_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    restaurant_id INT NOT NULL,
    order_number VARCHAR(20) UNIQUE NOT NULL,
    customer_name VARCHAR(100) NOT NULL,
    customer_phone VARCHAR(15) NOT NULL,
    delivery_address TEXT NOT NULL,
    delivery_city VARCHAR(50),
    delivery_instructions TEXT,
    subtotal DECIMAL(10,2) NOT NULL,
    delivery_fee DECIMAL(10,2) DEFAULT 0,
    discount DECIMAL(10,2) DEFAULT 0,
    tax DECIMAL(10,2) DEFAULT 0,
    total_amount DECIMAL(10,2) NOT NULL,
    payment_method ENUM('cash', 'card', 'online') DEFAULT 'cash',
    payment_status ENUM('pending', 'completed', 'failed') DEFAULT 'pending',
    order_status ENUM('pending', 'confirmed', 'preparing', 'ready', 'on_the_way', 'delivered', 'cancelled') DEFAULT 'pending',
    estimated_delivery_time INT,
    actual_delivery_time DATETIME,
    special_instructions TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (restaurant_id) REFERENCES restaurants(restaurant_id) ON DELETE CASCADE,
    INDEX idx_user (user_id),
    INDEX idx_restaurant (restaurant_id),
    INDEX idx_status (order_status),
    INDEX idx_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =========================
-- ORDER ITEMS TABLE
-- =========================
CREATE TABLE order_items (
    order_item_id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    food_id INT NOT NULL,
    quantity INT NOT NULL DEFAULT 1,
    unit_price DECIMAL(10,2) NOT NULL,
    special_instructions TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id) REFERENCES orders(order_id) ON DELETE CASCADE,
    FOREIGN KEY (food_id) REFERENCES foods(food_id) ON DELETE CASCADE,
    INDEX idx_order (order_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =========================
-- CART TABLE
-- =========================
CREATE TABLE cart (
    cart_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    restaurant_id INT NOT NULL,
    food_id INT NOT NULL,
    quantity INT NOT NULL DEFAULT 1,
    added_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (restaurant_id) REFERENCES restaurants(restaurant_id) ON DELETE CASCADE,
    FOREIGN KEY (food_id) REFERENCES foods(food_id) ON DELETE CASCADE,
    UNIQUE KEY unique_cart_item (user_id, food_id),
    INDEX idx_user (user_id),
    INDEX idx_restaurant (restaurant_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =========================
-- REVIEWS TABLE
-- =========================
CREATE TABLE reviews (
    review_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    food_id INT NOT NULL,
    restaurant_id INT NOT NULL,
    order_id INT,
    rating INT NOT NULL CHECK (rating >= 1 AND rating <= 5),
    comment TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (food_id) REFERENCES foods(food_id) ON DELETE CASCADE,
    FOREIGN KEY (restaurant_id) REFERENCES restaurants(restaurant_id) ON DELETE CASCADE,
    FOREIGN KEY (order_id) REFERENCES orders(order_id) ON DELETE SET NULL,
    INDEX idx_food (food_id),
    INDEX idx_restaurant (restaurant_id),
    INDEX idx_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =========================
-- PAYMENTS TABLE
-- =========================
CREATE TABLE payments (
    payment_id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    user_id INT NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    payment_method ENUM('cash', 'card', 'online') DEFAULT 'cash',
    transaction_id VARCHAR(100),
    payment_status ENUM('pending', 'completed', 'failed', 'refunded') DEFAULT 'pending',
    gateway_response TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id) REFERENCES orders(order_id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    INDEX idx_order (order_id),
    INDEX idx_status (payment_status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =========================
-- NOTIFICATIONS TABLE
-- =========================
CREATE TABLE notifications (
    notification_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    order_id INT,
    title VARCHAR(255),
    message TEXT NOT NULL,
    type ENUM('order', 'promo', 'system') DEFAULT 'order',
    is_read TINYINT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (order_id) REFERENCES orders(order_id) ON DELETE SET NULL,
    INDEX idx_user (user_id),
    INDEX idx_read (is_read)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =========================
-- DELIVERY AREAS TABLE
-- =========================
CREATE TABLE delivery_areas (
    area_id INT AUTO_INCREMENT PRIMARY KEY,
    restaurant_id INT NOT NULL,
    area_name VARCHAR(100),
    delivery_fee DECIMAL(10,2),
    is_active TINYINT DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (restaurant_id) REFERENCES restaurants(restaurant_id) ON DELETE CASCADE,
    INDEX idx_restaurant (restaurant_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =========================
-- PROMO CODES TABLE
-- =========================
CREATE TABLE promo_codes (
    promo_id INT AUTO_INCREMENT PRIMARY KEY,
    restaurant_id INT,
    code VARCHAR(50) UNIQUE NOT NULL,
    description TEXT,
    discount_type ENUM('percentage', 'fixed') DEFAULT 'percentage',
    discount_value DECIMAL(10,2) NOT NULL,
    max_uses INT,
    current_uses INT DEFAULT 0,
    min_order_amount DECIMAL(10,2) DEFAULT 0,
    valid_from DATE,
    valid_until DATE,
    is_active TINYINT DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (restaurant_id) REFERENCES restaurants(restaurant_id) ON DELETE CASCADE,
    INDEX idx_code (code),
    INDEX idx_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =========================
-- SAMPLE DATA
-- =========================
-- Admin User
INSERT INTO admin_users (name, email, password, role) VALUES 
('Admin', 'admin@foodhub.com', '$2y$10$MU8.6DyLJVcJbD6mXNKRNOy9qMX0UDHaQ/KkxYXU9J9xt7V6E3TW2', 'admin');

-- Sample Restaurants
INSERT INTO restaurants (name, description, phone, email, address, city, delivery_fee, delivery_time_min, delivery_time_max, rating) VALUES
('The Pizza Palace', 'Italian pizzas and pastas', '9800123456', 'pizza@foodhub.com', 'Thamel, Kathmandu', 'Kathmandu', 50, 30, 50, 4.5),
('Momo House', 'Traditional Nepali momos', '9800234567', 'momo@foodhub.com', 'Durbar Marg, Kathmandu', 'Kathmandu', 40, 20, 40, 4.8),
('Burger Station', 'Fast food burgers and fries', '9800345678', 'burger@foodhub.com', 'New Road, Kathmandu', 'Kathmandu', 50, 25, 45, 4.3),
('Biryani King', 'Authentic biryani and curries', '9800456789', 'biryani@foodhub.com', 'Patan, Lalitpur', 'Lalitpur', 60, 35, 55, 4.6);

-- Sample Categories
INSERT INTO categories (restaurant_id, name, display_order) VALUES
(1, 'Pizzas', 1), (1, 'Pastas', 2), (1, 'Sides', 3),
(2, 'Momos', 1), (2, 'Dumplings', 2),
(3, 'Burgers', 1), (3, 'Fries', 2), (3, 'Drinks', 3),
(4, 'Biryani', 1), (4, 'Curries', 2), (4, 'Breads', 3);

-- Sample Foods
INSERT INTO foods (restaurant_id, category_id, name, description, price, image, is_vegetarian, rating) VALUES
(1, 1, 'Margherita Pizza', 'Classic cheese pizza with fresh basil', 400, 'margherita.jpg', 1, 4.7),
(1, 1, 'Pepperoni Pizza', 'Pizza with pepperoni and mozzarella', 500, 'pepperoni.jpg', 0, 4.6),
(1, 2, 'Spaghetti Carbonara', 'Classic Italian pasta with creamy sauce', 380, 'carbonara.jpg', 1, 4.8),
(2, 4, 'Chicken Momo', 'Steamed chicken momos', 120, 'momo.jpg', 0, 4.9),
(2, 4, 'Vegetable Momo', 'Steamed vegetable momos', 100, 'veg_momo.jpg', 1, 4.8),
(3, 6, 'Classic Burger', 'Beef burger with all toppings', 250, 'burger.jpg', 0, 4.5),
(3, 7, 'Crispy Fries', 'Golden crispy french fries', 120, 'fries.jpg', 1, 4.4),
(4, 9, 'Chicken Biryani', 'Fragrant chicken biryani', 350, 'biryani.jpg', 0, 4.7),
(4, 10, 'Butter Chicken', 'Creamy butter chicken curry', 320, 'butter_chicken.jpg', 0, 4.6);

-- Sample Users
INSERT INTO users (name, email_id, phone, password, address, city) VALUES
('John Doe', 'john@example.com', '9841234567', '$2y$10$MU8.6DyLJVcJbD6mXNKRNOy9qMX0UDHaQ/KkxYXU9J9xt7V6E3TW2', 'Thamel, Kathmandu', 'Kathmandu'),
('Jane Smith', 'jane@example.com', '9842345678', '$2y$10$MU8.6DyLJVcJbD6mXNKRNOy9qMX0UDHaQ/KkxYXU9J9xt7V6E3TW2', 'Patan, Lalitpur', 'Lalitpur');