-- ============================================================
-- database.sql
-- Unified schema for Kopibara (Customer, Kiosk, & Admin/Staff)
-- ============================================================

CREATE DATABASE IF NOT EXISTS kopibara_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE kopibara_db;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS inventory_logs;
DROP TABLE IF EXISTS inventory_items;
DROP TABLE IF EXISTS order_items;
DROP TABLE IF EXISTS orders;
DROP TABLE IF EXISTS promotions;
DROP TABLE IF EXISTS product_addons;
DROP TABLE IF EXISTS products;
DROP TABLE IF EXISTS categories;
DROP TABLE IF EXISTS users;
SET FOREIGN_KEY_CHECKS = 1;

-- 1. Users (Customers, Staff, & Admins)
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    phone VARCHAR(30) DEFAULT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('customer', 'staff', 'admin') NOT NULL DEFAULT 'customer',
    status ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 2. Categories
CREATE TABLE categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(80) NOT NULL,
    slug VARCHAR(80) NOT NULL UNIQUE,
    icon VARCHAR(50) DEFAULT 'coffee',
    sort_order INT DEFAULT 0,
    is_active TINYINT(1) NOT NULL DEFAULT 1
);

-- 3. Products
CREATE TABLE products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    category_id INT NOT NULL,
    name VARCHAR(120) NOT NULL,
    slug VARCHAR(120) NOT NULL UNIQUE,
    description TEXT,
    base_price DECIMAL(10,2) NOT NULL,
    image_path VARCHAR(255) DEFAULT '',
    image_focus VARCHAR(20) NOT NULL DEFAULT '50% 50%',
    is_bestseller TINYINT(1) NOT NULL DEFAULT 0,
    is_featured TINYINT(1) NOT NULL DEFAULT 0,
    is_available TINYINT(1) NOT NULL DEFAULT 1,
    is_customizable TINYINT(1) NOT NULL DEFAULT 1,
    prep_minutes INT NOT NULL DEFAULT 6,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE
);

-- 4. Product Add-ons
CREATE TABLE product_addons (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1
);

-- 5. Promotions
CREATE TABLE promotions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(40) NOT NULL UNIQUE,
    title VARCHAR(120) NOT NULL,
    subtitle VARCHAR(255) DEFAULT '',
    discount_percent INT NOT NULL DEFAULT 10,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 6. Orders
CREATE TABLE orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_number VARCHAR(30) NOT NULL UNIQUE,
    user_id INT DEFAULT NULL,
    customer_name VARCHAR(120) NOT NULL,
    customer_email VARCHAR(150) NOT NULL,
    customer_phone VARCHAR(30) NOT NULL,
    order_source ENUM('online', 'kiosk') NOT NULL DEFAULT 'online',
    order_type ENUM('pickup', 'dine_in') NOT NULL DEFAULT 'pickup',
    payment_method ENUM('cash', 'qr_ewallet', 'card') NOT NULL DEFAULT 'cash',
    payment_status ENUM('pending', 'paid', 'refunded') NOT NULL DEFAULT 'pending',
    order_status ENUM('pending', 'accepted', 'preparing', 'ready', 'completed', 'cancelled', 'rejected') NOT NULL DEFAULT 'pending',
    subtotal DECIMAL(10,2) NOT NULL,
    discount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    total DECIMAL(10,2) NOT NULL,
    promo_code VARCHAR(40) DEFAULT NULL,
    notes TEXT,
    estimated_prep_minutes INT NOT NULL DEFAULT 10,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

-- 7. Order Items
CREATE TABLE order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    product_id INT DEFAULT NULL,
    product_name VARCHAR(120) NOT NULL,
    size VARCHAR(30) DEFAULT 'Regular',
    sugar_level VARCHAR(20) DEFAULT '100%',
    ice_level VARCHAR(30) DEFAULT 'Regular Ice',
    addons_json TEXT,
    unit_price DECIMAL(10,2) NOT NULL,
    quantity INT NOT NULL DEFAULT 1,
    line_total DECIMAL(10,2) NOT NULL,
    notes TEXT,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL
);

-- 8. Inventory Items (Module 12)
CREATE TABLE inventory_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    category VARCHAR(80) NOT NULL DEFAULT 'Ingredients',
    unit VARCHAR(30) NOT NULL DEFAULT 'pcs',
    current_stock DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    reorder_level DECIMAL(10,2) NOT NULL DEFAULT 10.00,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- 9. Inventory Stock-In / Stock-Out Logs (Module 12)
CREATE TABLE inventory_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    item_id INT NOT NULL,
    user_id INT DEFAULT NULL,
    action_type ENUM('stock_in', 'stock_out', 'adjustment') NOT NULL,
    quantity DECIMAL(10,2) NOT NULL,
    notes VARCHAR(255) DEFAULT '',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (item_id) REFERENCES inventory_items(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

-- ============================================================
-- SEED DATA
-- ============================================================

-- Default Admin & Staff Accounts (Password for both: admin123)
INSERT INTO users (name, email, phone, password_hash, role, status) VALUES
('Capy Owner', 'admin@kopibara.ph', '+63 917 100 0001', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 'active'),
('Barista Leo', 'staff@kopibara.ph', '+63 917 100 0002', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'staff', 'active');

INSERT INTO categories (name, slug, icon, sort_order, is_active) VALUES
('Coffee', 'coffee', 'coffee', 1, 1),
('Non-Coffee', 'non-coffee', 'cup', 2, 1),
('Food', 'food', 'utensils', 3, 1),
('Desserts', 'desserts', 'cake', 4, 1);

INSERT INTO products (category_id, name, slug, description, base_price, is_bestseller, is_featured, is_available, is_customizable, prep_minutes) VALUES
(1, 'Caramel Dream', 'caramel-dream', 'A smooth blend of signature espresso, caramel, and creamy milk topped with sweet drizzle.', 130.00, 1, 1, 1, 1, 6),
(1, 'Americano', 'americano', 'Bold and clean signature espresso pulled over purified water.', 100.00, 0, 1, 1, 1, 4),
(1, 'Iced Latte', 'iced-latte', 'Chilled double espresso layered over velvety cold milk.', 120.00, 1, 1, 1, 1, 5),
(1, 'Cappuccino', 'cappuccino', 'Rich espresso balanced with steamed milk and airy microfoam.', 120.00, 0, 1, 1, 1, 6),
(1, 'Mocha', 'mocha', 'Dark cocoa blended with espresso and steamed milk.', 130.00, 0, 1, 1, 1, 6),
(1, 'Caramel Macchiato', 'caramel-macchiato', 'Layered vanilla milk marked with espresso and golden caramel.', 140.00, 0, 1, 1, 1, 6),
(2, 'Matcha Latte', 'matcha-latte', 'Ceremonial-grade Uji matcha whisked with creamy milk.', 140.00, 1, 1, 1, 1, 5),
(2, 'Strawberry Milk', 'strawberry-milk', 'House-made berry compote swirled into fresh cold milk.', 125.00, 0, 0, 1, 1, 4),
(3, 'Kopi Club Sandwich', 'kopi-club-sandwich', 'Toasted brioche layered with smoked ham, egg, lettuce, and house aioli.', 185.00, 0, 1, 1, 0, 12),
(3, 'Truffle Pasta', 'truffle-pasta', 'Creamy parmesan fettuccine finished with aromatic black truffle oil.', 220.00, 0, 0, 0, 0, 15),
(4, 'Burnt Basque Cheesecake', 'basque-cheesecake', 'Caramelized crust with a luscious, melt-in-your-mouth creamy center.', 160.00, 0, 1, 1, 0, 3),
(4, 'Capy-Croissant', 'capy-croissant', 'Flaky butter croissant dipped in warm chocolate hazelnut glaze.', 110.00, 0, 0, 1, 0, 4);

INSERT INTO product_addons (name, price, is_active) VALUES
('Extra Espresso Shot', 30.00, 1),
('Oat Milk Upgrade', 35.00, 1),
('Whipped Cream', 20.00, 1),
('Caramel Drizzle', 15.00, 1),
('Brown Sugar Pearls', 25.00, 1);

INSERT INTO promotions (code, title, subtitle, discount_percent, is_active) VALUES
('CAPY10', 'Cozy Welcome Treat', 'Take 10% off your first Kopibara order today.', 10, 1);

INSERT INTO inventory_items (name, category, unit, current_stock, reorder_level) VALUES
('Arabica Espresso Beans', 'Coffee & Tea', 'kg', 12.50, 5.00),
('Uji Matcha Powder', 'Coffee & Tea', 'g', 450.00, 500.00),
('Fresh Full Cream Milk', 'Dairy & Alt', 'L', 24.00, 10.00),
('Oat Milk', 'Dairy & Alt', 'L', 6.00, 8.00),
('Caramel Sauce', 'Syrups', 'bottles', 8.00, 3.00),
('16oz Clear Cups', 'Packaging', 'pcs', 320.00, 100.00);