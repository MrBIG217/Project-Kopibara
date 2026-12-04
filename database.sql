-- database.sql
CREATE DATABASE IF NOT EXISTS kopibara_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE kopibara_db;

-- 1. Users (Customers & Future Admin/Staff Kiosk Roles)
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(120) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    phone VARCHAR(30) DEFAULT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('customer', 'staff', 'admin') DEFAULT 'customer',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 2. Categories
CREATE TABLE categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(80) NOT NULL,
    slug VARCHAR(80) NOT NULL UNIQUE,
    icon VARCHAR(50) DEFAULT 'coffee',
    sort_order INT DEFAULT 0
);

-- 3. Products
CREATE TABLE products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    category_id INT NOT NULL,
    name VARCHAR(120) NOT NULL,
    slug VARCHAR(120) NOT NULL UNIQUE,
    description TEXT,
    price DECIMAL(10,2) NOT NULL,
    image VARCHAR(255) DEFAULT '',
    is_bestseller TINYINT(1) DEFAULT 0,
    is_featured TINYINT(1) DEFAULT 0,
    is_available TINYINT(1) DEFAULT 1,
    has_drink_options TINYINT(1) DEFAULT 1,
    prep_time_mins INT DEFAULT 8,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE
);

-- 4. Add-ons / Extras
CREATE TABLE addons (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    is_available TINYINT(1) DEFAULT 1
);

-- 5. Orders
CREATE TABLE orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_ref VARCHAR(30) NOT NULL UNIQUE,
    user_id INT DEFAULT NULL,
    customer_name VARCHAR(120) NOT NULL,
    customer_email VARCHAR(150) NOT NULL,
    customer_phone VARCHAR(30) NOT NULL,
    order_type ENUM('pickup', 'dine_in', 'kiosk') DEFAULT 'pickup',
    table_number VARCHAR(20) DEFAULT NULL,
    payment_method ENUM('cash', 'gcash', 'maya', 'card') DEFAULT 'cash',
    subtotal DECIMAL(10,2) NOT NULL,
    total_amount DECIMAL(10,2) NOT NULL,
    status ENUM('pending', 'preparing', 'ready', 'completed', 'cancelled') DEFAULT 'pending',
    est_prep_mins INT DEFAULT 12,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

-- 6. Order Items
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
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL
);

-- SEED DATA
INSERT INTO categories (name, slug, icon, sort_order) VALUES
('Coffee', 'coffee', 'coffee', 1),
('Non-Coffee', 'non-coffee', 'cup', 2),
('Food', 'food', 'utensils', 3),
('Desserts', 'desserts', 'cake', 4),
('Add-Ons', 'add-ons', 'plus', 5);

INSERT INTO products (category_id, name, slug, description, price, is_bestseller, is_featured, is_available, has_drink_options, prep_time_mins) VALUES
(1, 'Caramel Dream', 'caramel-dream', 'A perfect blend of espresso, caramel, and creamy milk topped with whipped drizzle.', 130.00, 1, 1, 1, 1, 6),
(1, 'Americano', 'americano', 'Bold and smooth signature espresso pulled over purified water.', 100.00, 0, 1, 1, 1, 4),
(1, 'Iced Latte', 'iced-latte', 'Chilled perfection with double espresso and velvety cold milk.', 120.00, 0, 1, 1, 1, 5),
(1, 'Cappuccino', 'cappuccino', 'A classic favorite with rich espresso, steamed milk, and airy microfoam.', 120.00, 0, 1, 1, 1, 6),
(1, 'Mocha', 'mocha', 'Chocolate meets coffee in a comforting dark cocoa espresso blend.', 130.00, 0, 1, 1, 1, 6),
(1, 'Caramel Macchiato', 'caramel-macchiato', 'Sweet, bold, and smooth layered vanilla milk marked with espresso and caramel.', 140.00, 0, 1, 1, 1, 6),
(2, 'Matcha Latte', 'matcha-latte', 'Earthy and refreshing ceremonial-grade Uji matcha whisked with creamy milk.', 140.00, 0, 1, 1, 1, 5),
(2, 'Strawberry Milk', 'strawberry-milk', 'House-made berry compote swirled into fresh cold milk.', 125.00, 0, 0, 1, 1, 4),
(3, 'Kopi Club Sandwich', 'kopi-club-sandwich', 'Toasted brioche layered with smoked ham, egg, lettuce, and house aioli.', 185.00, 0, 1, 1, 0, 12),
(3, 'Truffle Pasta', 'truffle-pasta', 'Creamy parmesan fettuccine finished with aromatic black truffle oil.', 220.00, 0, 0, 0, 0, 15),
(4, 'Burnt Basque Cheesecake', 'basque-cheesecake', 'Caramelized crust with a luscious, melt-in-your-mouth creamy center.', 160.00, 0, 1, 1, 0, 3),
(4, 'Capy-Croissant', 'capy-croissant', 'Flaky butter croissant dipped in warm chocolate hazelnut glaze.', 110.00, 0, 0, 1, 0, 4);

INSERT INTO addons (name, price) VALUES
('Extra Espresso Shot', 30.00),
('Oat Milk Upgrade', 35.00),
('Whipped Cream', 20.00),
('Caramel Drizzle', 15.00),
('Brown Sugar Pearls', 25.00);