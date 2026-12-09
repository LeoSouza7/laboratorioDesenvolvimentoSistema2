-- =====================================================================
-- KLOP — Database schema
-- Database: controle (utf8mb4 / utf8mb4_unicode_ci)
-- Safe to run multiple times (IF NOT EXISTS everywhere).
-- =====================================================================

CREATE DATABASE IF NOT EXISTS `controle`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `controle`;

-- ---------------------------------------------------------------------
-- stores: each retail store (tenant). Every other table is isolated by store_id.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `stores` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`       VARCHAR(120) NOT NULL,
  `created_at` TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- users: store staff with role-based access (owner > manager > attendant)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `users` (
  `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `store_id`      INT UNSIGNED NOT NULL,
  `name`          VARCHAR(100) NOT NULL,
  `email`         VARCHAR(190) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `role`          ENUM('owner', 'manager', 'attendant') NOT NULL DEFAULT 'attendant',
  `created_at`    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_email` (`email`),
  KEY `idx_users_store_role` (`store_id`, `role`),
  CONSTRAINT `fk_users_store`
    FOREIGN KEY (`store_id`) REFERENCES `stores` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- categories: product categories, unique by name inside the same store
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `categories` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `store_id`   INT UNSIGNED NOT NULL,
  `name`       VARCHAR(80)  NOT NULL,
  `created_at` TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_categories_store_name` (`store_id`, `name`),
  CONSTRAINT `fk_categories_store`
    FOREIGN KEY (`store_id`) REFERENCES `stores` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- products: stock items. Quantity is UNSIGNED (stock can never be negative).
-- A category with linked products cannot be deleted (ON DELETE RESTRICT).
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `products` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `store_id`    INT UNSIGNED NOT NULL,
  `category_id` INT UNSIGNED NOT NULL,
  `name`        VARCHAR(150) NOT NULL,
  `quantity`    INT UNSIGNED NOT NULL DEFAULT 0,
  `created_at`  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_products_store_name` (`store_id`, `name`),
  KEY `idx_products_store_quantity` (`store_id`, `quantity`),
  KEY `idx_products_category` (`category_id`),
  CONSTRAINT `fk_products_store`
    FOREIGN KEY (`store_id`) REFERENCES `stores` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_products_category`
    FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `chk_products_quantity`
    CHECK (`quantity` >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- stock_movements: history of every "+" (in) and "-" (out) click.
-- Feeds the Dashboard rankings (Top 5 best sellers / Top 5 idle).
-- user_id becomes NULL if the staff member is removed (history is kept).
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `stock_movements` (
  `id`         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `store_id`   INT UNSIGNED    NOT NULL,
  `product_id` INT UNSIGNED    NOT NULL,
  `user_id`    INT UNSIGNED    NULL,
  `type`       ENUM('in', 'out') NOT NULL,
  `quantity`   INT UNSIGNED    NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_movements_ranking` (`store_id`, `type`, `created_at`, `product_id`, `quantity`),
  KEY `idx_movements_product_type_date` (`product_id`, `type`, `created_at`, `quantity`),
  KEY `idx_movements_user` (`user_id`),
  CONSTRAINT `fk_movements_store`
    FOREIGN KEY (`store_id`) REFERENCES `stores` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_movements_product`
    FOREIGN KEY (`product_id`) REFERENCES `products` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_movements_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `chk_movements_quantity`
    CHECK (`quantity` >= 1)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
