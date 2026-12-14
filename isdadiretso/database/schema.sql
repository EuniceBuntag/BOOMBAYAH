-- =====================================================================
-- IsdaDiretso: A Fisherfolk-to-Consumer Seafood Pre-Ordering and
-- Delivery Management System
-- File: database/schema.sql
-- Target: MySQL 8.0+  /  MariaDB 10.4+ (the "MySQL" bundled with XAMPP)
--
-- Based on the schema in the IsdaDiretso proposal (pages 30-35).
-- Additions (documented in docs/DATABASE.md):
--   roles, consumer_profiles, product_images, login_attempts,
--   support_messages, system_settings, orders.seller_id,
--   orders.contact_name / contact_phone, products.allow_delivery /
--   allow_pickup, seller_profiles pickup location columns,
--   products.allow_preparation / fishing_method / harvest_location,
--   cart_items/order_items.preparation, support_requests.category /
--   preferred_contact (fields shown in the Figma prototype).
-- Run this on a clean database, then run database/seed.sql.
-- =====================================================================

CREATE DATABASE IF NOT EXISTS isdadiretso
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;
USE isdadiretso;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS system_settings;
DROP TABLE IF EXISTS support_messages;
DROP TABLE IF EXISTS support_requests;
DROP TABLE IF EXISTS audit_logs;
DROP TABLE IF EXISTS reviews;
DROP TABLE IF EXISTS notifications;
DROP TABLE IF EXISTS payments;
DROP TABLE IF EXISTS delivery_details;
DROP TABLE IF EXISTS order_status_history;
DROP TABLE IF EXISTS order_items;
DROP TABLE IF EXISTS orders;
DROP TABLE IF EXISTS cart_items;
DROP TABLE IF EXISTS carts;
DROP TABLE IF EXISTS product_availability;
DROP TABLE IF EXISTS product_images;
DROP TABLE IF EXISTS products;
DROP TABLE IF EXISTS categories;
DROP TABLE IF EXISTS delivery_personnel;
DROP TABLE IF EXISTS seller_profiles;
DROP TABLE IF EXISTS consumer_profiles;
DROP TABLE IF EXISTS login_attempts;
DROP TABLE IF EXISTS remember_tokens;
DROP TABLE IF EXISTS api_tokens;
DROP TABLE IF EXISTS users;
DROP TABLE IF EXISTS roles;
SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------------------
-- Roles (lookup table). users.role references roles.code.
-- ---------------------------------------------------------------------
CREATE TABLE roles (
  code        VARCHAR(20)  NOT NULL PRIMARY KEY,
  name        VARCHAR(60)  NOT NULL,
  description VARCHAR(255) NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Users: every account (consumer, seller, delivery, admin)
-- ---------------------------------------------------------------------
CREATE TABLE users (
  id               BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  full_name        VARCHAR(150) NOT NULL,
  email            VARCHAR(190) NOT NULL UNIQUE,
  password_hash    VARCHAR(255) NOT NULL,
  phone            VARCHAR(30)  NULL,
  address          TEXT         NULL,
  latitude         DECIMAL(10,7) NULL,
  longitude        DECIMAL(10,7) NULL,
  role             VARCHAR(20)  NOT NULL DEFAULT 'customer',
  account_status   ENUM('active','pending','blocked') NOT NULL DEFAULT 'active',
  email_verified_at DATETIME NULL,
  last_login_at    DATETIME NULL,
  created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_users_role FOREIGN KEY (role) REFERENCES roles(code) ON UPDATE CASCADE ON DELETE RESTRICT,
  INDEX idx_users_role_status (role, account_status)
) ENGINE=InnoDB;

CREATE TABLE api_tokens (
  id           BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id      BIGINT UNSIGNED NOT NULL,
  token_name   VARCHAR(100) NOT NULL,
  token_hash   CHAR(64) NOT NULL UNIQUE,
  last_used_at DATETIME NULL,
  expires_at   DATETIME NULL,
  revoked_at   DATETIME NULL,
  created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_api_tokens_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_api_tokens_user (user_id)
) ENGINE=InnoDB;

CREATE TABLE remember_tokens (
  id             BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id        BIGINT UNSIGNED NOT NULL,
  selector       CHAR(24) NOT NULL UNIQUE,
  validator_hash CHAR(64) NOT NULL,
  expires_at     DATETIME NOT NULL,
  created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_remember_tokens_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_remember_tokens_expiry (expires_at)
) ENGINE=InnoDB;

-- Login throttling (security requirement: login-attempt limiting)
CREATE TABLE login_attempts (
  id           BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  email        VARCHAR(190) NOT NULL,
  ip_address   VARCHAR(45)  NOT NULL,
  was_success  BOOLEAN NOT NULL DEFAULT FALSE,
  attempted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_login_attempts_lookup (email, ip_address, attempted_at)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Role profiles
-- ---------------------------------------------------------------------
CREATE TABLE consumer_profiles (
  id                  BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id             BIGINT UNSIGNED NOT NULL UNIQUE,
  preferred_fulfillment ENUM('delivery','pickup') NOT NULL DEFAULT 'delivery',
  landmark            VARCHAR(190) NULL,
  created_at          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_consumer_profiles_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE seller_profiles (
  id                  BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id             BIGINT UNSIGNED NOT NULL UNIQUE,
  business_name       VARCHAR(150) NOT NULL,
  bio                 TEXT NULL,
  pickup_address      TEXT NULL,
  pickup_latitude     DECIMAL(10,7) NULL,
  pickup_longitude    DECIMAL(10,7) NULL,
  verification_status ENUM('pending','verified','rejected') NOT NULL DEFAULT 'pending',
  created_at          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_seller_profiles_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE delivery_personnel (
  id                  BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id             BIGINT UNSIGNED NOT NULL UNIQUE,
  vehicle_type        VARCHAR(80) NULL,
  plate_number        VARCHAR(30) NULL,
  license_number      VARCHAR(50) NULL,
  license_expiry      DATE NULL,
  license_photo_path  VARCHAR(255) NULL,   -- private file under storage/private/rider-ids (admin-only)
  verification_status ENUM('pending','verified','rejected') NOT NULL DEFAULT 'verified',
  rejection_reason    VARCHAR(255) NULL,
  reviewed_at         DATETIME NULL,
  availability_status ENUM('available','busy','offline') NOT NULL DEFAULT 'offline',
  service_area        VARCHAR(190) NULL,
  created_at          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_delivery_personnel_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Catalog
-- ---------------------------------------------------------------------
CREATE TABLE categories (
  id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name        VARCHAR(100) NOT NULL UNIQUE,
  description TEXT NULL,
  status      ENUM('active','archived') NOT NULL DEFAULT 'active',
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE products (
  id             BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  seller_id      BIGINT UNSIGNED NOT NULL,
  category_id    BIGINT UNSIGNED NOT NULL,
  name           VARCHAR(150) NOT NULL,
  description    TEXT NULL,
  price          DECIMAL(12,2) NOT NULL,
  unit           VARCHAR(40) NOT NULL DEFAULT 'kg',
  min_order_qty  DECIMAL(10,2) NOT NULL DEFAULT 1.00,
  max_order_qty  DECIMAL(10,2) NULL,
  allow_delivery BOOLEAN NOT NULL DEFAULT TRUE,
  allow_pickup   BOOLEAN NOT NULL DEFAULT TRUE,
  allow_preparation BOOLEAN NOT NULL DEFAULT TRUE,
  fishing_method VARCHAR(120) NULL,
  harvest_location VARCHAR(150) NULL,
  status         ENUM('active','archived','pending_review') NOT NULL DEFAULT 'pending_review',
  created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT chk_products_price   CHECK (price >= 0),
  CONSTRAINT chk_products_min_qty CHECK (min_order_qty > 0),
  CONSTRAINT chk_products_fulfil  CHECK (allow_delivery = 1 OR allow_pickup = 1),
  CONSTRAINT fk_products_seller   FOREIGN KEY (seller_id)   REFERENCES users(id)      ON DELETE RESTRICT,
  CONSTRAINT fk_products_category FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE RESTRICT,
  INDEX idx_products_catalog (category_id, status, name),
  INDEX idx_products_seller (seller_id, status)
) ENGINE=InnoDB;

CREATE TABLE product_images (
  id         BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  product_id BIGINT UNSIGNED NOT NULL,
  file_path  VARCHAR(255) NOT NULL,
  is_primary BOOLEAN NOT NULL DEFAULT FALSE,
  sort_order INT NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_product_images_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
  INDEX idx_product_images_product (product_id, is_primary)
) ENGINE=InnoDB;

-- Quantity remaining for a date = quantity_available - quantity_reserved
CREATE TABLE product_availability (
  id                 BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  product_id         BIGINT UNSIGNED NOT NULL,
  available_date     DATE NOT NULL,
  quantity_available DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  quantity_reserved  DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  preorder_deadline  DATETIME NULL,
  created_at         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT chk_availability_quantity CHECK (quantity_available >= 0),
  CONSTRAINT chk_availability_reserved CHECK (quantity_reserved >= 0 AND quantity_reserved <= quantity_available),
  CONSTRAINT fk_availability_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
  UNIQUE KEY uq_product_available_date (product_id, available_date),
  INDEX idx_availability_date (available_date, preorder_deadline)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Cart
-- ---------------------------------------------------------------------
CREATE TABLE carts (
  id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  customer_id BIGINT UNSIGNED NOT NULL UNIQUE,
  status      ENUM('active','converted','abandoned') NOT NULL DEFAULT 'active',
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_carts_customer FOREIGN KEY (customer_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE cart_items (
  id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  cart_id         BIGINT UNSIGNED NOT NULL,
  product_id      BIGINT UNSIGNED NOT NULL,
  availability_id BIGINT UNSIGNED NOT NULL,
  quantity        DECIMAL(10,2) NOT NULL,
  unit_price      DECIMAL(12,2) NOT NULL,
  preparation     ENUM('whole','cleaned','sliced') NOT NULL DEFAULT 'whole',
  created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT chk_cart_items_quantity CHECK (quantity > 0),
  CONSTRAINT fk_cart_items_cart    FOREIGN KEY (cart_id)    REFERENCES carts(id)    ON DELETE CASCADE,
  CONSTRAINT fk_cart_items_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE RESTRICT,
  CONSTRAINT fk_cart_items_availability FOREIGN KEY (availability_id) REFERENCES product_availability(id) ON DELETE RESTRICT,
  UNIQUE KEY uq_cart_line (cart_id, availability_id, preparation)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Orders. One order = one seller (a multi-seller cart is split at checkout)
-- ---------------------------------------------------------------------
CREATE TABLE orders (
  id                   BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_number         VARCHAR(30) NOT NULL UNIQUE,
  customer_id          BIGINT UNSIGNED NOT NULL,
  seller_id            BIGINT UNSIGNED NOT NULL,
  contact_name         VARCHAR(150) NOT NULL,
  contact_phone        VARCHAR(30)  NOT NULL,
  subtotal             DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  delivery_fee         DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  total_amount         DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  fulfillment_type     ENUM('delivery','pickup') NOT NULL,
  preferred_date       DATE NOT NULL,
  preferred_time_start TIME NULL,
  preferred_time_end   TIME NULL,
  special_instructions TEXT NULL,
  status ENUM('pending','seller_confirmed','seller_rejected','preparing','ready_for_pickup',
              'out_for_delivery','completed','cancelled') NOT NULL DEFAULT 'pending',
  created_at           DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at           DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT chk_orders_amounts CHECK (subtotal >= 0 AND delivery_fee >= 0 AND total_amount >= 0),
  CONSTRAINT fk_orders_customer FOREIGN KEY (customer_id) REFERENCES users(id) ON DELETE RESTRICT,
  CONSTRAINT fk_orders_seller   FOREIGN KEY (seller_id)   REFERENCES users(id) ON DELETE RESTRICT,
  INDEX idx_orders_customer_status (customer_id, status, created_at),
  INDEX idx_orders_seller_status (seller_id, status, created_at),
  INDEX idx_orders_status_date (status, preferred_date)
) ENGINE=InnoDB;

CREATE TABLE order_items (
  id                    BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_id              BIGINT UNSIGNED NOT NULL,
  product_id            BIGINT UNSIGNED NOT NULL,
  availability_id       BIGINT UNSIGNED NOT NULL,
  seller_id             BIGINT UNSIGNED NOT NULL,
  product_name_snapshot VARCHAR(150) NOT NULL,
  unit_snapshot         VARCHAR(40)  NOT NULL,
  unit_price            DECIMAL(12,2) NOT NULL,
  quantity              DECIMAL(10,2) NOT NULL,
  subtotal              DECIMAL(12,2) NOT NULL,
  preparation           ENUM('whole','cleaned','sliced') NOT NULL DEFAULT 'whole',
  created_at            DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT chk_order_items_quantity CHECK (quantity > 0),
  CONSTRAINT chk_order_items_amounts  CHECK (unit_price >= 0 AND subtotal >= 0),
  CONSTRAINT fk_order_items_order   FOREIGN KEY (order_id)   REFERENCES orders(id)   ON DELETE CASCADE,
  CONSTRAINT fk_order_items_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE RESTRICT,
  CONSTRAINT fk_order_items_availability FOREIGN KEY (availability_id) REFERENCES product_availability(id) ON DELETE RESTRICT,
  CONSTRAINT fk_order_items_seller  FOREIGN KEY (seller_id)  REFERENCES users(id)    ON DELETE RESTRICT,
  INDEX idx_order_items_seller (seller_id, order_id)
) ENGINE=InnoDB;

CREATE TABLE order_status_history (
  id         BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_id   BIGINT UNSIGNED NOT NULL,
  changed_by BIGINT UNSIGNED NULL,
  old_status VARCHAR(40) NULL,
  new_status VARCHAR(40) NOT NULL,
  note       TEXT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_history_order FOREIGN KEY (order_id)   REFERENCES orders(id) ON DELETE CASCADE,
  CONSTRAINT fk_history_user  FOREIGN KEY (changed_by) REFERENCES users(id)  ON DELETE SET NULL,
  INDEX idx_history_order_time (order_id, created_at)
) ENGINE=InnoDB;

-- Delivery record (only for fulfillment_type = 'delivery')
CREATE TABLE delivery_details (
  id                    BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_id              BIGINT UNSIGNED NOT NULL UNIQUE,
  address               TEXT NOT NULL,
  latitude              DECIMAL(10,7) NULL,
  longitude             DECIMAL(10,7) NULL,
  rider_latitude        DECIMAL(10,7) NULL,   -- live rider position (only while on the road)
  rider_longitude       DECIMAL(10,7) NULL,
  rider_accuracy_m      DECIMAL(8,1)  NULL,
  rider_updated_at      DATETIME NULL,
  distance_km           DECIMAL(8,2) NULL,
  delivery_fee          DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  assigned_personnel_id BIGINT UNSIGNED NULL,
  status ENUM('unassigned','assigned','picked_up','out_for_delivery','delivered','failed') NOT NULL DEFAULT 'unassigned',
  scheduled_date        DATE NULL,
  scheduled_time_start  TIME NULL,
  scheduled_time_end    TIME NULL,
  attempt_count         INT NOT NULL DEFAULT 0,
  remarks               TEXT NULL,
  delivered_at          DATETIME NULL,
  created_at            DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at            DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_delivery_details_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
  CONSTRAINT fk_delivery_details_personnel FOREIGN KEY (assigned_personnel_id) REFERENCES delivery_personnel(id) ON DELETE SET NULL,
  INDEX idx_delivery_status_schedule (status, scheduled_date),
  INDEX idx_delivery_assignee (assigned_personnel_id, status)
) ENGINE=InnoDB;

CREATE TABLE payments (
  id               BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_id         BIGINT UNSIGNED NOT NULL UNIQUE,
  method           ENUM('cash_on_delivery','cash_pickup','simulated_gateway','online_gateway') NOT NULL,
  gateway          VARCHAR(60) NULL,
  reference_number VARCHAR(120) NULL,
  amount           DECIMAL(12,2) NOT NULL,
  status           ENUM('pending','paid','failed','refunded') NOT NULL DEFAULT 'pending',
  paid_at          DATETIME NULL,
  provider_payload JSON NULL,
  created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT chk_payments_amount CHECK (amount >= 0),
  CONSTRAINT fk_payments_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
  INDEX idx_payments_status (status, created_at)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Communication
-- ---------------------------------------------------------------------
CREATE TABLE notifications (
  id                BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id           BIGINT UNSIGNED NOT NULL,
  order_id          BIGINT UNSIGNED NULL,
  notification_type VARCHAR(60)  NOT NULL,
  title             VARCHAR(180) NOT NULL,
  message           TEXT NOT NULL,
  is_read           BOOLEAN NOT NULL DEFAULT FALSE,
  created_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  read_at           DATETIME NULL,
  CONSTRAINT fk_notifications_user  FOREIGN KEY (user_id)  REFERENCES users(id)  ON DELETE CASCADE,
  CONSTRAINT fk_notifications_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE SET NULL,
  INDEX idx_notifications_user_read (user_id, is_read, created_at)
) ENGINE=InnoDB;

-- Optional per proposal (item 14). Table reserved; feature listed as a future enhancement.
CREATE TABLE reviews (
  id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  customer_id BIGINT UNSIGNED NOT NULL,
  product_id  BIGINT UNSIGNED NOT NULL,
  order_id    BIGINT UNSIGNED NOT NULL,
  rating      TINYINT UNSIGNED NOT NULL,
  comment     TEXT NULL,
  status      ENUM('visible','hidden','pending') NOT NULL DEFAULT 'pending',
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT chk_reviews_rating CHECK (rating BETWEEN 1 AND 5),
  CONSTRAINT fk_reviews_customer FOREIGN KEY (customer_id) REFERENCES users(id)    ON DELETE RESTRICT,
  CONSTRAINT fk_reviews_product  FOREIGN KEY (product_id)  REFERENCES products(id) ON DELETE RESTRICT,
  CONSTRAINT fk_reviews_order    FOREIGN KEY (order_id)    REFERENCES orders(id)   ON DELETE RESTRICT,
  UNIQUE KEY uq_review_customer_product_order (customer_id, product_id, order_id)
) ENGINE=InnoDB;

CREATE TABLE support_requests (
  id               BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  reference_number VARCHAR(30) NOT NULL UNIQUE,
  user_id          BIGINT UNSIGNED NOT NULL,
  order_id         BIGINT UNSIGNED NULL,
  category         VARCHAR(40) NOT NULL DEFAULT 'general',
  preferred_contact ENUM('email','sms') NOT NULL DEFAULT 'email',
  subject          VARCHAR(180) NOT NULL,
  message          TEXT NOT NULL,
  status           ENUM('open','in_progress','resolved','closed') NOT NULL DEFAULT 'open',
  created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_support_user  FOREIGN KEY (user_id)  REFERENCES users(id)  ON DELETE CASCADE,
  CONSTRAINT fk_support_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE SET NULL,
  INDEX idx_support_user_status (user_id, status)
) ENGINE=InnoDB;

-- Replies in a support thread (consumer/seller/delivery <-> admin)
CREATE TABLE support_messages (
  id                 BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  support_request_id BIGINT UNSIGNED NOT NULL,
  sender_id          BIGINT UNSIGNED NULL,
  message            TEXT NOT NULL,
  created_at         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_support_messages_request FOREIGN KEY (support_request_id) REFERENCES support_requests(id) ON DELETE CASCADE,
  CONSTRAINT fk_support_messages_sender  FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE SET NULL,
  INDEX idx_support_messages_request (support_request_id, created_at)
) ENGINE=InnoDB;

-- Activity / audit log
CREATE TABLE audit_logs (
  id            BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  actor_user_id BIGINT UNSIGNED NULL,
  action        VARCHAR(100) NOT NULL,
  entity_type   VARCHAR(80)  NOT NULL,
  entity_id     BIGINT UNSIGNED NULL,
  metadata      JSON NULL,
  ip_address    VARCHAR(45) NULL,
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_audit_actor FOREIGN KEY (actor_user_id) REFERENCES users(id) ON DELETE SET NULL,
  INDEX idx_audit_entity (entity_type, entity_id, created_at),
  INDEX idx_audit_actor_time (actor_user_id, created_at)
) ENGINE=InnoDB;

-- Administrator-managed settings (no secrets here; secrets live in .env)
CREATE TABLE system_settings (
  setting_key   VARCHAR(80) NOT NULL PRIMARY KEY,
  setting_value VARCHAR(500) NOT NULL,
  description   VARCHAR(255) NULL,
  updated_by    BIGINT UNSIGNED NULL,
  updated_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_settings_user FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;
