-- MediQuick Pharmacy - database schema
-- MySQL / MariaDB, InnoDB, utf8mb4
-- Run:  mysql -u root -P 3307 mediquick < database/schema.sql

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS notifications;
DROP TABLE IF EXISTS inquiry_replies;
DROP TABLE IF EXISTS inquiries;
DROP TABLE IF EXISTS payments;
DROP TABLE IF EXISTS prescriptions;
DROP TABLE IF EXISTS order_status_history;
DROP TABLE IF EXISTS order_items;
DROP TABLE IF EXISTS orders;
DROP TABLE IF EXISTS products;
DROP TABLE IF EXISTS categories;
DROP TABLE IF EXISTS users;
DROP TABLE IF EXISTS role_permissions;
DROP TABLE IF EXISTS roles;

SET FOREIGN_KEY_CHECKS = 1;

-- 1. roles ------------------------------------------------------------
CREATE TABLE roles (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  name        VARCHAR(40)  NOT NULL UNIQUE,
  description VARCHAR(200) NULL,
  created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. role_permissions --------------------------------------------------
CREATE TABLE role_permissions (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  role_id    INT         NOT NULL,
  permission VARCHAR(60) NOT NULL,
  UNIQUE KEY uq_role_permission (role_id, permission),
  CONSTRAINT fk_rp_role FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. users -------------------------------------------------------------
CREATE TABLE users (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  role_id       INT          NOT NULL,
  name          VARCHAR(120) NOT NULL,
  email         VARCHAR(190) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  phone         VARCHAR(30)  NULL,
  address       VARCHAR(400) NULL,
  is_active     TINYINT(1)   NOT NULL DEFAULT 1,
  created_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_users_role FOREIGN KEY (role_id) REFERENCES roles(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. categories --------------------------------------------------------
CREATE TABLE categories (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  name        VARCHAR(80)  NOT NULL UNIQUE,
  description VARCHAR(300) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. products ----------------------------------------------------------
CREATE TABLE products (
  id                    INT AUTO_INCREMENT PRIMARY KEY,
  category_id           INT            NOT NULL,
  name                  VARCHAR(160)   NOT NULL,
  description           TEXT           NULL,
  dosage                VARCHAR(300)   NULL,
  safety_info           TEXT           NULL,
  price                 DECIMAL(10,2)  NOT NULL,
  stock                 INT            NOT NULL DEFAULT 0,
  reorder_level         INT            NOT NULL DEFAULT 10,
  requires_prescription TINYINT(1)     NOT NULL DEFAULT 0,
  expiry_date           DATE           NULL,
  image                 VARCHAR(160)   NULL,
  is_active             TINYINT(1)     NOT NULL DEFAULT 1,
  created_at            DATETIME       NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_products_name (name),
  KEY idx_products_active (is_active),
  CONSTRAINT fk_products_category FOREIGN KEY (category_id) REFERENCES categories(id),
  CONSTRAINT chk_products_price CHECK (price >= 0),
  CONSTRAINT chk_products_stock CHECK (stock >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. orders ------------------------------------------------------------
CREATE TABLE orders (
  id                    INT AUTO_INCREMENT PRIMARY KEY,
  customer_id           INT           NOT NULL,
  total                 DECIMAL(10,2) NOT NULL,
  delivery_address      VARCHAR(400)  NOT NULL,
  contact_phone         VARCHAR(30)   NULL,
  requires_prescription TINYINT(1)    NOT NULL DEFAULT 0,
  status                ENUM('pending_review','awaiting_payment','rejected',
                             'paid','packed','dispatched','delivered','cancelled')
                        NOT NULL DEFAULT 'awaiting_payment',
  created_at            DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at            DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP
                        ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_orders_status (status),
  KEY idx_orders_customer (customer_id),
  CONSTRAINT fk_orders_customer FOREIGN KEY (customer_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. order_items -------------------------------------------------------
CREATE TABLE order_items (
  id           INT AUTO_INCREMENT PRIMARY KEY,
  order_id     INT           NOT NULL,
  product_id   INT           NOT NULL,
  product_name VARCHAR(160)  NOT NULL,   -- copied at purchase time
  unit_price   DECIMAL(10,2) NOT NULL,   -- copied at purchase time
  quantity     INT           NOT NULL,
  CONSTRAINT fk_items_order   FOREIGN KEY (order_id)   REFERENCES orders(id) ON DELETE CASCADE,
  CONSTRAINT fk_items_product FOREIGN KEY (product_id) REFERENCES products(id),
  CONSTRAINT chk_items_qty CHECK (quantity > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. order_status_history ---------------------------------------------
CREATE TABLE order_status_history (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  order_id   INT          NOT NULL,
  changed_by INT          NULL,
  status     VARCHAR(30)  NOT NULL,
  note       VARCHAR(300) NULL,
  changed_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_history_order (order_id),
  CONSTRAINT fk_history_order FOREIGN KEY (order_id)   REFERENCES orders(id) ON DELETE CASCADE,
  CONSTRAINT fk_history_user  FOREIGN KEY (changed_by) REFERENCES users(id)  ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 9. prescriptions -----------------------------------------------------
CREATE TABLE prescriptions (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  order_id      INT          NOT NULL,
  customer_id   INT          NOT NULL,
  reviewed_by   INT          NULL,
  file_name     VARCHAR(160) NOT NULL,   -- stored name, outside public/
  original_name VARCHAR(200) NOT NULL,
  mime_type     VARCHAR(80)  NOT NULL,
  file_size     INT          NOT NULL,
  status        ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  review_note   VARCHAR(400) NULL,
  created_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  reviewed_at   DATETIME     NULL,
  KEY idx_presc_status (status),
  CONSTRAINT fk_presc_order    FOREIGN KEY (order_id)    REFERENCES orders(id) ON DELETE CASCADE,
  CONSTRAINT fk_presc_customer FOREIGN KEY (customer_id) REFERENCES users(id),
  CONSTRAINT fk_presc_reviewer FOREIGN KEY (reviewed_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 10. payments ---------------------------------------------------------
CREATE TABLE payments (
  id           INT AUTO_INCREMENT PRIMARY KEY,
  order_id     INT           NOT NULL,
  provider_ref VARCHAR(100)  NOT NULL UNIQUE,  -- stops a repeated notice paying twice
  amount       DECIMAL(10,2) NOT NULL,
  method       VARCHAR(40)   NULL,
  status       ENUM('pending','paid','failed','cancelled') NOT NULL DEFAULT 'pending',
  paid_at      DATETIME      NULL,
  created_at   DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_payments_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 11. inquiries --------------------------------------------------------
CREATE TABLE inquiries (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  customer_id INT          NOT NULL,
  subject     VARCHAR(160) NOT NULL,
  message     TEXT         NOT NULL,
  status      ENUM('open','answered','closed') NOT NULL DEFAULT 'open',
  created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_inq_status (status),
  CONSTRAINT fk_inq_customer FOREIGN KEY (customer_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 12. inquiry_replies --------------------------------------------------
CREATE TABLE inquiry_replies (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  inquiry_id INT      NOT NULL,
  user_id    INT      NOT NULL,
  message    TEXT     NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_reply_inquiry FOREIGN KEY (inquiry_id) REFERENCES inquiries(id) ON DELETE CASCADE,
  CONSTRAINT fk_reply_user    FOREIGN KEY (user_id)    REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 13. notifications ----------------------------------------------------
CREATE TABLE notifications (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  user_id    INT          NOT NULL,
  message    VARCHAR(300) NOT NULL,
  link       VARCHAR(200) NULL,
  is_read    TINYINT(1)   NOT NULL DEFAULT 0,
  created_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_notif_user (user_id, is_read),
  CONSTRAINT fk_notif_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
