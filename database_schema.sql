-- Sports Rental System Database Schema
-- admin@sportrent.com
-- password: admin123
CREATE DATABASE IF NOT EXISTS sports_rental_db;
USE sports_rental_db;

-- Users table
CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    phone VARCHAR(15),
    address TEXT,
    is_admin BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Categories table
CREATE TABLE categories (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(50) NOT NULL,
    sport_type ENUM('cricket', 'football', 'badminton', 'tennis', 'basketball', 'other') NOT NULL,
    description TEXT,
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Products table
CREATE TABLE products (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    category_id INT,
    brand VARCHAR(50),
    image VARCHAR(255),
    
    -- Rental information
    is_rentable BOOLEAN DEFAULT TRUE,
    rental_price_daily DECIMAL(10,2),
    security_deposit DECIMAL(10,2) DEFAULT 0,
    
    -- Purchase information
    purchase_price DECIMAL(10,2),
    
    -- Inventory
    quantity_available INT DEFAULT 0,
    condition_status ENUM('new', 'excellent', 'good', 'fair') DEFAULT 'good',
    
    -- Status
    featured BOOLEAN DEFAULT FALSE,
    status ENUM('active', 'inactive', 'maintenance') DEFAULT 'active',
    
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (category_id) REFERENCES categories(id)
);

-- Orders table (for purchases)
CREATE TABLE orders (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT,
    order_number VARCHAR(20) UNIQUE NOT NULL,
    total_amount DECIMAL(10,2) NOT NULL,
    status ENUM('pending', 'processing', 'shipped', 'delivered', 'cancelled') DEFAULT 'pending',
    shipping_address TEXT,
    payment_method VARCHAR(50),
    payment_status ENUM('pending', 'completed', 'failed') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (user_id) REFERENCES users(id)
);

-- Order items table
CREATE TABLE order_items (
    id INT PRIMARY KEY AUTO_INCREMENT,
    order_id INT,
    product_id INT,
    quantity INT NOT NULL,
    unit_price DECIMAL(10,2) NOT NULL,
    total_price DECIMAL(10,2) NOT NULL,
    
    FOREIGN KEY (order_id) REFERENCES orders(id),
    FOREIGN KEY (product_id) REFERENCES products(id)
);

-- Rentals table
CREATE TABLE rentals (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT,
    rental_number VARCHAR(20) UNIQUE NOT NULL,
    rental_start_date DATE NOT NULL,
    rental_end_date DATE NOT NULL,
    total_days INT NOT NULL,
    total_amount DECIMAL(10,2) NOT NULL,
    security_deposit DECIMAL(10,2) DEFAULT 0,
    status ENUM('pending', 'confirmed', 'active', 'completed', 'cancelled', 'overdue') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (user_id) REFERENCES users(id)
);

-- Rental items table
CREATE TABLE rental_items (
    id INT PRIMARY KEY AUTO_INCREMENT,
    rental_id INT,
    product_id INT,
    quantity INT NOT NULL,
    daily_rate DECIMAL(10,2) NOT NULL,
    total_amount DECIMAL(10,2) NOT NULL,
    
    FOREIGN KEY (rental_id) REFERENCES rentals(id),
    FOREIGN KEY (product_id) REFERENCES products(id)
);

-- Reviews table
CREATE TABLE reviews (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT,
    product_id INT,
    order_id INT,
    rating INT CHECK (rating >= 1 AND rating <= 5),
    title VARCHAR(200),
    comment TEXT,
    status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (product_id) REFERENCES products(id),
    FOREIGN KEY (order_id) REFERENCES orders(id)
);

-- Return requests table
CREATE TABLE return_requests (
    id INT PRIMARY KEY AUTO_INCREMENT,
    order_id INT,
    user_id INT,
    reason TEXT NOT NULL,
    images TEXT, -- JSON array of image paths
    status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (order_id) REFERENCES orders(id),
    FOREIGN KEY (user_id) REFERENCES users(id)
);

-- Equipment availability table
CREATE TABLE equipment_availability (
    id INT PRIMARY KEY AUTO_INCREMENT,
    product_id INT,
    date DATE NOT NULL,
    available_quantity INT NOT NULL,
    booked_quantity INT DEFAULT 0,
    
    FOREIGN KEY (product_id) REFERENCES products(id),
    UNIQUE KEY unique_product_date (product_id, date)
);

-- Insert sample data
INSERT INTO categories (name, sport_type, description) VALUES
('Cricket Bats', 'cricket', 'Professional cricket bats'),
('Cricket Balls', 'cricket', 'Leather cricket balls'),
('Football', 'football', 'Professional footballs'),
('Badminton Rackets', 'badminton', 'Carbon fiber badminton rackets'),
('Tennis Rackets', 'tennis', 'Professional tennis rackets');

INSERT INTO products (name, description, category_id, brand, is_rentable, rental_price_daily, purchase_price, quantity_available, condition_status, featured) VALUES
('Professional Cricket Bat', 'English willow cricket bat, perfect for professional play', 1, 'SG', TRUE, 200, 4500, 10, 'excellent', TRUE),
('Leather Cricket Ball', 'Professional grade leather cricket ball', 2, 'Kookaburra', TRUE, 50, 800, 25, 'good', TRUE),
('Football F100', 'FIFA approved professional football', 3, 'Nike', TRUE, 150, 2500, 15, 'new', TRUE),
('Carbon Badminton Racket', 'Lightweight carbon fiber badminton racket', 4, 'Yonex', TRUE, 100, 1800, 20, 'excellent', TRUE),
('Professional Tennis Racket', 'Graphite tennis racket for advanced players', 5, 'Wilson', TRUE, 180, 3200, 8, 'good', TRUE);

-- Create admin user (password: admin123)
INSERT INTO users (name, email, password, phone, address, is_admin) VALUES
('Admin User', 'admin@sportrent.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '9876543210', 'Admin Address', TRUE);