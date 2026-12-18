-- ============================================================
-- HarvestLink database schema (MySQL 8 / MariaDB 10.4+, XAMPP)
-- Import with: mysql -u root < sql/schema.sql   (or phpMyAdmin > Import)
-- Rules: money/weights are DECIMAL (NFR-11), foreign keys enforced (NFR-13),
--        history rows are archived with is_active, never deleted.
-- ============================================================
DROP DATABASE IF EXISTS harvestlink;
CREATE DATABASE harvestlink CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE harvestlink;

-- 1. users: every person who can log in (FR-01, FR-02)
CREATE TABLE users (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name          VARCHAR(100) NOT NULL,
  username      VARCHAR(50)  NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,              -- bcrypt via password_hash()
  role          ENUM('farmer','agent','accountant') NOT NULL,
  phone         VARCHAR(20)  NULL,
  is_active     TINYINT(1)   NOT NULL DEFAULT 1,
  created_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 2. routes: a collection route / SVG map zone (FR-11, FR-12, FR-27)
CREATE TABLE routes (
  id                INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name              VARCHAR(100) NOT NULL,
  zone_code         VARCHAR(20)  NOT NULL UNIQUE,   -- matches the id of a zone in the SVG map
  agent_id          INT UNSIGNED NULL,
  status            ENUM('not_started','collecting','completed') NOT NULL DEFAULT 'not_started',
  status_updated_at DATETIME     NULL,
  is_active         TINYINT(1)   NOT NULL DEFAULT 1,
  CONSTRAINT fk_routes_agent FOREIGN KEY (agent_id) REFERENCES users(id)
) ENGINE=InnoDB;

-- 3. farmers: profile of a farmer user (FR-05, FR-06)
CREATE TABLE farmers (
  id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id      INT UNSIGNED NOT NULL UNIQUE,        -- the farmer's login account
  route_id     INT UNSIGNED NULL,
  farmer_code  VARCHAR(20)  NOT NULL UNIQUE,        -- printed ID, e.g. HL-1042
  nic          VARCHAR(20)  NOT NULL UNIQUE,
  phone        VARCHAR(20)  NULL,
  address      VARCHAR(255) NULL,
  bank_name    VARCHAR(100) NULL,
  bank_account VARCHAR(30)  NULL,
  is_active    TINYINT(1)   NOT NULL DEFAULT 1,     -- archive instead of delete
  CONSTRAINT fk_farmers_user  FOREIGN KEY (user_id)  REFERENCES users(id),
  CONSTRAINT fk_farmers_route FOREIGN KEY (route_id) REFERENCES routes(id)
) ENGINE=InnoDB;

-- 4. products: the 7 crops (FR-08)
CREATE TABLE products (
  id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name           VARCHAR(60) NOT NULL UNIQUE,
  category       ENUM('tea','spice','herbal_flower','fragrant_flower') NOT NULL,
  moisture_fresh DECIMAL(5,2) NOT NULL DEFAULT 0.00,  -- default moisture % when fresh
  moisture_dried DECIMAL(5,2) NOT NULL DEFAULT 0.00,  -- default moisture % when dried
  is_active      TINYINT(1)   NOT NULL DEFAULT 1
) ENGINE=InnoDB;

-- 5. daily_rates: INSERT ONLY. Rate history is never overwritten (FR-09, FR-10).
--    "Today's rate" = newest row for the product with rate_date <= today.
CREATE TABLE daily_rates (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  product_id  INT UNSIGNED  NOT NULL,
  rate_date   DATE          NOT NULL,
  rate_per_kg DECIMAL(10,2) NOT NULL,
  set_by      INT UNSIGNED  NOT NULL,
  created_at  DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_rates_lookup (product_id, rate_date, id),
  CONSTRAINT fk_rates_product FOREIGN KEY (product_id) REFERENCES products(id),
  CONSTRAINT fk_rates_user    FOREIGN KEY (set_by)     REFERENCES users(id)
) ENGINE=InnoDB;

-- 6. collections: one weighed batch (FR-13 to FR-19)
--    Stores the values actually used (moisture, coarse, rate) so old batches never change (FR-18).
CREATE TABLE collections (
  id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  farmer_id      INT UNSIGNED  NOT NULL,
  agent_id       INT UNSIGNED  NOT NULL,
  product_id     INT UNSIGNED  NOT NULL,
  collected_on   DATE          NOT NULL,
  crop_condition ENUM('fresh','dried') NOT NULL,
  gross_kg       DECIMAL(10,2) NOT NULL,
  tare_kg        DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  moisture_pct   DECIMAL(5,2)  NOT NULL DEFAULT 0.00,
  coarse_kg      DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  net_kg         DECIMAL(10,2) NOT NULL,            -- calculated by PHP only (FR-17)
  rate_used      DECIMAL(10,2) NOT NULL,
  payout_amount  DECIMAL(12,2) NOT NULL,            -- net_kg x rate_used, by PHP
  created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at     DATETIME NULL,
  INDEX idx_coll_farmer_date (farmer_id, collected_on),
  INDEX idx_coll_agent_date  (agent_id, collected_on),
  CONSTRAINT fk_coll_farmer  FOREIGN KEY (farmer_id)  REFERENCES farmers(id),
  CONSTRAINT fk_coll_agent   FOREIGN KEY (agent_id)   REFERENCES users(id),
  CONSTRAINT fk_coll_product FOREIGN KEY (product_id) REFERENCES products(id)
) ENGINE=InnoDB;

-- 7. advances: cash or fertilizer taken by a farmer (FR-20, FR-21)
CREATE TABLE advances (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  farmer_id   INT UNSIGNED  NOT NULL,
  type        ENUM('cash','fertilizer') NOT NULL,
  amount      DECIMAL(12,2) NOT NULL,
  given_on    DATE          NOT NULL,
  notes       VARCHAR(255)  NULL,
  recorded_by INT UNSIGNED  NOT NULL,
  created_at  DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_adv_farmer_date (farmer_id, given_on),
  CONSTRAINT fk_adv_farmer FOREIGN KEY (farmer_id)   REFERENCES farmers(id),
  CONSTRAINT fk_adv_user   FOREIGN KEY (recorded_by) REFERENCES users(id)
) ENGINE=InnoDB;

-- 8. payouts: one row per farmer per month (FR-28 to FR-32)
--    status: draft -> approved -> finalized. A finalized month is locked (FR-31).
CREATE TABLE payouts (
  id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  farmer_id       INT UNSIGNED  NOT NULL,
  pay_month       CHAR(7)       NOT NULL,           -- 'YYYY-MM'
  net_total_kg    DECIMAL(12,2) NOT NULL,
  gross_value     DECIMAL(14,2) NOT NULL,
  advances_total  DECIMAL(14,2) NOT NULL,
  pay_amount      DECIMAL(14,2) NOT NULL,           -- gross_value - advances_total
  status          ENUM('draft','approved','finalized') NOT NULL DEFAULT 'draft',
  approved_by     INT UNSIGNED  NULL,
  created_at      DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_payout_farmer_month (farmer_id, pay_month),
  CONSTRAINT fk_pay_farmer FOREIGN KEY (farmer_id)   REFERENCES farmers(id),
  CONSTRAINT fk_pay_user   FOREIGN KEY (approved_by) REFERENCES users(id)
) ENGINE=InnoDB;
