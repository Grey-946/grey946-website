-- =========================================================================
-- GREY946 Digital Solutions - database schema
-- Import with:  mysql -u root < database/dbs.sql
-- (XAMPP MySQL / MariaDB, default root with empty password)
-- =========================================================================

CREATE DATABASE IF NOT EXISTS `grey946_db`
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE `grey946_db`;

-- -------------------------------------------------------------------------
-- Enquiries submitted through the public contact form (contact.php)
-- -------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `enquiries` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`        VARCHAR(120)  NOT NULL,
  `email`       VARCHAR(190)  NOT NULL,
  `phone`       VARCHAR(40)   DEFAULT NULL,
  `service`     VARCHAR(100)  DEFAULT NULL,
  `budget`      VARCHAR(100)  DEFAULT NULL,
  `message`     TEXT          NOT NULL,
  `status`      ENUM('new','in_progress','closed') NOT NULL DEFAULT 'new',
  `is_read`     TINYINT(1)    NOT NULL DEFAULT 0,
  `admin_notes` TEXT          DEFAULT NULL,
  `created_at`  TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`  TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_enquiries_created` (`created_at`),
  KEY `idx_enquiries_status` (`status`),
  KEY `idx_enquiries_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------------------------
-- Portfolio items managed from the admin dashboard
-- -------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `portfolio_items` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title`      VARCHAR(120)  NOT NULL,
  `category`   VARCHAR(120)  DEFAULT NULL,
  `description` TEXT         NOT NULL,
  `type`       ENUM('web','app','ecommerce','other') NOT NULL DEFAULT 'other',
  `image_src`  ENUM('demo','upload') NOT NULL DEFAULT 'demo',
  `demo_type`  ENUM('travel','school','shop') DEFAULT NULL,
  `image_url`  VARCHAR(255)  DEFAULT NULL,
  `featured`   TINYINT(1)    NOT NULL DEFAULT 0,
  `sort_order` INT           NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_portfolio_featured` (`featured`),
  KEY `idx_portfolio_sort` (`sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Seed the three demo portfolio items
INSERT INTO `portfolio_items` (`title`, `category`, `description`, `type`, `image_src`, `demo_type`, `featured`, `sort_order`) VALUES
  ('Travel Agency Website', 'Web design · PHP · MySQL', 'A polished travel website concept with tour listings, enquiry flows and destination content.', 'web', 'demo', 'travel', 1, 1),
  ('School Management System', 'Web application · Database', 'A concept for managing student records, attendance, fees and academic reports.', 'app', 'demo', 'school', 0, 2),
  ('E-commerce Store', 'E-commerce · PHP · MySQL', 'A storefront concept with product catalogues, shopping cart and order management.', 'ecommerce', 'demo', 'shop', 0, 3);

-- -------------------------------------------------------------------------
-- Admin activity log (tracks login, status changes, notes, deletes, portfolio edits)
-- -------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `activity_log` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `action`     VARCHAR(60)   NOT NULL,
  `details`    TEXT          DEFAULT NULL,
  `created_at` TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_activity_created` (`created_at`),
  KEY `idx_activity_action` (`action`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------------------------
-- Key/value settings (admin credentials, editable from the dashboard)
-- -------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `settings` (
  `skey`   VARCHAR(60) NOT NULL,
  `svalue` TEXT        NOT NULL,
  PRIMARY KEY (`skey`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Seed admin credentials (username: admin / password: Grey946@2024).
-- The hash is bcrypt; regenerate with: php -r "echo password_hash('NEW', PASSWORD_DEFAULT);"
INSERT INTO `settings` (`skey`, `svalue`) VALUES
  ('admin_username', 'admin'),
  ('admin_password_hash', '$2y$12$bxVQZO9HvHAbw44R6vyRvOvmV6aN.9CsxR7u33TMK2UyU83FpdWfK')
ON DUPLICATE KEY UPDATE `skey` = `skey`;