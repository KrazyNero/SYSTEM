-- Night Market Database Schema
CREATE DATABASE IF NOT EXISTS nightmarket;
USE nightmarket;

CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    balance DECIMAL(10,2) DEFAULT 0.00,
    avatar VARCHAR(255) DEFAULT 'images/placeholder/avatar.jpg',
    role ENUM('user','admin') DEFAULT 'user',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    category ENUM('weapon','agent','card','spray','buddy','other') DEFAULT 'other',
    rarity ENUM('common','uncommon','rare','epic','legendary','immortal') DEFAULT 'common',
    image VARCHAR(255) DEFAULT 'images/placeholder/item_default.jpg',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE inventory (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    item_id INT NOT NULL,
    acquired_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (item_id) REFERENCES items(id) ON DELETE CASCADE
);

CREATE TABLE listings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    seller_id INT NOT NULL,
    inventory_id INT NOT NULL,
    item_id INT NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    original_price DECIMAL(10,2) NOT NULL,
    discount_percent INT DEFAULT 0,
    status ENUM('active','sold','cancelled') DEFAULT 'active',
    expires_at TIMESTAMP DEFAULT (CURRENT_TIMESTAMP + INTERVAL 7 DAY),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (seller_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (inventory_id) REFERENCES inventory(id) ON DELETE CASCADE,
    FOREIGN KEY (item_id) REFERENCES items(id) ON DELETE CASCADE
);

CREATE TABLE transactions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    buyer_id INT NOT NULL,
    seller_id INT NOT NULL,
    listing_id INT NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    payment_method ENUM('gcash','paypal','wallet') NOT NULL,
    payment_reference VARCHAR(255),
    status ENUM('pending','completed','failed','refunded') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (buyer_id) REFERENCES users(id),
    FOREIGN KEY (seller_id) REFERENCES users(id),
    FOREIGN KEY (listing_id) REFERENCES listings(id)
);

CREATE TABLE notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    message TEXT NOT NULL,
    is_read TINYINT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Seed some sample items
INSERT INTO items (name, description, category, rarity, image) VALUES
('Phantom | Elderflame', 'Dragon-forged phantom skin with animated flames', 'weapon', 'legendary', 'images/items/phantom_elderflame.jpg'),
('Vandal | Reaver', 'Reaver collection vandal with dark ritual theme', 'weapon', 'immortal', 'images/items/vandal_reaver.jpg'),
('Operator | Prime', 'Prime collection operator with futuristic design', 'weapon', 'legendary', 'images/items/operator_prime.jpg'),
('Ghost | Glitchpop', 'Glitchpop collection ghost, cyberpunk aesthetic', 'weapon', 'epic', 'images/items/ghost_glitchpop.jpg'),
('Jett Agent Card', 'Exclusive Jett player card from Ignition Arc', 'card', 'rare', 'images/items/jett_card.jpg'),
('Phoenix Spray', 'Animated phoenix spray from Champions bundle', 'spray', 'uncommon', 'images/items/phoenix_spray.jpg'),
('KAY/O Buddy', 'Rare KAY/O gun buddy from Prime Gaming', 'buddy', 'rare', 'images/items/kayo_buddy.jpg'),
('Classic | Origin', 'Origin collection classic pistol', 'weapon', 'epic', 'images/items/classic_origin.jpg');

-- Admin user (password: Admin@123)
INSERT INTO users (username, email, password, balance, role) VALUES
('admin', 'admin@nightmarket.gg', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 9999.99, 'admin');
