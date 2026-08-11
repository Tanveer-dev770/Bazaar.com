-- ============================================================
--  Bazaar.com  E-Commerce Marketplace
--  Database Schema + Seed Data
--  MySQL 5.7+ / 8.0  (utf8mb4, InnoDB)
--
--  To import:  mysql -u root -p < database.sql
-- ============================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE DATABASE IF NOT EXISTS `bazaar_db`
  DEFAULT CHARACTER SET utf8mb4
  DEFAULT COLLATE utf8mb4_unicode_ci;

USE `bazaar_db`;

-- ------------------------------------------------------------
-- Table: admins
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `admins`;
CREATE TABLE `admins` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `username` VARCHAR(64) NOT NULL,
  `email` VARCHAR(190) NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `full_name` VARCHAR(120) DEFAULT NULL,
  `role` ENUM('super_admin','manager','support') NOT NULL DEFAULT 'manager',
  `status` TINYINT(1) NOT NULL DEFAULT 1,
  `last_login_at` DATETIME DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_admins_username` (`username`),
  UNIQUE KEY `uq_admins_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Table: users (customers)
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `full_name` VARCHAR(120) NOT NULL,
  `email` VARCHAR(190) NOT NULL,
  `phone` VARCHAR(30) DEFAULT NULL,
  `password` VARCHAR(255) NOT NULL,
  `avatar` VARCHAR(255) DEFAULT NULL,
  `status` TINYINT(1) NOT NULL DEFAULT 1,
  `email_verified` TINYINT(1) NOT NULL DEFAULT 0,
  `remember_token` VARCHAR(100) DEFAULT NULL,
  `reset_token` VARCHAR(100) DEFAULT NULL,
  `reset_expires` DATETIME DEFAULT NULL,
  `last_login_at` DATETIME DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_email` (`email`),
  KEY `idx_users_status` (`status`),
  KEY `idx_users_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Table: addresses
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `addresses`;
CREATE TABLE `addresses` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `label` VARCHAR(50) DEFAULT 'Home',
  `recipient_name` VARCHAR(120) NOT NULL,
  `phone` VARCHAR(30) NOT NULL,
  `address_line` VARCHAR(255) NOT NULL,
  `city` VARCHAR(100) NOT NULL,
  `state` VARCHAR(100) DEFAULT NULL,
  `postal_code` VARCHAR(20) DEFAULT NULL,
  `country` VARCHAR(100) NOT NULL DEFAULT 'Bangladesh',
  `is_default` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_addresses_user` (`user_id`),
  CONSTRAINT `fk_addresses_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Table: brands
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `brands`;
CREATE TABLE `brands` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(120) NOT NULL,
  `slug` VARCHAR(150) NOT NULL,
  `logo` VARCHAR(255) DEFAULT NULL,
  `description` TEXT DEFAULT NULL,
  `status` TINYINT(1) NOT NULL DEFAULT 1,
  `sort_order` INT NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_brands_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Table: categories  (self-referencing for subcategories)
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `categories`;
CREATE TABLE `categories` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `parent_id` INT UNSIGNED DEFAULT NULL,
  `name` VARCHAR(120) NOT NULL,
  `slug` VARCHAR(150) NOT NULL,
  `description` TEXT DEFAULT NULL,
  `image` VARCHAR(255) DEFAULT NULL,
  `icon` VARCHAR(50) DEFAULT NULL,
  `status` TINYINT(1) NOT NULL DEFAULT 1,
  `show_on_home` TINYINT(1) NOT NULL DEFAULT 1,
  `sort_order` INT NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_categories_slug` (`slug`),
  KEY `idx_categories_parent` (`parent_id`),
  KEY `idx_categories_status` (`status`),
  CONSTRAINT `fk_categories_parent` FOREIGN KEY (`parent_id`) REFERENCES `categories` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Table: products
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `products`;
CREATE TABLE `products` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `category_id` INT UNSIGNED NOT NULL,
  `brand_id` INT UNSIGNED DEFAULT NULL,
  `name` VARCHAR(200) NOT NULL,
  `slug` VARCHAR(220) NOT NULL,
  `sku` VARCHAR(60) DEFAULT NULL,
  `short_description` VARCHAR(500) DEFAULT NULL,
  `description` TEXT DEFAULT NULL,
  `specifications` TEXT DEFAULT NULL,
  `price` DECIMAL(12,2) NOT NULL DEFAULT 0,
  `sale_price` DECIMAL(12,2) DEFAULT NULL,
  `cost_price` DECIMAL(12,2) DEFAULT NULL,
  `stock` INT NOT NULL DEFAULT 0,
  `low_stock_threshold` INT NOT NULL DEFAULT 5,
  `weight` DECIMAL(8,2) DEFAULT NULL,
  `rating_avg` DECIMAL(3,2) NOT NULL DEFAULT 0,
  `rating_count` INT UNSIGNED NOT NULL DEFAULT 0,
  `status` TINYINT(1) NOT NULL DEFAULT 1,
  `is_featured` TINYINT(1) NOT NULL DEFAULT 0,
  `is_flash_sale` TINYINT(1) NOT NULL DEFAULT 0,
  `is_best_seller` TINYINT(1) NOT NULL DEFAULT 0,
  `is_new` TINYINT(1) NOT NULL DEFAULT 0,
  `viewed_count` INT UNSIGNED NOT NULL DEFAULT 0,
  `sold_count` INT UNSIGNED NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_products_slug` (`slug`),
  KEY `idx_products_category` (`category_id`),
  KEY `idx_products_brand` (`brand_id`),
  KEY `idx_products_status` (`status`),
  KEY `idx_products_featured` (`is_featured`),
  KEY `idx_products_sale` (`sale_price`),
  KEY `idx_products_created` (`created_at`),
  CONSTRAINT `fk_products_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`),
  CONSTRAINT `fk_products_brand` FOREIGN KEY (`brand_id`) REFERENCES `brands` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Table: product_images
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `product_images`;
CREATE TABLE `product_images` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `product_id` INT UNSIGNED NOT NULL,
  `image` VARCHAR(255) NOT NULL,
  `is_primary` TINYINT(1) NOT NULL DEFAULT 0,
  `sort_order` INT NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_product_images_product` (`product_id`),
  CONSTRAINT `fk_product_images_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Table: reviews
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `reviews`;
CREATE TABLE `reviews` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `product_id` INT UNSIGNED NOT NULL,
  `user_id` INT UNSIGNED DEFAULT NULL,
  `rating` TINYINT UNSIGNED NOT NULL DEFAULT 5,
  `title` VARCHAR(200) DEFAULT NULL,
  `review` TEXT DEFAULT NULL,
  `status` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_reviews_product` (`product_id`),
  KEY `idx_reviews_user` (`user_id`),
  CONSTRAINT `fk_reviews_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_reviews_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Table: coupons
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `coupons`;
CREATE TABLE `coupons` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `code` VARCHAR(40) NOT NULL,
  `discount_type` ENUM('percentage','fixed') NOT NULL DEFAULT 'percentage',
  `discount_value` DECIMAL(12,2) NOT NULL DEFAULT 0,
  `min_order` DECIMAL(12,2) NOT NULL DEFAULT 0,
  `max_discount` DECIMAL(12,2) DEFAULT NULL,
  `start_date` DATETIME DEFAULT NULL,
  `end_date` DATETIME DEFAULT NULL,
  `usage_limit` INT UNSIGNED DEFAULT NULL,
  `usage_count` INT UNSIGNED NOT NULL DEFAULT 0,
  `status` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_coupons_code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Table: coupon_usage
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `coupon_usage`;
CREATE TABLE `coupon_usage` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `coupon_id` INT UNSIGNED NOT NULL,
  `user_id` INT UNSIGNED NOT NULL,
  `order_id` INT UNSIGNED NOT NULL,
  `discounted_amount` DECIMAL(12,2) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_coupon_usage_user` (`user_id`),
  CONSTRAINT `fk_coupon_usage_coupon` FOREIGN KEY (`coupon_id`) REFERENCES `coupons` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_coupon_usage_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Table: banners
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `banners`;
CREATE TABLE `banners` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title` VARCHAR(200) DEFAULT NULL,
  `subtitle` VARCHAR(300) DEFAULT NULL,
  `image` VARCHAR(255) NOT NULL,
  `link` VARCHAR(255) DEFAULT NULL,
  `position` ENUM('hero','promo','category','deal') NOT NULL DEFAULT 'hero',
  `status` TINYINT(1) NOT NULL DEFAULT 1,
  `sort_order` INT NOT NULL DEFAULT 0,
  `start_date` DATETIME DEFAULT NULL,
  `end_date` DATETIME DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_banners_position` (`position`),
  KEY `idx_banners_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Table: cart (logged-in users)
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `cart`;
CREATE TABLE `cart` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `product_id` INT UNSIGNED NOT NULL,
  `quantity` INT UNSIGNED NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_cart_user_product` (`user_id`,`product_id`),
  KEY `idx_cart_product` (`product_id`),
  CONSTRAINT `fk_cart_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_cart_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Table: wishlist
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `wishlist`;
CREATE TABLE `wishlist` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `product_id` INT UNSIGNED NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_wishlist_user_product` (`user_id`,`product_id`),
  KEY `idx_wishlist_product` (`product_id`),
  CONSTRAINT `fk_wishlist_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_wishlist_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Table: orders
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `orders`;
CREATE TABLE `orders` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_no` VARCHAR(30) NOT NULL,
  `user_id` INT UNSIGNED DEFAULT NULL,
  `guest_email` VARCHAR(190) DEFAULT NULL,
  `customer_name` VARCHAR(120) NOT NULL,
  `customer_email` VARCHAR(190) NOT NULL,
  `customer_phone` VARCHAR(30) NOT NULL,
  `shipping_address` VARCHAR(255) NOT NULL,
  `shipping_city` VARCHAR(100) NOT NULL,
  `shipping_state` VARCHAR(100) DEFAULT NULL,
  `shipping_postal` VARCHAR(20) DEFAULT NULL,
  `shipping_country` VARCHAR(100) NOT NULL DEFAULT 'Bangladesh',
  `subtotal` DECIMAL(12,2) NOT NULL DEFAULT 0,
  `discount` DECIMAL(12,2) NOT NULL DEFAULT 0,
  `coupon_code` VARCHAR(40) DEFAULT NULL,
  `shipping_cost` DECIMAL(12,2) NOT NULL DEFAULT 0,
  `total` DECIMAL(12,2) NOT NULL DEFAULT 0,
  `payment_method` ENUM('cod','bank','online') NOT NULL DEFAULT 'cod',
  `payment_status` ENUM('pending','paid','failed','refunded') NOT NULL DEFAULT 'pending',
  `order_status` ENUM('pending','confirmed','processing','shipped','delivered','cancelled','returned') NOT NULL DEFAULT 'pending',
  `note` TEXT DEFAULT NULL,
  `placed_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_orders_no` (`order_no`),
  KEY `idx_orders_user` (`user_id`),
  KEY `idx_orders_status` (`order_status`),
  KEY `idx_orders_created` (`created_at`),
  CONSTRAINT `fk_orders_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Table: order_items
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `order_items`;
CREATE TABLE `order_items` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_id` INT UNSIGNED NOT NULL,
  `product_id` INT UNSIGNED DEFAULT NULL,
  `product_name` VARCHAR(200) NOT NULL,
  `product_image` VARCHAR(255) DEFAULT NULL,
  `unit_price` DECIMAL(12,2) NOT NULL DEFAULT 0,
  `quantity` INT UNSIGNED NOT NULL DEFAULT 1,
  `subtotal` DECIMAL(12,2) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_order_items_order` (`order_id`),
  KEY `idx_order_items_product` (`product_id`),
  CONSTRAINT `fk_order_items_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_order_items_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Table: viewed_products (recommendation history)
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `viewed_products`;
CREATE TABLE `viewed_products` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED DEFAULT NULL,
  `session_id` VARCHAR(128) DEFAULT NULL,
  `product_id` INT UNSIGNED NOT NULL,
  `viewed_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_viewed_user` (`user_id`),
  KEY `idx_viewed_session` (`session_id`),
  CONSTRAINT `fk_viewed_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_viewed_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Table: settings  (key/value store)
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `settings`;
CREATE TABLE `settings` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `setting_key` VARCHAR(100) NOT NULL,
  `setting_value` TEXT DEFAULT NULL,
  `group_name` VARCHAR(50) NOT NULL DEFAULT 'general',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_settings_key` (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Table: login_attempts (basic rate limiting)
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `login_attempts`;
CREATE TABLE `login_attempts` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `identifier` VARCHAR(190) NOT NULL,
  `ip_address` VARCHAR(45) NOT NULL,
  `attempted_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_login_attempts_identifier` (`identifier`),
  KEY `idx_login_attempts_ip` (`ip_address`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

-- ============================================================
--  SEED DATA
-- ============================================================

-- Admin: username = admin / password = admin123
INSERT INTO `admins` (`username`,`email`,`password`,`full_name`,`role`) VALUES
('admin','admin@bazaar.com','$2y$12$zWpQkiorwoSeeIWbkVODceaxzUhpBCFb2FbLh6x8soBDMUlE6OJq2','Bazaar Administrator','super_admin');

-- Customers (password for all demo users: customer123)
INSERT INTO `users` (`full_name`,`email`,`phone`,`password`,`status`,`email_verified`) VALUES
('Aminul Haque','aminul@example.com','01710000001','$2y$12$5yGpItraWWyWHuj93fjgJe.4OFFVBs9GEpAgipgj1BXpHqd/qGINi',1,1),
('Priya Das','priya@example.com','01710000002','$2y$12$5yGpItraWWyWHuj93fjgJe.4OFFVBs9GEpAgipgj1BXpHqd/qGINi',1,1),
('Rahim Uddin','rahim@example.com','01710000003','$2y$12$5yGpItraWWyWHuj93fjgJe.4OFFVBs9GEpAgipgj1BXpHqd/qGINi',1,0);

INSERT INTO `addresses` (`user_id`,`label`,`recipient_name`,`phone`,`address_line`,`city`,`state`,`postal_code`,`country`,`is_default`) VALUES
(1,'Home','Aminul Haque','01710000001','House 12, Road 5, Dhanmondi','Dhaka','Dhaka','1205','Bangladesh',1),
(2,'Home','Priya Das','01710000002','Flat 3B, Gulshan Avenue','Dhaka','Dhaka','1212','Bangladesh',1),
(3,'Office','Rahim Uddin','01710000003','Level 4, Agrabad Commercial Area','Chattogram','Chattogram','4100','Bangladesh',1);

-- Brands
INSERT INTO `brands` (`name`,`slug`,`description`,`sort_order`) VALUES
('VoltEdge','voltedge','Consumer electronics and smart devices.',1),
('AeroFit','aerofit','Sports, fitness and outdoor gear.',2),
('ZenTech','zentech','Laptops, wearables and audio.',3),
('BrightLife','brightlife','Home and living essentials.',4),
('PureGlow','pureglow','Beauty, skincare and personal care.',5),
('NovaHome','novahome','Furniture and kitchen accessories.',6),
('StreamLine','streamline','Fashion and lifestyle wear.',7),
('LittleJoy','littlejoy','Toys, games and baby products.',8);

-- Categories (top-level + subcategories)
INSERT INTO `categories` (`parent_id`,`name`,`slug`,`description`,`icon`,`show_on_home`,`sort_order`) VALUES
(NULL,'Electronics','electronics','Mobile phones, laptops, audio and more.','tv',1,1),
(NULL,'Fashion','fashion','Clothing and accessories for everyone.','shirt',1,2),
(NULL,'Home & Living','home-living','Furniture, decor and kitchenware.','home',1,3),
(NULL,'Beauty & Health','beauty-health','Skincare, cosmetics and wellness.','sparkles',1,4),
(NULL,'Sports & Outdoors','sports-outdoors','Fitness equipment and outdoor gear.','dumbbell',1,5),
(NULL,'Toys & Games','toys-games','Fun for kids and the young at heart.','gamepad',1,6),
(NULL,'Groceries','groceries','Daily essentials, snacks and drinks.','cart',1,7),
(NULL,'Automotive','automotive','Car and bike accessories.','car',1,8),
(NULL,'Books & Stationery','books-stationery','Books, pens and office supplies.','book',1,9),
(NULL,'Baby & Moms','baby-moms','Essentials for babies and mothers.','baby',1,10),
(NULL,'Smartphones','smartphones','Mobile phones and tablets.',NULL,0,1),
(NULL,'Laptops & Computers','laptops-computers','Laptops, desktops and peripherals.',NULL,0,2),
(NULL,'Audio & Wearables','audio-wearables','Headphones, earbuds and smartwatches.',NULL,0,3),
(NULL,'Men''s Fashion','mens-fashion','Men''s clothing and accessories.',NULL,0,4),
(NULL,'Women''s Fashion','womens-fashion','Women''s clothing and accessories.',NULL,0,5),
(NULL,'Kids & Baby Fashion','kids-fashion','Clothing for kids and babies.',NULL,0,6),
(NULL,'Furniture','furniture','Sofas, beds, desks and storage.',NULL,0,7),
(NULL,'Kitchen & Dining','kitchen-dining','Cookware and dining accessories.',NULL,0,8),
(NULL,'Skincare & Cosmetics','skincare-cosmetics','Beauty essentials and makeup.',NULL,0,9),
(NULL,'Fitness','fitness','Gym and workout equipment.',NULL,0,10),
(NULL,'Toys','toys','Educational and classic toys.',NULL,0,11),
(NULL,'Snacks & Drinks','snacks-drinks','Beverages and packaged snacks.',NULL,0,12),
(NULL,'Car Accessories','car-accessories','In-car gadgets and accessories.',NULL,0,13),
(NULL,'Books','books','Fiction, academic and self-help books.',NULL,0,14);

UPDATE `categories` SET `parent_id`=1  WHERE `slug` IN ('smartphones','laptops-computers','audio-wearables');
UPDATE `categories` SET `parent_id`=2  WHERE `slug` IN ('mens-fashion','womens-fashion','kids-fashion');
UPDATE `categories` SET `parent_id`=3  WHERE `slug` IN ('furniture','kitchen-dining');
UPDATE `categories` SET `parent_id`=4  WHERE `slug` IN ('skincare-cosmetics');
UPDATE `categories` SET `parent_id`=5  WHERE `slug` IN ('fitness');
UPDATE `categories` SET `parent_id`=6  WHERE `slug` IN ('toys');
UPDATE `categories` SET `parent_id`=7  WHERE `slug` IN ('snacks-drinks');
UPDATE `categories` SET `parent_id`=8  WHERE `slug` IN ('car-accessories');
UPDATE `categories` SET `parent_id`=9  WHERE `slug` IN ('books');

-- ------------------------------------------------------------
-- 60+ Products
-- ------------------------------------------------------------
INSERT INTO `products` (`category_id`,`brand_id`,`name`,`slug`,`sku`,`short_description`,`price`,`sale_price`,`cost_price`,`stock`,`low_stock_threshold`,`weight`,`is_featured`,`is_flash_sale`,`is_best_seller`,`is_new`,`sold_count`,`viewed_count`,`rating_avg`,`rating_count`,`created_at`) VALUES
(11,1,'VoltEdge Nebula 5G Smartphone 128GB','voltedge-nebula-5g-smartphone-128gb','VE-NB5G','6.7 inch AMOLED display, 64MP triple camera, 5000mAh battery.',26999,23999,21000,45,5,0.21,1,1,1,0,183,742,4.50,128,NOW() - INTERVAL 30 DAY),
(11,1,'VoltEdge Sonic 5.0 Smartphone','voltedge-sonic-5-smartphone','VE-SN5','Compact phone with 90Hz display and 128GB storage.',17999,15999,13800,0,5,0.19,0,0,0,1,212,920,4.30,96,NOW() - INTERVAL 25 DAY),
(12,3,'ZenTech UltraBook 14 Pro Laptop','zentech-ultrabook-14-pro','ZT-UB14','14 inch FHD, 16GB RAM, 512GB SSD, backlit keyboard.',89999,82999,74000,12,3,1.40,1,0,0,0,64,411,4.60,73,NOW() - INTERVAL 40 DAY),
(12,3,'ZenTech Cube Mini Desktop PC','zentech-cube-mini-desktop','ZT-CMB','Compact desktop with Intel i5, 8GB RAM, 256GB SSD.',45999,42999,38800,7,3,3.10,0,0,0,1,21,140,4.20,18,NOW() - INTERVAL 12 DAY),
(13,1,'ZenTech AirBuds Pro TWS','zentech-airbuds-pro-tws','ZT-ABP','Active noise cancelling wireless earbuds, 30h playtime.',3499,2799,1900,90,10,0.06,1,1,0,0,356,1400,4.40,210,NOW() - INTERVAL 22 DAY),
(13,3,'ZenTech Pulse Smart Watch Series 3','zentech-pulse-smart-watch-3','ZT-PW3','AMOLED screen, SpO2, heart rate, GPS, 7-day battery.',5499,4699,3800,33,5,0.05,1,0,1,0,142,600,4.50,88,NOW() - INTERVAL 35 DAY),
(13,1,'VoltEdge Max Bass Headphones','voltedge-max-bass-headphones','VE-MBH','Over-ear wireless headphones with deep bass.',2999,2499,1750,0,10,0.28,0,0,0,1,98,430,4.20,41,NOW() - INTERVAL 18 DAY),
(13,3,'ZenTech Buds Lite Earbuds','zentech-buds-lite','ZT-BL','Budget earbuds with touch controls and fast charge.',1499,1199,880,120,10,0.04,0,1,0,0,421,1700,4.10,265,NOW() - INTERVAL 20 DAY),
(11,1,'VoltEdge Power Bank 20000mAh','voltedge-power-bank-20000mah','VE-PB20','Dual output, 22.5W fast charging power bank.',1999,1699,1250,60,8,0.45,0,0,0,1,87,380,4.30,55,NOW() - INTERVAL 10 DAY),
(11,1,'VoltEdge USB-C Cable 3-Pack','voltedge-usb-c-cable-3pack','VE-UC3','Durable braided USB-C cables, 1m + 1m + 2m.',499,399,240,200,20,0.12,0,0,0,0,510,2000,4.60,330,NOW() - INTERVAL 50 DAY),
(12,1,'ZenTech Mechanical Keyboard RGB','zentech-mech-keyboard-rgb','ZT-KB1','Hot-swappable 87-key gaming keyboard.',6499,5499,4200,22,5,1.10,0,0,0,1,37,160,4.50,29,NOW() - INTERVAL 15 DAY),
(13,1,'ZenTech Wireless Mouse Silent','zentech-wireless-mouse','ZT-MS1','Quiet click 2.4G wireless mouse, 12 month battery.',999,799,520,75,10,0.09,0,0,0,0,188,820,4.40,120,NOW() - INTERVAL 28 DAY),
(14,7,'StreamLine Men Casual Shirt (Slim Fit)','streamline-men-casual-shirt','SL-MCS','Breathable cotton casual shirt, available in 4 colors.',1499,1199,760,80,10,0.30,1,0,0,1,124,540,4.30,74,NOW() - INTERVAL 8 DAY),
(14,7,'StreamLine Men Denim Jacket','streamline-men-denim-jacket','SL-MDJ','Classic blue denim jacket for men.',3499,2899,2050,35,5,0.90,0,0,0,0,58,260,4.50,41,NOW() - INTERVAL 32 DAY),
(14,7,'StreamLine Men Sports Shoes','streamline-men-sports-shoes','SL-MSS','Lightweight running shoes with cushioned sole.',2799,2299,1600,52,8,0.70,1,0,1,0,175,710,4.40,102,NOW() - INTERVAL 26 DAY),
(15,7,'StreamLine Women Kurti (Floral)','streamline-women-kurti','SL-WKL','Colorful floral printed cotton kurti.',1199,999,640,66,10,0.25,1,0,0,1,210,890,4.20,135,NOW() - INTERVAL 9 DAY),
(15,7,'StreamLine Women Handbag Crossbody','streamline-women-handbag','SL-WHB','Stylish PU leather crossbody handbag.',1899,1549,1100,44,6,0.55,0,0,1,0,96,420,4.30,60,NOW() - INTERVAL 21 DAY),
(15,7,'StreamLine Women Flat Sandals','streamline-women-sandals','SL-WFS','Comfortable everyday flat sandals.',1599,1299,900,58,8,0.40,0,0,0,0,134,570,4.10,88,NOW() - INTERVAL 19 DAY),
(16,7,'StreamLine Kids Sneakers','streamline-kids-sneakers','SL-KSN','Flexible canvas sneakers for kids.',999,799,520,70,10,0.30,0,0,0,1,186,740,4.50,116,NOW() - INTERVAL 11 DAY),
(14,7,'StreamLine Men Formal Trouser','streamline-men-formal-trouser','SL-MFT','Stretchable formal trousers, office ready.',1899,1549,1150,48,8,0.45,0,0,0,0,72,310,4.20,44,NOW() - INTERVAL 24 DAY),
(17,6,'NovaHome 3-Seater Sofa (Fabric)','novahome-3-seater-sofa','NH-SF3','Comfortable fabric 3-seater sofa, gray.',25999,22999,19000,8,2,42.00,1,0,0,0,19,110,4.30,15,NOW() - INTERVAL 55 DAY),
(17,6,'NovaHome Study Table with Bookshelf','novahome-study-table','NH-STB','Wooden study table with 2-tier bookshelf.',8999,7999,6200,25,3,26.00,1,0,1,0,34,180,4.40,26,NOW() - INTERVAL 33 DAY),
(18,6,'NovaHome Non-Stick Cookware Set 6pc','novahome-cookware-set','NH-CK6','Granite non-stick cookware set of 6 pieces.',6499,5499,4300,40,5,7.20,1,1,0,0,88,390,4.50,53,NOW() - INTERVAL 16 DAY),
(18,6,'NovaHome Coffee Maker 1.8L','novahome-coffee-maker','NH-CM1','Automatic drip coffee maker with glass carafe.',3999,3299,2600,30,5,1.60,0,0,0,1,67,300,4.30,44,NOW() - INTERVAL 7 DAY),
(18,6,'NovaHome Vacuum Flask 1L','novahome-vacuum-flask','NH-VF1','Keeps drinks hot or cold for 24 hours.',1299,1049,700,90,10,0.50,0,0,0,0,157,660,4.50,93,NOW() - INTERVAL 29 DAY),
(17,4,'BrightLife LED Table Lamp Touch','brightlife-led-table-lamp','BL-LT1','3-color dimmable touch LED lamp.',1599,1299,900,65,8,0.60,0,0,0,0,143,610,4.40,79,NOW() - INTERVAL 23 DAY),
(17,4,'BrightLife Wall Clock Silent','brightlife-wall-clock','BL-WC1','Silent quartz wall clock, 30cm.',1099,899,620,54,8,0.80,0,0,0,0,76,330,4.30,47,NOW() - INTERVAL 38 DAY),
(18,4,'BrightLife Electric Kettle 2L','brightlife-electric-kettle','BL-EK2','Stainless steel electric kettle, auto shut-off.',2399,1950,1400,47,6,1.10,0,0,0,1,92,410,4.40,58,NOW() - INTERVAL 6 DAY),
(17,4,'BrightLife Bedside Storage Organizer','brightlife-storage-organizer','BL-BO1','Multi-pocket hanging organizer.',799,649,430,100,10,0.35,0,0,0,0,168,720,4.30,104,NOW() - INTERVAL 27 DAY),
(19,5,'PureGlow Vitamin C Face Serum 30ml','pureglow-vitamin-c-serum','PG-VC30','Brightening serum for glowing skin.',1599,1299,880,58,8,0.12,1,0,1,0,203,870,4.60,121,NOW() - INTERVAL 31 DAY),
(19,5,'PureGlow Hydra Lotion 250ml','pureglow-hydra-lotion','PG-HL25','Deep hydration body lotion, no parabens.',999,849,560,120,15,0.28,0,0,0,0,132,560,4.30,70,NOW() - INTERVAL 36 DAY),
(19,5,'PureGlow Matte Lipstick Set (6 Shades)','pureglow-lipstick-set','PG-LP6','Creamy matte lipstick mini set.',1499,1199,820,45,6,0.14,0,1,0,0,94,400,4.40,52,NOW() - INTERVAL 13 DAY),
(19,5,'PureGlow Herbal Face Wash 100ml','pureglow-herbal-face-wash','PG-FW1','Gentle daily herbal face wash.',699,579,390,140,20,0.15,0,0,0,1,178,750,4.40,110,NOW() - INTERVAL 5 DAY),
(19,5,'PureGlow Sunscreen SPF50+ 60ml','pureglow-sunscreen-spf50','PG-SS60','Broad spectrum UV protection sunscreen.',1199,979,680,88,10,0.10,0,0,0,0,85,370,4.50,54,NOW() - INTERVAL 42 DAY),
(20,2,'AeroFit Adjustable Dumbbell 10kg','aerofit-adjustable-dumbbell-10kg','AF-DB10','Space saving adjustable dumbbell set.',7499,6499,5000,18,3,10.50,1,0,0,0,41,220,4.40,32,NOW() - INTERVAL 45 DAY),
(20,2,'AeroFit Yoga Mat 6mm TPE','aerofit-yoga-mat','AF-YM6','Non-slip eco-friendly yoga mat.',1499,1199,820,70,10,0.90,1,0,1,0,127,540,4.50,77,NOW() - INTERVAL 17 DAY),
(20,2,'AeroFit Resistance Bands Set (5pc)','aerofit-resistance-bands','AF-RB5','5 levels of portable resistance bands.',899,699,460,95,10,0.40,0,0,0,0,169,720,4.30,101,NOW() - INTERVAL 34 DAY),
(20,2,'AeroFit Sports Water Bottle 1L','aerofit-water-bottle','AF-WB1','Leak-proof motivational water bottle.',649,549,360,150,15,0.28,0,0,1,0,233,980,4.40,152,NOW() - INTERVAL 14 DAY),
(21,8,'LittleJoy Remote Control Car','littlejoy-rc-car','LJ-RC1','Fast RC car with 40m range, 30min run.',2499,2099,1500,40,5,1.20,0,0,0,1,108,470,4.50,66,NOW() - INTERVAL 4 DAY),
(21,8,'LittleJoy Educational Building Blocks 500pc','littlejoy-building-blocks','LJ-BB5','STEM building blocks, compatible set.',1999,1699,1180,55,8,1.50,1,0,0,0,136,590,4.40,88,NOW() - INTERVAL 37 DAY),
(21,8,'LittleJoy Puzzles for Kids (12-in-1)','littlejoy-puzzles','LJ-PZ12','12 colorful jigsaw puzzles for toddlers.',799,649,450,110,15,0.70,0,0,0,0,198,850,4.60,124,NOW() - INTERVAL 41 DAY),
(22,8,'LittleJoy Kids Snack Combo Pack','littlejoy-snack-combo','LJ-SC1','Assorted healthy snack pack (12 pieces).',1199,999,700,90,10,1.20,0,0,0,1,151,620,4.20,93,NOW() - INTERVAL 3 DAY),
(22,4,'BrightLife Green Tea 100 Bags','brightlife-green-tea','BL-GT1','Antioxidant rich green tea bags.',899,749,480,130,15,0.40,0,0,0,0,246,1050,4.50,164,NOW() - INTERVAL 39 DAY),
(22,4,'BrightLife Natural Honey 500g','brightlife-honey-500g','BL-HN1','Pure forest honey, no added sugar.',1299,1099,760,60,8,0.55,0,0,0,0,119,500,4.60,72,NOW() - INTERVAL 44 DAY),
(23,1,'VoltEdge Car Phone Holder Mount','voltedge-car-phone-holder','VE-PH1','Silicone dash mount for smartphones.',799,649,420,85,10,0.18,0,0,0,0,174,740,4.40,106,NOW() - INTERVAL 25 DAY),
(23,1,'VoltEdge Tire Pressure Gauge Digital','voltedge-tire-pressure-gauge','VE-TP1','Digital LED tire pressure gauge.',599,489,330,110,15,0.12,0,0,0,1,96,410,4.30,57,NOW() - INTERVAL 2 DAY),
(24,6,'NovaHome Productivity Planner 2026','novahome-planner-2026','NH-PL1','Hardcover weekly planner with stickers.',899,749,520,75,10,0.42,0,0,0,1,142,610,4.50,90,NOW() - INTERVAL 1 DAY),
(24,6,'NovaHome Gel Pen Set (12pc)','novahome-gel-pen-set','NH-GP12','Smooth 0.5mm gel pens, assorted colors.',549,449,300,160,20,0.20,0,0,0,0,228,960,4.50,149,NOW() - INTERVAL 43 DAY),
(24,6,'NovaHome Notebook A5 Bundle','novahome-notebook-a5','NH-NB5','Pack of 3 premium A5 notebooks, 120 pages.',999,849,580,85,10,0.65,0,0,0,0,117,490,4.40,71,NOW() - INTERVAL 30 DAY),
(11,1,'VoltEdge 30W Fast Charger','voltedge-30w-fast-charger','VE-30CH','USB-C PD 30W wall charger.',1299,1099,760,70,10,0.10,0,0,0,1,209,880,4.50,131,NOW() - INTERVAL 0 DAY),
(13,3,'ZenTech SoundBar 2.0 32W','zentech-soundbar-32w','ZT-SB32','Compact 32W TV soundbar, Bluetooth.',4999,4199,3400,28,5,2.10,1,1,0,0,63,280,4.30,39,NOW() - INTERVAL 21 DAY),
(20,2,'AeroFit Jump Rope Speed','aerofit-jump-rope','AF-JR1','Adjustable steel cable jump rope.',499,399,260,120,15,0.12,0,0,0,1,262,1100,4.50,170,NOW() - INTERVAL 0 DAY),
(19,5,'PureGlow Essential Oil Set (5x10ml)','pureglow-essential-oil-set','PG-EO5','5 aromatherapy pure essential oils.',2299,1899,1400,33,5,0.36,0,0,0,0,48,210,4.30,29,NOW() - INTERVAL 26 DAY),
(15,7,'StreamLine Women Saree (Cotton Silk)','streamline-women-saree','SL-WSR','Elegant cotton silk saree, hand woven.',5499,4699,3600,26,4,0.85,1,0,0,0,66,290,4.60,43,NOW() - INTERVAL 48 DAY),
(14,7,'StreamLine Men Slip-On Sandals','streamline-men-slip-ons','SL-MSO','Comfortable summer slip-on sandals.',1299,1049,720,62,8,0.45,0,0,0,0,154,640,4.30,95,NOW() - INTERVAL 18 DAY),
(17,4,'BrightLife Air Humidifier 3.2L','brightlife-air-humidifier','BL-AH32','Ultrasonic cool-mist humidifier.',3499,2899,2200,20,4,1.30,0,1,0,0,52,240,4.20,33,NOW() - INTERVAL 9 DAY),
(12,3,'ZenTech 1080p Webcam','zentech-webcam-1080p','ZT-WC1','Full HD webcam with noise mic.',2499,2099,1600,45,6,0.20,0,0,0,1,149,640,4.40,94,NOW() - INTERVAL 0 DAY),
(11,1,'VoltEdge Smart Band S2','voltedge-smart-band-s2','VE-SB2','Fitness tracker with 1.68 inch display.',1999,1699,1200,58,8,0.03,0,0,1,0,184,790,4.30,112,NOW() - INTERVAL 22 DAY);

-- product images
INSERT INTO `product_images` (`product_id`,`image`,`is_primary`,`sort_order`) VALUES
(1,'uploads/products/prod-1-1.jpg',1,1),(1,'uploads/products/prod-1-2.jpg',0,2),
(2,'uploads/products/prod-2-1.jpg',1,1),(2,'uploads/products/prod-2-2.jpg',0,2),
(3,'uploads/products/prod-3-1.jpg',1,1),(3,'uploads/products/prod-3-2.jpg',0,2),
(4,'uploads/products/prod-4-1.jpg',1,1),(4,'uploads/products/prod-4-2.jpg',0,2),
(5,'uploads/products/prod-5-1.jpg',1,1),(5,'uploads/products/prod-5-2.jpg',0,2),
(6,'uploads/products/prod-6-1.jpg',1,1),(6,'uploads/products/prod-6-2.jpg',0,2),
(7,'uploads/products/prod-7-1.jpg',1,1),(7,'uploads/products/prod-7-2.jpg',0,2),
(8,'uploads/products/prod-8-1.jpg',1,1),(8,'uploads/products/prod-8-2.jpg',0,2),
(9,'uploads/products/prod-9-1.jpg',1,1),
(10,'uploads/products/prod-10-1.jpg',1,1),
(11,'uploads/products/prod-11-1.jpg',1,1),(11,'uploads/products/prod-11-2.jpg',0,2),
(12,'uploads/products/prod-12-1.jpg',1,1),
(13,'uploads/products/prod-13-1.jpg',1,1),(13,'uploads/products/prod-13-2.jpg',0,2),
(14,'uploads/products/prod-14-1.jpg',1,1),
(15,'uploads/products/prod-15-1.jpg',1,1),(15,'uploads/products/prod-15-2.jpg',0,2),
(16,'uploads/products/prod-16-1.jpg',1,1),(16,'uploads/products/prod-16-2.jpg',0,2),
(17,'uploads/products/prod-17-1.jpg',1,1),(17,'uploads/products/prod-17-2.jpg',0,2),
(18,'uploads/products/prod-18-1.jpg',1,1),
(19,'uploads/products/prod-19-1.jpg',1,1),
(20,'uploads/products/prod-20-1.jpg',1,1),
(21,'uploads/products/prod-21-1.jpg',1,1),(21,'uploads/products/prod-21-2.jpg',0,2),
(22,'uploads/products/prod-22-1.jpg',1,1),(22,'uploads/products/prod-22-2.jpg',0,2),
(23,'uploads/products/prod-23-1.jpg',1,1),(23,'uploads/products/prod-23-2.jpg',0,2),
(24,'uploads/products/prod-24-1.jpg',1,1),
(25,'uploads/products/prod-25-1.jpg',1,1),
(26,'uploads/products/prod-26-1.jpg',1,1),(26,'uploads/products/prod-26-2.jpg',0,2),
(27,'uploads/products/prod-27-1.jpg',1,1),
(28,'uploads/products/prod-28-1.jpg',1,1),
(29,'uploads/products/prod-29-1.jpg',1,1),(29,'uploads/products/prod-29-2.jpg',0,2),
(30,'uploads/products/prod-30-1.jpg',1,1),(30,'uploads/products/prod-30-2.jpg',0,2),
(31,'uploads/products/prod-31-1.jpg',1,1),(31,'uploads/products/prod-31-2.jpg',0,2),
(32,'uploads/products/prod-32-1.jpg',1,1),
(33,'uploads/products/prod-33-1.jpg',1,1),
(34,'uploads/products/prod-34-1.jpg',1,1),(34,'uploads/products/prod-34-2.jpg',0,2),
(35,'uploads/products/prod-35-1.jpg',1,1),(35,'uploads/products/prod-35-2.jpg',0,2),
(36,'uploads/products/prod-36-1.jpg',1,1),
(37,'uploads/products/prod-37-1.jpg',1,1),
(38,'uploads/products/prod-38-1.jpg',1,1),(38,'uploads/products/prod-38-2.jpg',0,2),
(39,'uploads/products/prod-39-1.jpg',1,1),(39,'uploads/products/prod-39-2.jpg',0,2),
(40,'uploads/products/prod-40-1.jpg',1,1),
(41,'uploads/products/prod-41-1.jpg',1,1),(41,'uploads/products/prod-41-2.jpg',0,2),
(42,'uploads/products/prod-42-1.jpg',1,1),(42,'uploads/products/prod-42-2.jpg',0,2),
(43,'uploads/products/prod-43-1.jpg',1,1),(43,'uploads/products/prod-43-2.jpg',0,2),
(44,'uploads/products/prod-44-1.jpg',1,1),(44,'uploads/products/prod-44-2.jpg',0,2),
(45,'uploads/products/prod-45-1.jpg',1,1),(45,'uploads/products/prod-45-2.jpg',0,2),
(46,'uploads/products/prod-46-1.jpg',1,1),(46,'uploads/products/prod-46-2.jpg',0,2),
(47,'uploads/products/prod-47-1.jpg',1,1),(47,'uploads/products/prod-47-2.jpg',0,2),
(48,'uploads/products/prod-48-1.jpg',1,1),(48,'uploads/products/prod-48-2.jpg',0,2),
(49,'uploads/products/prod-49-1.jpg',1,1),
(50,'uploads/products/prod-50-1.jpg',1,1),(50,'uploads/products/prod-50-2.jpg',0,2),
(51,'uploads/products/prod-51-1.jpg',1,1),(51,'uploads/products/prod-51-2.jpg',0,2),
(52,'uploads/products/prod-52-1.jpg',1,1),(52,'uploads/products/prod-52-2.jpg',0,2),
(53,'uploads/products/prod-53-1.jpg',1,1),
(54,'uploads/products/prod-54-1.jpg',1,1),
(55,'uploads/products/prod-55-1.jpg',1,1),(55,'uploads/products/prod-55-2.jpg',0,2),
(56,'uploads/products/prod-56-1.jpg',1,1),(56,'uploads/products/prod-56-2.jpg',0,2),
(57,'uploads/products/prod-57-1.jpg',1,1),
(58,'uploads/products/prod-58-1.jpg',1,1),(58,'uploads/products/prod-58-2.jpg',0,2),
(59,'uploads/products/prod-59-1.jpg',1,1),
(60,'uploads/products/prod-60-1.jpg',1,1),(60,'uploads/products/prod-60-2.jpg',0,2);

-- Coupons
INSERT INTO `coupons` (`code`,`discount_type`,`discount_value`,`min_order`,`max_discount`,`start_date`,`end_date`,`usage_limit`,`status`) VALUES
('WELCOME10','percentage',10,500,500,'2026-01-01 00:00:00','2027-12-31 23:59:59',1000,1),
('SAVE50','fixed',50,1000,NULL,'2026-01-01 00:00:00','2027-12-31 23:59:59',500,1),
('FLASH15','percentage',15,2000,1000,'2026-01-01 00:00:00','2027-12-31 23:59:59',300,1),
('BAZAAR100','fixed',100,3000,NULL,'2026-01-01 00:00:00','2027-12-31 23:59:59',200,1),
('EXPIRED10','percentage',10,500,200,'2025-01-01 00:00:00','2025-12-31 23:59:59',50,0);

-- Banners
INSERT INTO `banners` (`title`,`subtitle`,`image`,`link`,`position`,`status`,`sort_order`,`start_date`,`end_date`) VALUES
('Mega Tech Week','Up to 40% off on smartphones, laptops & gadgets','uploads/banners/banner-hero-1.jpg','/deals.php','hero',1,1,'2026-01-01 00:00:00','2027-12-31 23:59:59'),
('Fashion Flash Sale','New season styles from just ৳9','uploads/banners/banner-hero-2.jpg','/flash-sale.php','hero',1,2,'2026-01-01 00:00:00','2027-12-31 23:59:59'),
('Home & Living Week','Decor your home with prices you''ll love','uploads/banners/banner-hero-3.jpg','/category.php?id=3','hero',1,3,'2026-01-01 00:00:00','2027-12-31 23:59:59'),
('Free Delivery','On orders over ৳ 499','uploads/banners/banner-promo-1.jpg','/','promo',1,1,'2026-01-01 00:00:00','2027-12-31 23:59:59'),
('Beauty Specials','Grab PureGlow, up to 25% off','uploads/banners/banner-deal-1.jpg','/category.php?id=4','deal',1,1,'2026-01-01 00:00:00','2027-12-31 23:59:59'),
('Sports Day','Fitness gear all under ৳50','uploads/banners/banner-cat-1.jpg','/category.php?id=5','category',1,1,'2026-01-01 00:00:00','2027-12-31 23:59:59');

-- Reviews
INSERT INTO `reviews` (`product_id`,`user_id`,`rating`,`title`,`review`) VALUES
(1,1,5,'Excellent phone','Battery life is superb and the camera is great for this price.'),
(1,2,4,'Very good','Works very smoothly. Slightly heavy but overall a good buy.'),
(3,1,5,'Perfect work laptop','Fast, light and the display is beautiful.'),
(5,2,5,'Best earbuds I owned','Noise cancelling works surprisingly well.'),
(5,3,4,'Good sound','Bass could be deeper but overall value is great.'),
(6,1,4,'Nice watch','Battery lasts a week as advertised. UI is clean.'),
(8,2,3,'Okay for the price','Decent sound, connection drops occasionally.'),
(13,3,5,'Great fabric','Fits perfectly and the cotton is comfortable.'),
(15,1,4,'Comfy shoes','Very light, good for daily running.'),
(16,2,4,'Beautiful kurti','Colors are vibrant, fabric is soft.'),
(21,3,5,'Really comfortable sofa','Solid build, looks premium in the living room.'),
(23,1,4,'Good cookware set','Non-stick holds up well. A bit heavy.'),
(30,2,5,'Amazing serum','Skin feels brighter within two weeks.'),
(35,3,4,'Great mat','Thick enough and no slipping.'),
(41,1,5,'Kids love it','Built strong and the remote range is decent.'),
(47,2,4,'Nice planner','Well designed, quality paper.'),
(49,3,5,'Charges fast','Compact and reliable.'),
(55,1,4,'Beautiful saree','Elegant design, lightweight.'),
(58,2,4,'Good webcam','Clear picture for meetings, mic is acceptable.'),
(60,3,5,'Love the band','Accurate tracking and bright screen.');

-- Orders + items
INSERT INTO `orders` (`order_no`,`user_id`,`customer_name`,`customer_email`,`customer_phone`,`shipping_address`,`shipping_city`,`shipping_state`,`shipping_postal`,`shipping_country`,`subtotal`,`discount`,`coupon_code`,`shipping_cost`,`total`,`payment_method`,`payment_status`,`order_status`,`placed_at`,`created_at`) VALUES
('BZ-2026-10001',1,'Aminul Haque','aminul@example.com','01710000001','House 12, Road 5, Dhanmondi','Dhaka','Dhaka','1205','Bangladesh',23999,0,NULL,0,23999,'cod','pending','delivered',NOW() - INTERVAL 45 DAY, NOW() - INTERVAL 45 DAY),
('BZ-2026-10002',1,'Aminul Haque','aminul@example.com','01710000001','House 12, Road 5, Dhanmondi','Dhaka','Dhaka','1205','Bangladesh',8279,288,NULL,49,8040,'cod','paid','confirmed',NOW() - INTERVAL 30 DAY, NOW() - INTERVAL 30 DAY),
('BZ-2026-10003',2,'Priya Das','priya@example.com','01710000002','Flat 3B, Gulshan Avenue','Dhaka','Dhaka','1212','Bangladesh',46197,4620,'FLASH15',0,41577,'bank','paid','shipped',NOW() - INTERVAL 20 DAY, NOW() - INTERVAL 20 DAY),
('BZ-2026-10004',3,'Rahim Uddin','rahim@example.com','01710000003','Level 4, Agrabad Commercial Area','Chattogram','Chattogram','4100','Bangladesh',11898,0,NULL,0,11898,'cod','pending','processing',NOW() - INTERVAL 12 DAY, NOW() - INTERVAL 12 DAY),
('BZ-2026-10005',2,'Priya Das','priya@example.com','01710000002','Flat 3B, Gulshan Avenue','Dhaka','Dhaka','1212','Bangladesh',7295,0,NULL,49,7344,'cod','pending','pending',NOW() - INTERVAL 2 DAY, NOW() - INTERVAL 2 DAY),
('BZ-2026-10006',1,'Aminul Haque','aminul@example.com','01710000001','House 12, Road 5, Dhanmondi','Dhaka','Dhaka','1205','Bangladesh',16896,1690,'WELCOME10',0,15206,'bank','paid','pending',NOW() - INTERVAL 1 DAY, NOW() - INTERVAL 1 DAY);

INSERT INTO `order_items` (`order_id`,`product_id`,`product_name`,`product_image`,`unit_price`,`quantity`,`subtotal`) VALUES
(1,1,'VoltEdge Nebula 5G Smartphone 128GB','uploads/products/prod-1-1.jpg',23999,1,23999),
(2,5,'ZenTech AirBuds Pro TWS','uploads/products/prod-5-1.jpg',2799,2,5598),
(2,12,'ZenTech Wireless Mouse Silent','uploads/products/prod-12-1.jpg',799,3,2397),
(2,10,'VoltEdge USB-C Cable 3-Pack','uploads/products/prod-10-1.jpg',284,1,284),
(3,3,'ZenTech UltraBook 14 Pro Laptop','uploads/products/prod-3-1.jpg',37998,1,37998),
(3,23,'NovaHome Non-Stick Cookware Set 6pc','uploads/products/prod-23-1.jpg',5499,1,5499),
(3,17,'PureGlow Vitamin C Face Serum 30ml','uploads/products/prod-17-1.jpg',1299,2,2598),
(4,30,'PureGlow Herbal Face Wash 100ml','uploads/products/prod-30-1.jpg',579,2,1158),
(4,19,'StreamLine Kids Sneakers','uploads/products/prod-19-1.jpg',799,3,2397),
(4,42,'BrightLife Green Tea 100 Bags','uploads/products/prod-42-1.jpg',749,2,1498),
(5,13,'StreamLine Men Casual Shirt (Slim Fit)','uploads/products/prod-13-1.jpg',1199,2,2398),
(5,14,'StreamLine Men Sports Shoes','uploads/products/prod-14-1.jpg',2299,2,4598),
(6,31,'PureGlow Matte Lipstick Set (6 Shades)','uploads/products/prod-31-1.jpg',1199,1,1199),
(6,38,'AeroFit Resistance Bands Set (5pc)','uploads/products/prod-38-1.jpg',699,2,1398);

-- Cart + Wishlist for demo users
INSERT INTO `cart` (`user_id`,`product_id`,`quantity`) VALUES
(1,5,1),(1,36,1),(2,1,1);

INSERT INTO `wishlist` (`user_id`,`product_id`) VALUES
(1,3),(1,5),(2,13),(3,23);

-- Settings
INSERT INTO `settings` (`setting_key`,`setting_value`,`group_name`) VALUES
('site_name','Bazaar','general'),
('site_tagline','Everyone''s Marketplace','general'),
('site_url','http://localhost/bazaar','general'),
('site_email','support@bazaar.local','general'),
('site_phone','+880 1710 000000','general'),
('site_logo','','general'),
('currency_symbol','৳','general'),
('currency_code','BDT','general'),
('free_shipping_threshold','499','shipping'),
('flat_shipping_cost','49','shipping'),
('cod_enabled','1','payment'),
('bank_enabled','1','payment'),
('online_enabled','0','payment'),
('bank_details','Bank: First National Bank\nAccount Name: Bazaar Commerce Ltd.\nAccount No: 1234-5678-9012\nRouting: 0981','payment'),
('announcement','Festive Season — Big savings on tech, fashion & home. Free delivery on orders over ৳499.','general'),
('meta_description','Shop millions of products at unbeatable prices. Electronics, fashion, home, beauty, sports and more.','seo');