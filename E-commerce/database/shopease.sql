-- ============================================================
-- ShopEase AI — Database Schema
-- ============================================================
DROP DATABASE IF EXISTS shopease;
CREATE DATABASE shopease CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE shopease;

SET FOREIGN_KEY_CHECKS = 0;
-- -------------------------------------------------------
-- USERS
-- -------------------------------------------------------
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    phone VARCHAR(20),
    address TEXT,
    city VARCHAR(80),
    role ENUM('customer','admin') DEFAULT 'customer',
    avatar VARCHAR(255) DEFAULT NULL,
    loyalty_points INT DEFAULT 0,
    email_verified TINYINT(1) DEFAULT 0,
    verification_token VARCHAR(100),
    reset_token VARCHAR(100),
    reset_expires DATETIME,
    last_login DATETIME,
    is_active TINYINT(1) DEFAULT 1,
    remember_token VARCHAR(100) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- -------------------------------------------------------
-- ADMINS (separate table for admin accounts)
-- -------------------------------------------------------
CREATE TABLE IF NOT EXISTS admins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(100) NOT NULL,
    name VARCHAR(100) DEFAULT NULL,
    email VARCHAR(255) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role VARCHAR(50) DEFAULT 'admin',
    phone VARCHAR(20),
    avatar VARCHAR(255) DEFAULT NULL,
    remember_token VARCHAR(100) DEFAULT NULL,
    reset_token VARCHAR(100) DEFAULT NULL,
    reset_expires DATETIME DEFAULT NULL,
    last_login DATETIME,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- -------------------------------------------------------
-- CATEGORIES
-- -------------------------------------------------------
CREATE TABLE IF NOT EXISTS categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    slug VARCHAR(100) UNIQUE NOT NULL,
    icon VARCHAR(50),
    image VARCHAR(255),
    parent_id INT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (parent_id) REFERENCES categories(id) ON DELETE SET NULL
);

-- -------------------------------------------------------
-- PRODUCTS
-- -------------------------------------------------------
CREATE TABLE IF NOT EXISTS products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    category_id INT,
    name VARCHAR(255) NOT NULL,
    slug VARCHAR(255) UNIQUE NOT NULL,
    description TEXT,
    short_desc VARCHAR(500),
    price DECIMAL(10,2) NOT NULL,
    sale_price DECIMAL(10,2) DEFAULT NULL,
    stock INT DEFAULT 0,
    sku VARCHAR(100) UNIQUE,
    brand VARCHAR(100),
    weight DECIMAL(8,2),
    thumbnail VARCHAR(255),
    tags VARCHAR(500),
    is_featured TINYINT(1) DEFAULT 0,
    is_active TINYINT(1) DEFAULT 1,
    views INT DEFAULT 0,
    rating_avg DECIMAL(3,2) DEFAULT 0,
    rating_count INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
);

-- -------------------------------------------------------
-- PRODUCT IMAGES
-- -------------------------------------------------------
CREATE TABLE IF NOT EXISTS product_images (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    image_path VARCHAR(255) NOT NULL,
    sort_order INT DEFAULT 0,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
);

-- -------------------------------------------------------
-- PRODUCT SPECIFICATIONS
-- -------------------------------------------------------
CREATE TABLE IF NOT EXISTS product_specs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    spec_key VARCHAR(100),
    spec_value VARCHAR(255),
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
);

-- -------------------------------------------------------
-- CART
-- -------------------------------------------------------
CREATE TABLE IF NOT EXISTS cart (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT DEFAULT 1,
    added_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_cart (user_id, product_id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
);

-- -------------------------------------------------------
-- WISHLIST
-- -------------------------------------------------------
CREATE TABLE IF NOT EXISTS wishlist (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    product_id INT NOT NULL,
    added_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_wishlist (user_id, product_id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
);

-- -------------------------------------------------------
-- COUPONS
-- -------------------------------------------------------
CREATE TABLE IF NOT EXISTS coupons (
    id INT AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(50) UNIQUE NOT NULL,
    type ENUM('percentage','fixed') DEFAULT 'percentage',
    value DECIMAL(10,2) NOT NULL,
    min_order DECIMAL(10,2) DEFAULT 0,
    max_discount DECIMAL(10,2) DEFAULT NULL,
    usage_limit INT DEFAULT NULL,
    used_count INT DEFAULT 0,
    expires_at DATETIME,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- -------------------------------------------------------
-- COUPON USAGE
-- -------------------------------------------------------
CREATE TABLE IF NOT EXISTS coupon_usage (
    id INT AUTO_INCREMENT PRIMARY KEY,
    coupon_id INT,
    user_id INT,
    order_id INT,
    used_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (coupon_id) REFERENCES coupons(id),
    FOREIGN KEY (user_id) REFERENCES users(id)
);

-- -------------------------------------------------------
-- ORDERS
-- -------------------------------------------------------
CREATE TABLE IF NOT EXISTS orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    order_number VARCHAR(20) UNIQUE NOT NULL,
    tracking_id VARCHAR(30) UNIQUE DEFAULT NULL,
    subtotal DECIMAL(10,2) NOT NULL,
    discount DECIMAL(10,2) DEFAULT 0,
    delivery_fee DECIMAL(10,2) DEFAULT 0,
    tax DECIMAL(10,2) DEFAULT 0,
    total DECIMAL(10,2) NOT NULL,
    coupon_id INT DEFAULT NULL,
    status ENUM('pending','confirmed','processing','shipped','delivered','cancelled','refunded') DEFAULT 'pending',
    payment_method ENUM('cod','card','easypaisa','jazzcash') DEFAULT 'cod',
    payment_status ENUM('pending','paid','failed','refunded') DEFAULT 'pending',
    shipping_name VARCHAR(100),
    shipping_phone VARCHAR(20),
    shipping_address TEXT,
    shipping_city VARCHAR(80),
    notes TEXT,
    estimated_delivery DATE,
    delivered_at DATETIME,
    latitude VARCHAR(20) DEFAULT NULL,
    longitude VARCHAR(20) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (coupon_id) REFERENCES coupons(id) ON DELETE SET NULL
);

-- -------------------------------------------------------
-- ORDER ITEMS
-- -------------------------------------------------------
CREATE TABLE IF NOT EXISTS order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    product_id INT DEFAULT NULL,
    product_name VARCHAR(255),
    product_price DECIMAL(10,2),
    quantity INT NOT NULL,
    total DECIMAL(10,2),
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL
);

-- -------------------------------------------------------
-- ORDER TRACKING
-- -------------------------------------------------------
CREATE TABLE IF NOT EXISTS order_tracking (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    status VARCHAR(100) NOT NULL,
    description TEXT,
    location VARCHAR(150),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
);

-- -------------------------------------------------------
-- TRACKING (main tracking reference table used by checkout)
-- -------------------------------------------------------
CREATE TABLE IF NOT EXISTS tracking (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    tracking_id VARCHAR(30) NOT NULL,
    status VARCHAR(100) NOT NULL,
    description TEXT,
    location VARCHAR(150),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
);

-- -------------------------------------------------------
-- REVIEWS
-- -------------------------------------------------------
CREATE TABLE IF NOT EXISTS reviews (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    user_id INT NOT NULL,
    order_id INT DEFAULT NULL,
    rating TINYINT NOT NULL CHECK (rating BETWEEN 1 AND 5),
    title VARCHAR(200),
    body TEXT,
    is_approved TINYINT(1) DEFAULT 1,
    helpful_count INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- -------------------------------------------------------
-- LOYALTY POINTS
-- -------------------------------------------------------
CREATE TABLE IF NOT EXISTS loyalty_transactions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    points INT NOT NULL,
    type ENUM('earn','redeem','bonus','expire') DEFAULT 'earn',
    description VARCHAR(255),
    order_id INT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- -------------------------------------------------------
-- BEHAVIOR LOG
-- -------------------------------------------------------
CREATE TABLE IF NOT EXISTS behavior_log (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT DEFAULT NULL,
    session_id VARCHAR(100),
    event_type ENUM('view','search','add_cart','purchase','wishlist','compare','register','login') NOT NULL,
    product_id INT DEFAULT NULL,
    search_query VARCHAR(255),
    page VARCHAR(100),
    ip_address VARCHAR(45),
    user_agent TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL
);

-- -------------------------------------------------------
-- ADMIN NOTIFICATIONS
-- -------------------------------------------------------
CREATE TABLE IF NOT EXISTS admin_notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    type ENUM('new_order','low_stock','new_user','new_review','fraud_alert') NOT NULL,
    title VARCHAR(255) NOT NULL,
    message TEXT,
    data JSON DEFAULT NULL,
    is_read TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- -------------------------------------------------------
-- FRAUD FLAGS
-- -------------------------------------------------------
CREATE TABLE IF NOT EXISTS fraud_flags (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    order_id INT,
    flag_type VARCHAR(100),
    severity ENUM('low','medium','high') DEFAULT 'medium',
    details TEXT,
    is_resolved TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE SET NULL
);

-- -------------------------------------------------------
-- DELIVERY ESTIMATES
-- -------------------------------------------------------
CREATE TABLE IF NOT EXISTS delivery_estimates (
    id INT AUTO_INCREMENT PRIMARY KEY,
    from_city VARCHAR(80),
    to_city VARCHAR(80),
    min_days INT DEFAULT 1,
    max_days INT DEFAULT 3,
    fee DECIMAL(10,2) DEFAULT 150.00
);

-- -------------------------------------------------------
-- CHATBOT LOGS
-- -------------------------------------------------------
CREATE TABLE IF NOT EXISTS chatbot_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT DEFAULT NULL,
    session_id VARCHAR(100),
    message TEXT,
    response TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- -------------------------------------------------------
-- EMAIL LOGS
-- -------------------------------------------------------
CREATE TABLE IF NOT EXISTS email_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    recipient VARCHAR(255) NOT NULL,
    subject VARCHAR(255) NOT NULL,
    body LONGTEXT NOT NULL,
    status ENUM('success', 'failed') NOT NULL,
    error_message TEXT DEFAULT NULL,
    sent_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ============================================================
-- SEED DATA
-- ============================================================

-- Admin account in admins table (email: shopeasesep@gmail.com, password: 3june2006shahzeb)
-- NOTE: If importing this SQL directly, run the site once via XAMPP so db.php auto-creates the admin with the correct hash.
-- Or manually update the password via phpMyAdmin after import using: UPDATE admins SET password=PASSWORD_HASH WHERE email='shopeasesep@gmail.com';
INSERT INTO admins (username, name, email, password, role) VALUES
('shopeasesep', 'ShopEase Admin', 'shopeasesep@gmail.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin');
-- IMPORTANT: After importing SQL, go to phpMyAdmin > shopease > admins table > Edit the row above
-- and update the password field by running this query instead:
-- UPDATE admins SET password='[hash]' WHERE email='shopeasesep@gmail.com';
-- The correct hash is auto-generated when you let db.php create the table (recommended method).

-- Customer users (password: Admin@123)
INSERT INTO users (name, email, password, role, email_verified) VALUES
('Shahzeb Khan', 'shahzeb@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'customer', 1),
('Moosa Ali', 'moosa@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'customer', 1),
('Sara Ahmed', 'sara@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'customer', 1),
('Ali Hassan', 'ali@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'customer', 1),
('Fatima Zahra', 'fatima@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'customer', 1);

-- Categories
INSERT INTO categories (name, slug, icon) VALUES
('Electronics', 'electronics', 'fas fa-laptop'),
('Fashion', 'fashion', 'fas fa-tshirt'),
('Home & Living', 'home-living', 'fas fa-couch'),
('Sports & Outdoor', 'sports', 'fas fa-football-ball'),
('Books & Stationery', 'books', 'fas fa-book'),
('Beauty & Health', 'beauty', 'fas fa-spa'),
('Toys & Games', 'toys', 'fas fa-gamepad'),
('Groceries', 'groceries', 'fas fa-shopping-basket');

-- Products
INSERT INTO products (category_id, name, slug, description, short_desc, price, sale_price, stock, sku, brand, is_featured, rating_avg, rating_count, thumbnail, tags) VALUES
(1, 'Samsung Galaxy S24 Ultra', 'samsung-galaxy-s24-ultra', 'The Samsung Galaxy S24 Ultra is the ultimate smartphone with AI-powered features, 200MP camera, and Snapdragon 8 Gen 3 processor. Experience the future of mobile photography and productivity.', 'AI-powered flagship smartphone with 200MP camera', 289999.00, 259999.00, 45, 'SKU-001', 'Samsung', 1, 4.8, 124, 'https://images.unsplash.com/photo-1610945415295-d9bbf067e59c?w=500', 'smartphone,samsung,android,5g'),
(1, 'Apple MacBook Pro M3', 'apple-macbook-pro-m3', 'Supercharged by the M3 chip, MacBook Pro delivers exceptional performance for demanding workflows. With up to 22 hours of battery life and a stunning Liquid Retina XDR display.', 'Professional laptop with Apple M3 chip', 499999.00, 449999.00, 20, 'SKU-002', 'Apple', 1, 4.9, 89, 'https://images.unsplash.com/photo-1517336714731-489689fd1ca8?w=500', 'laptop,apple,macbook,m3'),
(1, 'Sony WH-1000XM5 Headphones', 'sony-wh-1000xm5', 'Industry-leading noise canceling with Auto NC Optimizer. Crystal clear hands-free calling with Precise Voice Pickup Technology. 30-hour battery life.', 'Premium noise-canceling wireless headphones', 84999.00, 69999.00, 75, 'SKU-003', 'Sony', 1, 4.7, 203, 'https://images.unsplash.com/photo-1505740420928-5e560c06d30e?w=500', 'headphones,sony,wireless,noise-canceling'),
(1, 'iPad Pro 12.9" M2', 'ipad-pro-12-m2', 'The ultimate iPad experience with the M2 chip. Featuring a stunning Liquid Retina XDR display, ProMotion technology, and support for Apple Pencil and Magic Keyboard.', 'Professional tablet with M2 chip', 259999.00, 239999.00, 30, 'SKU-004', 'Apple', 0, 4.8, 67, 'https://images.unsplash.com/photo-1544244015-0df4b3ffc6b0?w=500', 'tablet,ipad,apple,m2'),
(1, 'Dell XPS 15 OLED', 'dell-xps-15-oled', 'Stunning OLED display with InfinityEdge design. Intel Core i9, 32GB RAM, 1TB SSD. The perfect machine for creators and professionals.', 'Premium OLED laptop for creators', 389999.00, 359999.00, 15, 'SKU-005', 'Dell', 0, 4.6, 45, 'https://images.unsplash.com/photo-1593642632559-0c6d3fc62b89?w=500', 'laptop,dell,oled,creator'),
(2, 'Nike Air Max 270', 'nike-air-max-270', 'The Nike Air Max 270 delivers unrivaled, all-day comfort. The design draws inspiration from the Air Max 93 and Air Max 180.', 'Premium lifestyle sneakers with Max Air cushioning', 22999.00, 18999.00, 120, 'SKU-006', 'Nike', 1, 4.5, 312, 'https://images.unsplash.com/photo-1542291026-7eec264c27ff?w=500', 'shoes,nike,airmax,sneakers'),
(2, 'Levi\'s 501 Original Jeans', 'levis-501-original', 'The original and most iconic Levi\'s jeans. Button fly, straight leg, 100% cotton denim that gets better with every wash.', 'Classic straight-leg denim jeans', 8999.00, 6999.00, 200, 'SKU-007', 'Levi\'s', 0, 4.4, 567, 'https://images.unsplash.com/photo-1542272604-787c3835535d?w=500', 'jeans,levis,denim,fashion'),
(3, 'Dyson V15 Detect Vacuum', 'dyson-v15-detect', 'The most powerful cordless vacuum. Laser Dust Detection reveals hidden dust, LCD screen shows real-time particle count. Up to 60 minutes of run time.', 'Most powerful cordless vacuum cleaner', 129999.00, 109999.00, 25, 'SKU-008', 'Dyson', 1, 4.7, 89, 'https://images.unsplash.com/photo-1558618666-fcd25c85cd64?w=500', 'vacuum,dyson,cordless,home'),
(4, 'Adidas Ultraboost 22', 'adidas-ultraboost-22', 'Energized running with Boost midsole technology. Lightweight Primeknit upper, Continental rubber outsole for superior grip in any condition.', 'High-performance running shoes', 29999.00, 24999.00, 85, 'SKU-009', 'Adidas', 0, 4.6, 245, 'https://images.unsplash.com/photo-1608231387042-66d1773070a5?w=500', 'running,adidas,ultraboost,sports'),
(6, 'La Mer Moisturizing Cream', 'la-mer-moisturizing-cream', 'The iconic Crème de la Mer with the legendary Miracle Broth. Transforms dry, rough skin to a softer, smoother, more radiant complexion.', 'Luxury moisturizing skincare cream', 49999.00, 44999.00, 40, 'SKU-010', 'La Mer', 0, 4.9, 156, 'https://images.unsplash.com/photo-1556228578-8c89e6adf883?w=500', 'skincare,luxury,beauty,cream'),
(1, 'DJI Mavic 3 Pro Drone', 'dji-mavic-3-pro', 'Triple-camera system with Hasselblad color, 46-min flight time, omnidirectional obstacle sensing. Professional aerial photography at its finest.', 'Professional tri-camera drone', 399999.00, 369999.00, 12, 'SKU-011', 'DJI', 1, 4.8, 78, 'https://images.unsplash.com/photo-1473968512647-3e447244af8f?w=500', 'drone,dji,aerial,photography'),
(1, 'GoPro HERO12 Black', 'gopro-hero12-black', '5.3K60 + 4K120 video, HyperSmooth 6.0 stabilization, waterproof to 33ft, voice control, and 27MP photos. Your adventure, perfected.', 'Ultimate action camera 5.3K', 79999.00, 69999.00, 55, 'SKU-012', 'GoPro', 0, 4.6, 134, 'https://images.unsplash.com/photo-1526170375885-4d8ecf77b99f?w=500', 'gopro,action,camera,adventure');

-- Additional Products
INSERT INTO products (category_id, name, slug, description, short_desc, price, sale_price, stock, sku, brand, is_featured, rating_avg, rating_count, thumbnail, tags) VALUES

-- Electronics (category_id = 1)
(1, 'Apple iPhone 15 Pro Max', 'apple-iphone-15-pro-max', 'The iPhone 15 Pro Max features a titanium design, A17 Pro chip, and the most advanced iPhone camera system ever. With a 48MP main camera, 5x optical zoom, and Action Button, this is the ultimate iPhone.', 'Titanium iPhone with A17 Pro chip & 5x zoom', 399999.00, 369999.00, 35, 'SKU-013', 'Apple', 1, 4.9, 287, 'https://images.unsplash.com/photo-1695048133142-1a20484d2569?w=500', 'iphone,apple,smartphone,5g,titanium'),
(1, 'Samsung 65" QLED 4K Smart TV', 'samsung-65-qled-4k-tv', 'Experience breathtaking picture quality with Quantum Dot technology. Neo QLED 4K with AI upscaling, Dolby Atmos, and Smart Hub integration for all your streaming needs.', '65-inch QLED 4K Smart TV with AI upscaling', 349999.00, 299999.00, 18, 'SKU-014', 'Samsung', 1, 4.7, 143, 'https://images.unsplash.com/photo-1593359677879-a4bb92f4834c?w=500', 'tv,samsung,qled,4k,smart-tv'),
(1, 'Apple Watch Series 9', 'apple-watch-series-9', 'The Apple Watch Series 9 features the new S9 chip, Double Tap gesture, Always-On Retina display, and advanced health sensors. Track your fitness, ECG, blood oxygen and more.', 'Advanced smartwatch with Double Tap & health sensors', 89999.00, 79999.00, 60, 'SKU-015', 'Apple', 0, 4.8, 198, 'https://images.unsplash.com/photo-1546868871-7041f2a55e12?w=500', 'smartwatch,apple,watch,fitness,health'),
(1, 'Logitech MX Master 3S Mouse', 'logitech-mx-master-3s', 'The MX Master 3S is the ultimate wireless mouse for professionals. Ultra-fast MagSpeed scrolling, 8K DPI sensor, quiet clicks, and multi-device connectivity via Bluetooth.', 'Professional wireless mouse with MagSpeed scroll', 19999.00, 16999.00, 150, 'SKU-016', 'Logitech', 0, 4.7, 412, 'https://images.unsplash.com/photo-1527864550417-7fd91fc51a46?w=500', 'mouse,logitech,wireless,productivity'),
(1, 'Samsung Galaxy Tab S9 Ultra', 'samsung-galaxy-tab-s9-ultra', 'The Galaxy Tab S9 Ultra features a massive 14.6-inch Dynamic AMOLED 2X display, Snapdragon 8 Gen 2, and S Pen included. The most powerful Android tablet ever made.', 'Flagship Android tablet with 14.6" AMOLED display', 219999.00, 199999.00, 22, 'SKU-017', 'Samsung', 0, 4.7, 94, 'https://images.unsplash.com/photo-1561154464-82e9adf32764?w=500', 'tablet,samsung,android,s-pen,amoled'),
(1, 'Sony PlayStation 5', 'sony-playstation-5', 'Experience lightning-fast loading with ultra-high speed SSD, deeper immersion with haptic feedback, adaptive triggers and 3D Audio. Play PS5 games in stunning 4K.', 'Next-gen gaming console with DualSense controller', 149999.00, 139999.00, 10, 'SKU-018', 'Sony', 1, 4.9, 567, 'https://images.unsplash.com/photo-1607853202273-797f1c22a38e?w=500', 'ps5,playstation,sony,gaming,console'),
(1, 'JBL Charge 5 Bluetooth Speaker', 'jbl-charge-5-bluetooth-speaker', 'Powerful portable speaker with 20 hours of playtime. IP67 waterproof and dustproof, built-in powerbank, JBL PartyBoost to pair multiple speakers. Punchy bass wherever you go.', 'Waterproof portable speaker with 20hr battery', 22999.00, 18999.00, 90, 'SKU-019', 'JBL', 0, 4.6, 334, 'https://images.unsplash.com/photo-1608043152269-423dbba4e7e1?w=500', 'speaker,jbl,bluetooth,waterproof,portable'),
(1, 'Kindle Paperwhite 11th Gen', 'kindle-paperwhite-11th-gen', 'The thinnest, lightest Paperwhite ever with a flush-front design, 300 ppi glare-free display, and up to 10 weeks of battery. Waterproof so you can read anywhere.', 'Waterproof e-reader with 300 ppi display', 18999.00, 15999.00, 75, 'SKU-020', 'Amazon', 0, 4.6, 221, 'https://images.unsplash.com/photo-1544716278-ca5e3f4abd8c?w=500', 'kindle,ebook,amazon,reader,waterproof'),

-- Fashion (category_id = 2)
(2, 'Adidas Originals Superstar', 'adidas-originals-superstar', 'The iconic shell-toe sneaker that started it all. Leather upper, rubber shell toe cap, and classic 3-Stripes design. A timeless classic reborn for every generation.', 'Iconic shell-toe leather sneakers', 16999.00, 13999.00, 180, 'SKU-021', 'Adidas', 0, 4.5, 489, 'https://images.unsplash.com/photo-1543370012-b8d8b7b5f5b8?w=500', 'sneakers,adidas,originals,classic,leather'),
(2, 'Polo Ralph Lauren Classic Fit Shirt', 'polo-ralph-lauren-classic-shirt', 'The iconic Polo shirt in soft cotton pique. Ribbed collar and sleeve cuffs, two-button placket, and embroidered Polo pony. A wardrobe essential that never goes out of style.', 'Classic cotton pique polo shirt', 12999.00, 9999.00, 250, 'SKU-022', 'Ralph Lauren', 0, 4.4, 302, 'https://images.unsplash.com/photo-1586363104862-3a5e2ab60d99?w=500', 'polo,shirt,ralph-lauren,fashion,cotton'),
(2, 'Ray-Ban Aviator Sunglasses', 'ray-ban-aviator-classic', 'The original aviator sunglasses worn by pilots and celebrities alike since 1937. Crystal green lenses, gold metal frame, and G-15 lens technology for perfect color rendition.', 'Classic gold aviator with crystal green lenses', 24999.00, 21999.00, 65, 'SKU-023', 'Ray-Ban', 1, 4.8, 267, 'https://images.unsplash.com/photo-1572635196237-14b3f281503f?w=500', 'sunglasses,rayban,aviator,fashion,eyewear'),
(2, 'Zara Oversized Hoodie', 'zara-oversized-hoodie', 'Ultra-soft fleece hoodie in a relaxed oversized fit. Kangaroo pocket, drawstring hood, ribbed cuffs and hem. Available in multiple colors. Perfect for casual everyday wear.', 'Cozy fleece oversized hoodie', 5999.00, 4499.00, 300, 'SKU-024', 'Zara', 0, 4.3, 178, 'https://images.unsplash.com/photo-1556821840-3a63f15732ce?w=500', 'hoodie,zara,oversized,casual,fleece'),
(2, 'Timberland 6-Inch Premium Boots', 'timberland-6-inch-premium-boots', 'The iconic waterproof nubuck leather boot with rustproof hardware, padded collar for flexibility and comfort, and lug outsole for rugged traction. A true classic built to last.', 'Iconic waterproof nubuck leather boots', 34999.00, 29999.00, 80, 'SKU-025', 'Timberland', 0, 4.6, 213, 'https://images.unsplash.com/photo-1520639888713-7851133b1ed0?w=500', 'boots,timberland,waterproof,leather,outdoor'),

-- Home & Living (category_id = 3)
(3, 'Nespresso Vertuo Next Coffee Machine', 'nespresso-vertuo-next', 'One-touch coffee with Centrifusion technology that reads each capsule barcode to perfectly brew your coffee. Five cup sizes from espresso to Alto XL. Wifi and Bluetooth connectivity.', 'Smart coffee machine with Centrifusion brewing', 49999.00, 42999.00, 40, 'SKU-026', 'Nespresso', 1, 4.7, 198, 'https://images.unsplash.com/photo-1495474472287-4d71bcdd2085?w=500', 'coffee,nespresso,machine,kitchen,espresso'),
(3, 'Philips Air Fryer XXL', 'philips-air-fryer-xxl', 'Fry, bake, grill, and roast with up to 90% less fat. 7.3L capacity feeds up to 8 people. Rapid Air technology circulates hot air for crispy results. Dishwasher-safe parts.', 'Healthy cooking air fryer with 7.3L capacity', 39999.00, 34999.00, 55, 'SKU-027', 'Philips', 0, 4.6, 312, 'https://images.unsplash.com/photo-1585771724684-38269d6639fd?w=500', 'airfryer,philips,cooking,healthy,kitchen'),
(3, 'IKEA KALLAX Shelf Unit', 'ikea-kallax-shelf-unit', 'Versatile shelving unit that can be used as a room divider, TV unit, or storage. 16 cubes that fit standard boxes and baskets. Easy to assemble and customize with inserts.', 'Modular 16-cube shelf and room divider', 29999.00, 24999.00, 30, 'SKU-028', 'IKEA', 0, 4.4, 445, 'https://images.unsplash.com/photo-1555041469-a586c61ea9bc?w=500', 'shelf,ikea,furniture,storage,home'),
(3, 'Instant Pot Duo 7-in-1', 'instant-pot-duo-7-in-1', 'Pressure cooker, slow cooker, rice cooker, steamer, sauté pan, yogurt maker, and food warmer in one. 6-quart capacity, 13 customizable smart programs, and dishwasher-safe parts.', '7-in-1 electric pressure cooker 6Qt', 24999.00, 19999.00, 70, 'SKU-029', 'Instant Pot', 0, 4.8, 678, 'https://images.unsplash.com/photo-1585515320310-259814833e62?w=500', 'instantpot,cooker,kitchen,pressure,cooking'),
(3, 'Dyson Pure Cool Air Purifier', 'dyson-pure-cool-air-purifier', 'Captures 99.97% of particles as small as 0.3 microns including allergens, pollutants, and bacteria. Automatically senses and reports air quality in real time. Fan and purifier in one.', 'HEPA air purifier & cooling fan combo', 89999.00, 79999.00, 20, 'SKU-030', 'Dyson', 1, 4.7, 134, 'https://images.unsplash.com/photo-1558618047-3c2c09e59897?w=500', 'air-purifier,dyson,hepa,clean-air,home'),

-- Sports & Outdoor (category_id = 4)
(4, 'Garmin Fenix 7 Pro Smartwatch', 'garmin-fenix-7-pro', 'The ultimate multisport GPS watch with solar charging, built-in LED flashlight, and advanced training metrics. Topographic maps, ClimbPro for altitude data, and 37-day battery life.', 'Premium multisport GPS watch with solar charging', 159999.00, 139999.00, 25, 'SKU-031', 'Garmin', 1, 4.8, 167, 'https://images.unsplash.com/photo-1523275335684-37898b6baf30?w=500', 'garmin,gps,smartwatch,sports,outdoor,fitness'),
(4, 'Wilson Pro Staff Tennis Racket', 'wilson-pro-staff-tennis-racket', 'Used by Roger Federer for over 20 years. 97 sq in head, 315g weight, 16x19 string pattern. Braided graphite frame provides exceptional feel, control, and stability at impact.', 'Pro-level tennis racket used by Federer', 39999.00, 34999.00, 45, 'SKU-032', 'Wilson', 0, 4.7, 89, 'https://images.unsplash.com/photo-1617883861744-45dc8024c3e5?w=500', 'tennis,wilson,racket,sports,pro'),
(4, 'Decathlon Quechua 2-Person Tent', 'decathlon-quechua-2-person-tent', 'Ultra-fast 2-second setup tent. Waterproof with a 2000mm hydrostatic head rating. UV protection UPF50+. Lightweight at 2.1kg. Perfect for festivals, camping, and hiking trips.', '2-second setup waterproof camping tent', 14999.00, 11999.00, 60, 'SKU-033', 'Quechua', 0, 4.5, 223, 'https://images.unsplash.com/photo-1504280390367-361c6d9f38f4?w=500', 'tent,camping,outdoor,hiking,waterproof'),
(4, 'Spalding NBA Official Basketball', 'spalding-nba-official-basketball', 'The official game ball of the NBA. Full-grain leather construction, deep channel design for superior grip, and optimal feel developed with NBA players. Size 7, 29.5 inches.', 'Official NBA game ball in full-grain leather', 16999.00, 13999.00, 100, 'SKU-034', 'Spalding', 0, 4.6, 145, 'https://images.unsplash.com/photo-1546519638405-a9f9e8c9e038?w=500', 'basketball,spalding,nba,sports,official'),
(4, 'Yonex Arcsaber 11 Pro Badminton Racket', 'yonex-arcsaber-11-pro', 'Advanced high-modulus graphite frame with Nanometric technology. Designed for players who demand exceptional repulsion and control. Ideal for aggressive net play and quick exchanges.', 'Pro badminton racket with exceptional control', 24999.00, 21999.00, 35, 'SKU-035', 'Yonex', 0, 4.8, 112, 'https://images.unsplash.com/photo-1626224583764-f87db24ac4ea?w=500', 'badminton,yonex,racket,sports,pro'),

-- Books & Stationery (category_id = 5)
(5, 'Atomic Habits by James Clear', 'atomic-habits-james-clear', 'The #1 New York Times bestseller. James Clear reveals how tiny changes in behaviour can lead to remarkable results. Learn the science of habit formation and how to build good habits that stick.', '#1 NYT bestseller on habit formation', 2499.00, 1799.00, 500, 'SKU-036', 'Random House', 0, 4.9, 8934, 'https://images.unsplash.com/photo-1544716278-ca5e3f4abd8c?w=500', 'book,habits,self-help,bestseller,james-clear'),
(5, 'Moleskine Classic Hardcover Notebook', 'moleskine-classic-hardcover-notebook', 'The legendary notebook of artists, writers, and thinkers. Acid-free ivory paper, elastic closure, ribbon bookmark, and expandable inner pocket. 240 pages, A5 size.', 'Iconic A5 hardcover notebook 240 pages', 3999.00, 2999.00, 300, 'SKU-037', 'Moleskine', 0, 4.6, 567, 'https://images.unsplash.com/photo-1531346878377-a5be20888e57?w=500', 'notebook,moleskine,stationery,writing,journal'),
(5, 'The Psychology of Money by Morgan Housel', 'psychology-of-money', 'Timeless lessons on wealth, greed, and happiness. Morgan Housel shares 19 short stories about the strange ways people think about money and teaches you how to make better sense of your finances.', 'Timeless lessons on wealth and happiness', 1999.00, 1499.00, 450, 'SKU-038', 'Harriman House', 0, 4.8, 4231, 'https://images.unsplash.com/photo-1589829085413-56de8ae18c73?w=500', 'book,finance,money,self-help,investing'),
(5, 'Parker Jotter Ballpoint Pen Set', 'parker-jotter-ballpoint-pen-set', 'The iconic Parker Jotter pen with stainless steel body, click mechanism, and smooth medium point. Set of 5 pens in assorted colors with Parker Quink refill. A timeless writing instrument.', 'Iconic stainless steel ballpoint pen set of 5', 4999.00, 3999.00, 200, 'SKU-039', 'Parker', 0, 4.5, 289, 'https://images.unsplash.com/photo-1585336261022-680e295ce3fe?w=500', 'pen,parker,stationery,writing,gift'),
(5, 'Rich Dad Poor Dad by Robert Kiyosaki', 'rich-dad-poor-dad', 'The #1 personal finance book of all time. Robert Kiyosaki shares the story of his two dads and the lessons he learned about money, investing, and building wealth that schools never taught him.', 'All-time bestselling personal finance book', 1799.00, 1299.00, 600, 'SKU-040', 'Plata Publishing', 0, 4.7, 12450, 'https://images.unsplash.com/photo-1592496431122-2349e0fbc666?w=500', 'book,finance,investing,rich-dad,bestseller'),

-- Beauty & Health (category_id = 6)
(6, 'The Ordinary Skincare Starter Set', 'the-ordinary-skincare-set', 'Complete beginner skincare routine with Hyaluronic Acid 2% + B5, Niacinamide 10% + Zinc 1%, AHA 30% + BHA 2% Peeling Solution, and Natural Moisturizing Factors. All skin types.', 'Complete skincare routine starter set', 8999.00, 6999.00, 120, 'SKU-041', 'The Ordinary', 1, 4.8, 678, 'https://images.unsplash.com/photo-1556228578-8c89e6adf883?w=500', 'skincare,the-ordinary,beauty,serum,routine'),
(6, 'Dyson Supersonic Hair Dryer', 'dyson-supersonic-hair-dryer', 'Engineered to protect hair from extreme heat damage. Intelligent heat control measures air temperature 40 times per second. Fast drying with a powerful digital motor V9. Includes 5 attachments.', 'Intelligent hair dryer that protects from heat damage', 79999.00, 69999.00, 30, 'SKU-042', 'Dyson', 1, 4.8, 456, 'https://images.unsplash.com/photo-1522338242992-e1a54906a8da?w=500', 'hair-dryer,dyson,beauty,hair,styling'),
(6, 'Oral-B iO Series 9 Electric Toothbrush', 'oral-b-io-series-9', 'Revolutionary magnetic drive system delivers micro-vibrations for a dentist-clean feeling. AI recognition identifies your brushing style and guides you to 100% coverage. 7 cleaning modes.', 'AI-powered electric toothbrush with 7 modes', 34999.00, 27999.00, 55, 'SKU-043', 'Oral-B', 0, 4.7, 234, 'https://images.unsplash.com/photo-1607613009820-a29f7bb81c04?w=500', 'toothbrush,oral-b,electric,dental,health'),
(6, 'Neutrogena Hydro Boost Gel Cream', 'neutrogena-hydro-boost-gel-cream', 'Lightweight water-gel formula with hyaluronic acid that continuously releases hydration to restore skin to a healthy look. Non-comedogenic, oil-free, fragrance-free. Dermatologist recommended.', 'Hyaluronic acid water-gel moisturizer', 3499.00, 2799.00, 200, 'SKU-044', 'Neutrogena', 0, 4.6, 892, 'https://images.unsplash.com/photo-1620916566398-39f1143ab7be?w=500', 'moisturizer,neutrogena,skincare,hydration,beauty'),
(6, 'Fitbit Charge 6 Fitness Tracker', 'fitbit-charge-6-fitness-tracker', 'Built-in GPS, heart rate monitoring, sleep tracking, and SpO2 sensor. 7-day battery life, water-resistant to 50m, and Google apps integration. Tracks 40+ exercise modes automatically.', 'Advanced fitness tracker with built-in GPS', 39999.00, 34999.00, 65, 'SKU-045', 'Fitbit', 0, 4.5, 378, 'https://images.unsplash.com/photo-1575311373937-040b8e1fd5b6?w=500', 'fitbit,fitness,tracker,health,gps,wearable'),

-- Toys & Games (category_id = 7)
(7, 'LEGO Technic Lamborghini Sian FKP 37', 'lego-technic-lamborghini-sian', 'Build the iconic Lamborghini Sián FKP 37 in stunning detail with 3696 pieces. Features working steering, V12 engine with moving pistons, and opening scissor doors. For ages 18+.', '3696-piece Lamborghini replica for adults', 44999.00, 39999.00, 20, 'SKU-046', 'LEGO', 1, 4.9, 234, 'https://images.unsplash.com/photo-1558618666-fcd25c85cd64?w=500', 'lego,technic,lamborghini,building,adult'),
(7, 'Nintendo Switch OLED', 'nintendo-switch-oled', 'Featuring a vibrant 7-inch OLED screen, wide adjustable stand, enhanced audio, 64GB internal storage, and a dock with a LAN port. Play at home or on the go.', 'Hybrid gaming console with 7" OLED screen', 89999.00, 79999.00, 15, 'SKU-047', 'Nintendo', 1, 4.8, 567, 'https://images.unsplash.com/photo-1585771724684-38269d6639fd?w=500', 'nintendo,switch,oled,gaming,portable'),
(7, 'Monopoly Classic Board Game', 'monopoly-classic-board-game', 'The world-famous property trading game for 2-8 players. Buy, sell, and trade properties, build houses and hotels, and bankrupt your opponents. Ages 8+. 2-4 hour play time.', 'Classic property trading board game', 3999.00, 2999.00, 150, 'SKU-048', 'Hasbro', 0, 4.5, 1234, 'https://images.unsplash.com/photo-1632501641765-e568d28b0015?w=500', 'monopoly,board-game,hasbro,family,classic'),
(7, 'Hot Wheels Ultimate Garage Playset', 'hot-wheels-ultimate-garage', 'The ultimate Hot Wheels garage with 4 levels of racing action, a spiraling ramp, elevator, and space for 80+ cars. Includes 2 Hot Wheels die-cast cars. Ages 4+ years.', '4-level garage playset for 80+ cars', 12999.00, 9999.00, 35, 'SKU-049', 'Hot Wheels', 0, 4.6, 189, 'https://images.unsplash.com/photo-1558618666-fcd25c85cd64?w=500', 'hotwheels,cars,playset,kids,garage'),
(7, 'Rubiks Cube 3x3 Speed Cube', 'rubiks-cube-3x3-speed', 'The original and world-famous puzzle. This speed cube version has smooth, fast-turning mechanism with corner cutting ability. Ideal for beginners and competitive speedcubers alike.', 'Original 3x3 puzzle with speed mechanism', 1999.00, 1499.00, 400, 'SKU-050', 'Rubiks', 0, 4.4, 876, 'https://images.unsplash.com/photo-1591297722534-2d9e6b57a2f6?w=500', 'rubiks,cube,puzzle,speed-cube,brain'),

-- Groceries (category_id = 8)
(8, 'Organic Green Tea 100 Bags', 'organic-green-tea-100-bags', 'Premium single-estate organic green tea from the Darjeeling hills. Rich in antioxidants and L-theanine for calm focus. Individually sealed for maximum freshness. USDA certified organic.', 'Premium organic green tea 100 tea bags', 2499.00, 1999.00, 300, 'SKU-051', 'Twinings', 0, 4.7, 445, 'https://images.unsplash.com/photo-1556679343-c7306c1976bc?w=500', 'tea,green-tea,organic,healthy,beverage'),
(8, 'Organic Extra Virgin Olive Oil 1L', 'organic-extra-virgin-olive-oil', 'Cold-pressed from hand-picked organic olives from the Andalusia region of Spain. Rich in polyphenols and healthy fats. Perfect for dressing, dipping, and cooking. First cold press.', 'Cold-pressed Spanish organic olive oil 1 litre', 3999.00, 3299.00, 200, 'SKU-052', 'Borges', 0, 4.8, 312, 'https://images.unsplash.com/photo-1474979266404-7eaacbcd87c5?w=500', 'olive-oil,organic,cooking,healthy,spanish'),
(8, 'Mixed Nuts Premium Pack 1kg', 'mixed-nuts-premium-pack', 'Premium selection of California almonds, cashews, walnuts, pistachios, and macadamia nuts. No added salt, no preservatives, no artificial flavors. High in protein and healthy fats.', 'Premium mixed nuts variety pack 1kg', 4999.00, 3999.00, 150, 'SKU-053', 'Nutraj', 1, 4.6, 567, 'https://images.unsplash.com/photo-1599599810694-b5b37304c041?w=500', 'nuts,mixed-nuts,healthy,protein,snack'),
(8, 'Nescafe Gold Blend Coffee 200g', 'nescafe-gold-blend-200g', 'Rich and aromatic instant coffee crafted from 100% pure coffee beans. A blend of mountain-grown Arabica and Robusta coffee beans delivers a perfectly balanced, smooth taste every time.', 'Rich smooth instant coffee blend 200g', 1999.00, 1599.00, 400, 'SKU-054', 'Nescafe', 0, 4.5, 789, 'https://images.unsplash.com/photo-1509042239860-f550ce710b93?w=500', 'coffee,nescafe,instant,beverage,gold'),
(8, 'Himalayan Pink Salt 1kg', 'himalayan-pink-salt-1kg', 'Pure unrefined Himalayan pink rock salt hand-mined from the ancient Khewra salt mine in Pakistan. Contains 84+ natural minerals and trace elements. Coarse grind, ideal for grinders.', 'Pure hand-mined Himalayan pink rock salt 1kg', 899.00, 699.00, 500, 'SKU-055', 'Shan', 0, 4.7, 1234, 'https://images.unsplash.com/photo-1518110925495-5fe2fda0442c?w=500', 'salt,himalayan,pink-salt,minerals,cooking,pakistan');

-- Coupons
INSERT INTO coupons (code, type, value, min_order, max_discount, usage_limit, expires_at) VALUES
('WELCOME20', 'percentage', 20, 1000, 500, 100, DATE_ADD(NOW(), INTERVAL 30 DAY)),
('FLAT500', 'fixed', 500, 5000, NULL, 50, DATE_ADD(NOW(), INTERVAL 15 DAY)),
('SUMMER30', 'percentage', 30, 2000, 1000, 200, DATE_ADD(NOW(), INTERVAL 60 DAY)),
('SHOPEASE10', 'percentage', 10, 500, 300, NULL, DATE_ADD(NOW(), INTERVAL 90 DAY));

-- Delivery estimates
INSERT INTO delivery_estimates (from_city, to_city, min_days, max_days, fee) VALUES
('Karachi', 'Lahore', 2, 4, 250),
('Karachi', 'Islamabad', 3, 5, 300),
('Karachi', 'Karachi', 1, 2, 100),
('Lahore', 'Islamabad', 1, 2, 150),
('Lahore', 'Karachi', 2, 4, 250),
('Islamabad', 'Lahore', 1, 2, 150),
('Islamabad', 'Karachi', 3, 5, 300),
('Peshawar', 'Lahore', 2, 3, 200),
('Quetta', 'Karachi', 2, 4, 250),
('Multan', 'Lahore', 1, 2, 150);

-- Sample Orders
INSERT INTO orders (user_id, order_number, tracking_id, subtotal, discount, delivery_fee, tax, total, status, payment_method, shipping_name, shipping_phone, shipping_address, shipping_city, estimated_delivery) VALUES
(1, 'ORD-2024-001', 'TRK-20240101-A1B2C', 259999, 0, 250, 0, 260249, 'delivered', 'cod', 'Shahzeb Khan', '0300-1234567', 'House 15, Block A, DHA', 'Karachi', DATE_SUB(NOW(), INTERVAL 5 DAY)),
(1, 'ORD-2024-002', 'TRK-20240102-D3E4F', 69999, 500, 0, 0, 69499, 'shipped', 'card', 'Shahzeb Khan', '0300-1234567', 'House 15, Block A, DHA', 'Karachi', DATE_ADD(NOW(), INTERVAL 2 DAY)),
(2, 'ORD-2024-003', 'TRK-20240103-G5H6I', 18999, 1899, 150, 0, 17250, 'processing', 'easypaisa', 'Moosa Ali', '0321-9876543', 'Flat 5, Gulberg', 'Lahore', DATE_ADD(NOW(), INTERVAL 3 DAY)),
(3, 'ORD-2024-004', 'TRK-20240104-J7K8L', 44999, 0, 300, 0, 45299, 'confirmed', 'jazzcash', 'Sara Ahmed', '0312-5555555', 'Street 7, F-6', 'Islamabad', DATE_ADD(NOW(), INTERVAL 4 DAY)),
(4, 'ORD-2024-005', 'TRK-20240105-M9N0P', 449999, 45000, 0, 0, 404999, 'delivered', 'card', 'Ali Hassan', '0333-7777777', 'Apartment 12C, Bahria Town', 'Rawalpindi', DATE_SUB(NOW(), INTERVAL 10 DAY));

-- Order Items
INSERT INTO order_items (order_id, product_id, product_name, product_price, quantity, total) VALUES
(1, 2, 'Apple MacBook Pro M3', 449999, 1, 449999),
(2, 3, 'Sony WH-1000XM5 Headphones', 69999, 1, 69999),
(3, 6, 'Nike Air Max 270', 18999, 1, 18999),
(4, 10, 'La Mer Moisturizing Cream', 44999, 1, 44999),
(5, 2, 'Apple MacBook Pro M3', 449999, 1, 449999);

-- Order Tracking
INSERT INTO order_tracking (order_id, status, description, location) VALUES
(1, 'Order Placed', 'Your order has been placed successfully', 'Online'),
(1, 'Confirmed', 'Order confirmed by seller', 'ShopEase Warehouse, Karachi'),
(1, 'Shipped', 'Package handed to courier', 'ShopEase Warehouse, Karachi'),
(1, 'Out for Delivery', 'Package is out for delivery', 'DHA, Karachi'),
(1, 'Delivered', 'Package delivered successfully', 'Karachi'),
(2, 'Order Placed', 'Your order has been placed successfully', 'Online'),
(2, 'Confirmed', 'Order confirmed by seller', 'ShopEase Warehouse'),
(2, 'Shipped', 'Package dispatched via TCS', 'Karachi Hub');

-- Reviews
INSERT INTO reviews (product_id, user_id, rating, title, body, is_approved) VALUES
(1, 2, 5, 'Absolutely Amazing!', 'The S24 Ultra is a beast! The camera is unbelievable and the AI features are genuinely useful. Worth every penny.', 1),
(1, 3, 4, 'Great phone with minor quirks', 'Excellent performance and camera. Battery could be better but overall very happy with the purchase.', 1),
(2, 4, 5, 'Best laptop I\'ve ever owned', 'The M3 chip is absolutely blazing fast. I do 4K video editing and it handles everything effortlessly. Battery life is incredible.', 1),
(3, 5, 5, 'Noise canceling is magical', 'These headphones completely silence the world around you. The sound quality is reference-grade. Worth every rupee.', 1),
(6, 2, 4, 'Super comfortable', 'Great shoes, very comfortable for all-day wear. True to size. The Air Max cushioning is excellent.', 1);

-- Admin Notifications
INSERT INTO admin_notifications (type, title, message, is_read) VALUES
('new_order', 'New Order Received', 'Order #ORD-2024-005 worth Rs. 404,999 has been placed', 0),
('low_stock', 'Low Stock Alert', 'DJI Mavic 3 Pro Drone has only 12 units remaining', 0),
('new_user', 'New User Registered', 'Ali Hassan just registered on ShopEase', 1),
('new_review', 'New Review Posted', '5-star review for Sony WH-1000XM5 Headphones', 0),
('fraud_alert', 'Suspicious Activity Detected', 'Multiple failed payment attempts from IP 192.168.1.100', 0);

-- Loyalty transactions
INSERT INTO loyalty_transactions (user_id, points, type, description, order_id) VALUES
(1, 500, 'earn', 'Points earned on order ORD-2024-001', 1),
(1, 140, 'earn', 'Points earned on order ORD-2024-002', 2),
(2, 38, 'earn', 'Points earned on order ORD-2024-003', 3),
(3, 90, 'earn', 'Points earned on order ORD-2024-004', 4),
(4, 810, 'earn', 'Points earned on order ORD-2024-005', 5),
(1, 50, 'bonus', 'Welcome bonus points', NULL);

UPDATE users SET loyalty_points = 690 WHERE id = 1;
UPDATE users SET loyalty_points = 38 WHERE id = 2;
UPDATE users SET loyalty_points = 90 WHERE id = 3;
UPDATE users SET loyalty_points = 810 WHERE id = 4;
UPDATE users SET loyalty_points = 50 WHERE id = 5;

-- Product images (extra images)
INSERT INTO product_images (product_id, image_path, sort_order) VALUES
(1, 'https://images.unsplash.com/photo-1610945415295-d9bbf067e59c?w=500', 0),
(1, 'https://images.unsplash.com/photo-1614944848459-e0ec23e9df34?w=500', 1),
(2, 'https://images.unsplash.com/photo-1517336714731-489689fd1ca8?w=500', 0),
(2, 'https://images.unsplash.com/photo-1611186871348-b1ce696e52c9?w=500', 1),
(3, 'https://images.unsplash.com/photo-1505740420928-5e560c06d30e?w=500', 0),
(6, 'https://images.unsplash.com/photo-1542291026-7eec264c27ff?w=500', 0);

-- Product specs
INSERT INTO product_specs (product_id, spec_key, spec_value) VALUES
(1, 'Display', '6.8" Dynamic AMOLED 2X, 3088x1440'),
(1, 'Processor', 'Snapdragon 8 Gen 3'),
(1, 'RAM', '12GB'),
(1, 'Storage', '256GB / 512GB / 1TB'),
(1, 'Camera', '200MP + 12MP + 10MP + 10MP'),
(1, 'Battery', '5000mAh'),
(2, 'Display', '14.2" Liquid Retina XDR'),
(2, 'Processor', 'Apple M3 Pro'),
(2, 'RAM', '18GB Unified Memory'),
(2, 'Storage', '512GB SSD'),
(2, 'Battery', '22 hours'),
(3, 'Driver', '40mm');

-- Fraud flags
INSERT INTO fraud_flags (user_id, flag_type, severity, details, is_resolved) VALUES
(5, 'Multiple failed payments', 'medium', 'User had 3 failed payment attempts in 10 minutes before successful order', 1),
(NULL, 'Suspicious IP', 'high', 'Multiple accounts created from IP 192.168.1.100 within 1 hour', 0);

SET FOREIGN_KEY_CHECKS = 1;
