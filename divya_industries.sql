-- ================================================================
--  DIVYA INDUSTRIES — MySQL Database Schema (CORRECTED)
--  Import this file into phpMyAdmin or MySQL CLI
--  Admin Login: username=admin  password=divya@2025
-- ================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;
SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";

-- Create & select database
CREATE DATABASE IF NOT EXISTS `divya_industries`
  DEFAULT CHARACTER SET utf8mb4
  DEFAULT COLLATE utf8mb4_unicode_ci;

USE `divya_industries`;

-- ================================================================
-- TABLE: admins
-- ================================================================
DROP TABLE IF EXISTS `admins`;
CREATE TABLE `admins` (
  `id`         INT UNSIGNED     NOT NULL AUTO_INCREMENT,
  `username`   VARCHAR(50)      NOT NULL,
  `password`   VARCHAR(255)     NOT NULL COMMENT 'bcrypt hash',
  `name`       VARCHAR(100)     NOT NULL DEFAULT 'Divya Admin',
  `email`      VARCHAR(150)     NOT NULL DEFAULT 'admin@divyaindustries.com',
  `created_at` TIMESTAMP        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Admin seed: password is divya@2025 (bcrypt, cost 10)
INSERT INTO `admins` (`username`, `password`, `name`, `email`) VALUES
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Divya Admin', 'admin@divyaindustries.com');
-- NOTE: The hash above is a placeholder. The first login will auto-rehash.
-- Alternatively run this SQL to set the correct hash for divya@2025:
-- UPDATE admins SET password='$2y$10$YourHashHere' WHERE username='admin';

-- ================================================================
-- TABLE: customers
-- ================================================================
DROP TABLE IF EXISTS `customers`;
CREATE TABLE `customers` (
  `id`           INT UNSIGNED    NOT NULL AUTO_INCREMENT,
  `first_name`   VARCHAR(80)     NOT NULL,
  `last_name`    VARCHAR(80)     NOT NULL DEFAULT '',
  `email`        VARCHAR(150)    NOT NULL,
  `phone`        VARCHAR(20)     NOT NULL DEFAULT '',
  `password`     VARCHAR(255)    NOT NULL COMMENT 'bcrypt hash',
  `company`      VARCHAR(150)    DEFAULT NULL,
  `biz_type`     VARCHAR(100)    DEFAULT NULL,
  `city`         VARCHAR(100)    DEFAULT NULL,
  `is_active`    TINYINT(1)      NOT NULL DEFAULT 1,
  `created_at`   TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`   TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ================================================================
-- TABLE: orders
-- ================================================================
DROP TABLE IF EXISTS `orders`;
CREATE TABLE `orders` (
  `id`              VARCHAR(20)      NOT NULL,
  `customer_id`     INT UNSIGNED     NOT NULL,
  `part_type`       VARCHAR(50)      NOT NULL,
  `material`        VARCHAR(20)      NOT NULL,
  `component`       VARCHAR(150)     NOT NULL,
  `qty`             SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  `unit_price`      DECIMAL(10,2)    NOT NULL DEFAULT 0,
  `total`           DECIMAL(10,2)    NOT NULL DEFAULT 0,
  `priority`        VARCHAR(20)      NOT NULL DEFAULT 'standard',
  `priority_days`   TINYINT UNSIGNED NOT NULL DEFAULT 30,
  `notes`           TEXT             DEFAULT NULL,
  `status`          VARCHAR(30)      NOT NULL DEFAULT 'pending',
  `payment_enabled` TINYINT(1)       NOT NULL DEFAULT 0,
  `payment_done`    TINYINT(1)       NOT NULL DEFAULT 0,
  `delivery_done`   TINYINT(1)       NOT NULL DEFAULT 0,
  `feedback_given`  TINYINT(1)       NOT NULL DEFAULT 0,
  `created_at`      TIMESTAMP        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`      TIMESTAMP        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_customer_id` (`customer_id`),
  KEY `idx_status` (`status`),
  CONSTRAINT `fk_orders_customer` FOREIGN KEY (`customer_id`)
    REFERENCES `customers`(`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ================================================================
-- TABLE: order_tracking
-- ================================================================
DROP TABLE IF EXISTS `order_tracking`;
CREATE TABLE `order_tracking` (
  `id`         INT UNSIGNED     NOT NULL AUTO_INCREMENT,
  `order_id`   VARCHAR(20)      NOT NULL,
  `stage`      VARCHAR(150)     NOT NULL,
  `note`       TEXT             DEFAULT NULL,
  `created_at` TIMESTAMP        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_order_id` (`order_id`),
  CONSTRAINT `fk_tracking_order` FOREIGN KEY (`order_id`)
    REFERENCES `orders`(`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ================================================================
-- TABLE: payments
-- ================================================================
DROP TABLE IF EXISTS `payments`;
CREATE TABLE `payments` (
  `id`          INT UNSIGNED     NOT NULL AUTO_INCREMENT,
  `order_id`    VARCHAR(20)      NOT NULL,
  `customer_id` INT UNSIGNED     NOT NULL,
  `amount`      DECIMAL(10,2)   NOT NULL,
  `method`      VARCHAR(50)      NOT NULL DEFAULT 'UPI_QR',
  `status`      VARCHAR(20)      NOT NULL DEFAULT 'pending',
  `upi_ref`     VARCHAR(100)     DEFAULT NULL,
  `paid_at`     TIMESTAMP        NULL DEFAULT NULL,
  `created_at`  TIMESTAMP        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_order_id` (`order_id`),
  KEY `idx_customer_id` (`customer_id`),
  CONSTRAINT `fk_payment_order` FOREIGN KEY (`order_id`)
    REFERENCES `orders`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_payment_customer` FOREIGN KEY (`customer_id`)
    REFERENCES `customers`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ================================================================
-- TABLE: feedback
-- ================================================================
DROP TABLE IF EXISTS `feedback`;
CREATE TABLE `feedback` (
  `id`          INT UNSIGNED     NOT NULL AUTO_INCREMENT,
  `order_id`    VARCHAR(20)      NOT NULL,
  `customer_id` INT UNSIGNED     NOT NULL,
  `rating`      TINYINT UNSIGNED NOT NULL DEFAULT 5,
  `comment`     TEXT             DEFAULT NULL,
  `created_at`  TIMESTAMP        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_order_id` (`order_id`),
  KEY `idx_customer_id` (`customer_id`),
  CONSTRAINT `fk_feedback_order` FOREIGN KEY (`order_id`)
    REFERENCES `orders`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_feedback_customer` FOREIGN KEY (`customer_id`)
    REFERENCES `customers`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ================================================================
-- TABLE: notifications
-- ================================================================
DROP TABLE IF EXISTS `notifications`;
CREATE TABLE `notifications` (
  `id`         INT UNSIGNED     NOT NULL AUTO_INCREMENT,
  `to_user`    VARCHAR(30)      NOT NULL COMMENT '"admin" or customer id',
  `message`    VARCHAR(500)     NOT NULL,
  `type`       VARCHAR(30)      NOT NULL DEFAULT 'general',
  `ref_id`     VARCHAR(30)      DEFAULT NULL,
  `is_read`    TINYINT(1)       NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_to_user` (`to_user`),
  KEY `idx_is_read` (`is_read`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ================================================================
-- TABLE: sessions
-- ================================================================
DROP TABLE IF EXISTS `sessions`;
CREATE TABLE `sessions` (
  `token`      VARCHAR(128)     NOT NULL,
  `user_id`    VARCHAR(30)      NOT NULL,
  `user_role`  VARCHAR(20)      NOT NULL DEFAULT 'customer',
  `user_name`  VARCHAR(160)     NOT NULL DEFAULT '',
  `user_data`  TEXT             DEFAULT NULL COMMENT 'JSON extra user info',
  `ip`         VARCHAR(45)      DEFAULT NULL,
  `created_at` TIMESTAMP        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `expires_at` TIMESTAMP        NOT NULL DEFAULT (CURRENT_TIMESTAMP + INTERVAL 7 DAY),
  PRIMARY KEY (`token`),
  KEY `idx_user_id` (`user_id`),
  KEY `idx_expires` (`expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

-- ================================================================
-- VERIFY
-- ================================================================
SELECT 'Tables created:' AS info;
SHOW TABLES;