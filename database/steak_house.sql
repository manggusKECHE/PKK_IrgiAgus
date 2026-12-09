CREATE DATABASE IF NOT EXISTS steak_house_agus CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE steak_house_agus;

SET NAMES utf8mb4;

DROP TABLE IF EXISTS order_items;
DROP TABLE IF EXISTS orders;
DROP TABLE IF EXISTS menus;
DROP TABLE IF EXISTS users;

CREATE TABLE users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'kasir', 'pelanggan') NOT NULL DEFAULT 'pelanggan',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE menus (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    price INT UNSIGNED NOT NULL,
    stock INT UNSIGNED NOT NULL DEFAULT 0,
    image VARCHAR(255) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE orders (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_code VARCHAR(40) NOT NULL UNIQUE,
    user_id INT UNSIGNED NULL,
    customer_name VARCHAR(100) NOT NULL,
    total INT UNSIGNED NOT NULL,
    payment_method ENUM('Cash', 'QRIS', 'Transfer') NOT NULL DEFAULT 'Cash',
    status ENUM('Menunggu', 'Diproses', 'Selesai', 'Dibatalkan') NOT NULL DEFAULT 'Menunggu',
    payment_status ENUM('Menunggu Konfirmasi', 'Sudah Dibayar') NOT NULL DEFAULT 'Menunggu Konfirmasi',
    rating TINYINT UNSIGNED NULL,
    rating_note VARCHAR(255) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_orders_user (user_id),
    INDEX idx_orders_status (status),
    INDEX idx_orders_created (created_at),
    CONSTRAINT fk_orders_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE order_items (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_id INT UNSIGNED NOT NULL,
    menu_id INT UNSIGNED NULL,
    menu_name VARCHAR(100) NOT NULL,
    price INT UNSIGNED NOT NULL,
    qty INT UNSIGNED NOT NULL,
    subtotal INT UNSIGNED NOT NULL,
    doneness VARCHAR(50) NULL,
    sauce VARCHAR(50) NULL,
    topping VARCHAR(50) NULL,
    note VARCHAR(255) NULL,
    INDEX idx_items_order (order_id),
    INDEX idx_items_menu (menu_id),
    CONSTRAINT fk_items_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    CONSTRAINT fk_items_menu FOREIGN KEY (menu_id) REFERENCES menus(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO users (name, username, password, role) VALUES
('Administrator', 'admin', '$2y$10$S8wZRITRD8yvD4Glxz62aenMHqUK41Oy5D89UghlCdphjEI0hHNeO', 'admin'),
('Kasir', 'kasir', '$2y$10$SiJ34SqeLr0/5Snoaq7vO.k9ESYMxY5QMJ.UD7nrmapgm8a5zjdMO', 'kasir'),
('Pelanggan', 'pelanggan', '$2y$10$0M0VV3ZpokfKTUM2SIKCvuLi1iQHnNuVpM6ejy2i22fsvCB3LK2AS', 'pelanggan');

INSERT INTO menus (name, price, stock, image) VALUES
('Wagyu Steak', 85000, 14, 'assets/img/wagyu-steak.avif'),
('T-Bone Steak', 95000, 11, 'assets/img/t-bone-steak.jpg'),
('Sirloin Steak', 55000, 20, 'assets/img/sirloin-steak.jpg'),
('Chicken Steak', 35000, 25, 'assets/img/chicken-steak.webp'),
('Tenderloin Steak', 75000, 18, 'assets/img/tenderloin-steak.webp');

INSERT INTO orders (id, order_code, user_id, customer_name, total, payment_method, status, payment_status, rating, rating_note, created_at) VALUES
(1, 'ORD-DEMO-0001', 3, 'Pelanggan', 155000, 'Cash', 'Selesai', 'Sudah Dibayar', NULL, NULL, NOW() - INTERVAL 2 DAY),
(2, 'ORD-DEMO-0002', 3, 'Pelanggan', 75000, 'QRIS', 'Menunggu', 'Menunggu Konfirmasi', NULL, NULL, NOW() - INTERVAL 1 HOUR);

INSERT INTO order_items (order_id, menu_id, menu_name, price, qty, subtotal, doneness, sauce, topping, note) VALUES
(1, 1, 'Wagyu Steak', 85000, 1, 85000, 'Medium', 'Black Pepper', NULL, NULL),
(1, 4, 'Chicken Steak', 35000, 2, 70000, 'Well Done', 'BBQ', NULL, 'Tanpa sayur'),
(2, 5, 'Tenderloin Steak', 75000, 1, 75000, 'Medium Rare', 'Mushroom', NULL, NULL);
