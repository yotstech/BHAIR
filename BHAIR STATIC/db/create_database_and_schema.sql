-- SQL script to create the B Hair database, a dedicated DB user, and all required tables + sample seed data.
-- IMPORTANT:
-- 1) Run this as a MySQL user with privileges to CREATE DATABASE and CREATE USER (e.g., root).
-- 2) Replace 'change_me' and any placeholder emails/passwords with secure values before running.
-- 3) This script does NOT create a bcrypt/argon2 password hash for admin; see notes below for safe admin creation.

-- 1) Create database
CREATE DATABASE IF NOT EXISTS `bhair`
  CHARACTER SET = utf8mb4
  COLLATE = utf8mb4_unicode_ci;

-- 2) Create a dedicated DB user and grant privileges (adjust host as needed: 'localhost' or '%')
CREATE USER IF NOT EXISTS 'bhair_user'@'localhost' IDENTIFIED BY 'change_me';
GRANT ALL PRIVILEGES ON `bhair`.* TO 'bhair_user'@'localhost';
FLUSH PRIVILEGES;

-- 3) Use the database
USE `bhair`;

-- 4) Create tables
-- Users table (store hashed passwords only)
CREATE TABLE IF NOT EXISTS `users` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(255) NOT NULL,
  `email` VARCHAR(255) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `role` VARCHAR(50) NOT NULL DEFAULT 'user',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Products table
CREATE TABLE IF NOT EXISTS `products` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(255) NOT NULL,
  `description` TEXT,
  `price` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `image` VARCHAR(255),
  `category` VARCHAR(100),
  `featured` TINYINT(1) DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Orders table (items stored as JSON)
CREATE TABLE IF NOT EXISTS `orders` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NULL,
  `name` VARCHAR(255),
  `email` VARCHAR(255),
  `phone` VARCHAR(50),
  `address` TEXT,
  `items` JSON,
  `total` DECIMAL(10,2),
  `date` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_orders_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Messages / contact submissions
CREATE TABLE IF NOT EXISTS `messages` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(255),
  `email` VARCHAR(255),
  `message` TEXT,
  `date` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5) Optional: seed sample products (safe placeholders)
INSERT INTO `products` (`name`,`description`,`price`,`image`,`category`,`featured`)
VALUES
  ('B Hair Luxe Serum','Lightweight serum for luminous shine',29.00,'placeholder.png','Treatments',1),
  ('B Hair Volumizing Spray','Adds body and long-lasting lift',24.50,'placeholder.png','Styling',1),
  ('B Hair Thermal Brush','Professional heat-resistant styling brush',39.99,'placeholder.png','Tools',0)
ON DUPLICATE KEY UPDATE name=VALUES(name);

-- 6) NOTE: Admin user creation (secure process)
-- We DO NOT insert a plaintext password here. Instead:
-- a) Generate a secure password hash on the server using PHP:
--    php -r 'echo password_hash("YourStrongPasswordHere", PASSWORD_DEFAULT) . PHP_EOL;'
--    This prints a bcrypt/argon2 hash you should use.
-- b) Insert admin account by replacing <HASH> with the printed hash:
--    INSERT INTO users (name,email,password,role) VALUES ('Admin','admin@example.com','<HASH>','admin');
-- OR update an existing user:
--    UPDATE users SET name='Admin', password='<HASH>', role='admin' WHERE email='admin@example.com';
--
-- Example (commented out) — DO NOT run with literal <HASH>:
-- INSERT INTO users (name,email,password,role) VALUES ('Admin','admin@example.com','$2y$...REPLACE_WITH_HASH...','admin');

-- 7) Optional: example order and message inserts (for testing)
-- Example order with JSON items (run only if you want test data)
INSERT INTO `orders` (`user_id`,`name`,`email`,`phone`,`address`,`items`,`total`)
VALUES
  (NULL,'Test Customer','customer@example.com','+123456789','123 Example St','[{"id":1,"name":"B Hair Luxe Serum","price":29.00,"quantity":1}]',29.00);

INSERT INTO `messages` (`name`,`email`,`message`)
VALUES ('Visitor','visitor@example.com','Hello — I would like more information about product ingredients.');

-- 8) Final flush/optimize (optional)
ANALYZE TABLE `users`, `products`, `orders`, `messages`;