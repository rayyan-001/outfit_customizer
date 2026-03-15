-- ============================================================
-- Online Outfit Customizer System - Database Schema
-- Compatible with MySQL 5.7+ / MariaDB 10.3+
-- ============================================================

CREATE DATABASE IF NOT EXISTS outfit_customizer CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE outfit_customizer;

-- ============================================================
-- TABLE: admin
-- ============================================================
CREATE TABLE IF NOT EXISTS admin (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(120) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_admin_email (email)
) ENGINE=InnoDB;

-- ============================================================
-- TABLE: users
-- ============================================================
CREATE TABLE IF NOT EXISTS users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(120) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    phone VARCHAR(20) DEFAULT NULL,
    address TEXT DEFAULT NULL,
    city VARCHAR(60) DEFAULT NULL,
    country VARCHAR(60) DEFAULT NULL,
    avatar VARCHAR(255) DEFAULT NULL,
    status ENUM('active','banned') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_users_email (email),
    INDEX idx_users_status (status)
) ENGINE=InnoDB;

-- ============================================================
-- TABLE: categories
-- ============================================================
CREATE TABLE IF NOT EXISTS categories (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(80) NOT NULL UNIQUE,
    slug VARCHAR(80) NOT NULL UNIQUE,
    description TEXT DEFAULT NULL,
    image VARCHAR(255) DEFAULT NULL,
    sort_order INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_categories_slug (slug)
) ENGINE=InnoDB;

-- ============================================================
-- TABLE: products
-- ============================================================
CREATE TABLE IF NOT EXISTS products (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    category_id INT UNSIGNED NOT NULL,
    name VARCHAR(120) NOT NULL,
    slug VARCHAR(120) NOT NULL UNIQUE,
    description TEXT DEFAULT NULL,
    base_price DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    base_image VARCHAR(255) DEFAULT NULL,
    available_colors JSON DEFAULT NULL,
    available_sizes JSON DEFAULT NULL,
    stock INT DEFAULT 100,
    featured TINYINT(1) DEFAULT 0,
    status ENUM('active','inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE,
    INDEX idx_products_category (category_id),
    INDEX idx_products_status (status),
    INDEX idx_products_featured (featured)
) ENGINE=InnoDB;

-- ============================================================
-- TABLE: customizations
-- ============================================================
CREATE TABLE IF NOT EXISTS customizations (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    product_id INT UNSIGNED NOT NULL,
    selected_color VARCHAR(30) DEFAULT NULL,
    selected_size VARCHAR(10) DEFAULT NULL,
    custom_text VARCHAR(255) DEFAULT NULL,
    text_color VARCHAR(30) DEFAULT '#000000',
    text_font VARCHAR(60) DEFAULT 'Arial',
    text_position VARCHAR(30) DEFAULT 'center',
    logo_path VARCHAR(255) DEFAULT NULL,
    logo_x INT DEFAULT 0,
    logo_y INT DEFAULT 0,
    logo_width INT DEFAULT 100,
    logo_height INT DEFAULT 100,
    canvas_data LONGTEXT DEFAULT NULL,
    preview_image VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    INDEX idx_custom_user (user_id),
    INDEX idx_custom_product (product_id)
) ENGINE=InnoDB;

-- ============================================================
-- TABLE: cart
-- ============================================================
CREATE TABLE IF NOT EXISTS cart (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    product_id INT UNSIGNED NOT NULL,
    customization_id INT UNSIGNED DEFAULT NULL,
    quantity INT NOT NULL DEFAULT 1,
    unit_price DECIMAL(10,2) NOT NULL,
    added_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    FOREIGN KEY (customization_id) REFERENCES customizations(id) ON DELETE SET NULL,
    INDEX idx_cart_user (user_id)
) ENGINE=InnoDB;

-- ============================================================
-- TABLE: orders
-- ============================================================
CREATE TABLE IF NOT EXISTS orders (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    order_number VARCHAR(30) NOT NULL UNIQUE,
    subtotal DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    shipping_cost DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    total_amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    shipping_name VARCHAR(100) NOT NULL,
    shipping_email VARCHAR(120) NOT NULL,
    shipping_phone VARCHAR(20) DEFAULT NULL,
    shipping_address TEXT NOT NULL,
    shipping_city VARCHAR(60) NOT NULL,
    shipping_country VARCHAR(60) NOT NULL,
    payment_method VARCHAR(40) DEFAULT 'cod',
    payment_status ENUM('pending','paid','failed') DEFAULT 'pending',
    order_status ENUM('pending','confirmed','processing','shipped','delivered','cancelled') DEFAULT 'pending',
    notes TEXT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_orders_user (user_id),
    INDEX idx_orders_status (order_status),
    INDEX idx_orders_number (order_number)
) ENGINE=InnoDB;

-- ============================================================
-- TABLE: order_items
-- ============================================================
CREATE TABLE IF NOT EXISTS order_items (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_id INT UNSIGNED NOT NULL,
    product_id INT UNSIGNED NOT NULL,
    customization_id INT UNSIGNED DEFAULT NULL,
    product_name VARCHAR(120) NOT NULL,
    quantity INT NOT NULL DEFAULT 1,
    unit_price DECIMAL(10,2) NOT NULL,
    subtotal DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    FOREIGN KEY (customization_id) REFERENCES customizations(id) ON DELETE SET NULL,
    INDEX idx_oitems_order (order_id)
) ENGINE=InnoDB;

-- ============================================================
-- TABLE: uploads (track all file uploads)
-- ============================================================
CREATE TABLE IF NOT EXISTS uploads (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED DEFAULT NULL,
    original_name VARCHAR(255) NOT NULL,
    stored_name VARCHAR(255) NOT NULL,
    file_type VARCHAR(30) NOT NULL,
    file_size INT NOT NULL,
    upload_type ENUM('logo','product_image','avatar') DEFAULT 'logo',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_uploads_user (user_id),
    INDEX idx_uploads_type (upload_type)
) ENGINE=InnoDB;

-- ============================================================
-- SEED DATA
-- ============================================================

-- Default admin (password: Admin@123)
INSERT INTO admin (username, email, password, full_name) VALUES
('admin', 'admin@outfitcustomizer.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'System Administrator');

-- Categories
INSERT INTO categories (name, slug, description, sort_order) VALUES
('T-Shirts', 't-shirts', 'Classic and custom printed t-shirts for all occasions', 1),
('Hoodies', 'hoodies', 'Comfortable hoodies with custom designs', 2),
('Jackets', 'jackets', 'Stylish jackets with personalization options', 3),
('Polo Shirts', 'polo-shirts', 'Professional polo shirts with custom branding', 4);

-- Products
INSERT INTO products (category_id, name, slug, description, base_price, available_colors, available_sizes, featured, status) VALUES
(1, 'Classic Crew Tee', 'classic-crew-tee', 'Our best-selling classic crew neck t-shirt. Soft 100% cotton, perfect for printing.', 19.99,
 '["#FFFFFF","#000000","#FF4444","#4444FF","#44AA44","#FFAA00","#AA44AA","#44AAAA","#FF8800","#888888"]',
 '["XS","S","M","L","XL","XXL"]', 1, 'active'),
(1, 'Premium V-Neck Tee', 'premium-v-neck-tee', 'Lightweight V-neck t-shirt with a modern cut. Ideal for custom text and logos.', 24.99,
 '["#FFFFFF","#000000","#FF4444","#4444FF","#44AA44","#FFAA00","#888888","#FFCCCC"]',
 '["XS","S","M","L","XL","XXL"]', 1, 'active'),
(2, 'Pullover Hoodie', 'pullover-hoodie', 'Warm and cozy pullover hoodie with kangaroo pocket. Great for custom embroidery.', 44.99,
 '["#FFFFFF","#000000","#333333","#4444FF","#FF4444","#888888","#44AA44"]',
 '["S","M","L","XL","XXL"]', 1, 'active'),
(2, 'Zip-Up Hoodie', 'zip-up-hoodie', 'Full zip hoodie with two side pockets. Premium fleece material for all-season comfort.', 54.99,
 '["#000000","#333333","#4444FF","#FF4444","#888888","#44AA44","#FFAA00"]',
 '["S","M","L","XL","XXL"]', 0, 'active'),
(3, 'Bomber Jacket', 'bomber-jacket', 'Stylish bomber jacket with ribbed collar and cuffs. Perfect for team branding.', 89.99,
 '["#000000","#333333","#4444FF","#888888","#8B4513","#556B2F"]',
 '["S","M","L","XL","XXL"]', 1, 'active'),
(3, 'Varsity Jacket', 'varsity-jacket', 'Classic varsity jacket with leather-look sleeves. The ultimate team jacket.', 99.99,
 '["#000000","#4444FF","#FF4444","#FFAA00","#44AA44"]',
 '["S","M","L","XL","XXL"]', 1, 'active'),
(4, 'Classic Polo', 'classic-polo', 'Crisp polo shirt perfect for corporate branding and team uniforms.', 34.99,
 '["#FFFFFF","#000000","#4444FF","#FF4444","#44AA44","#888888","#FFAA00"]',
 '["XS","S","M","L","XL","XXL"]', 0, 'active');
