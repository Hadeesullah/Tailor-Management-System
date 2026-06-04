-- Tailor Management System - Database Schema
-- MySQL / MariaDB

CREATE DATABASE IF NOT EXISTS tailor_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE tailor_db;

-- Admin panel users
CREATE TABLE IF NOT EXISTS users (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    name          VARCHAR(120) NOT NULL,
    email         VARCHAR(150) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role          ENUM('admin','manager') NOT NULL DEFAULT 'admin',
    created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Customers
CREATE TABLE IF NOT EXISTS customers (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    name       VARCHAR(120) NOT NULL,
    phone      VARCHAR(40),
    email      VARCHAR(150),
    gender     ENUM('male','female','other') NOT NULL DEFAULT 'male',
    address    VARCHAR(255),
    notes      TEXT,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Staff / Tailors
CREATE TABLE IF NOT EXISTS staff (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    name       VARCHAR(120) NOT NULL,
    phone      VARCHAR(40),
    specialty  VARCHAR(120),
    salary     DECIMAL(10,2) NOT NULL DEFAULT 0,
    status     ENUM('active','inactive') NOT NULL DEFAULT 'active',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Fabrics inventory
CREATE TABLE IF NOT EXISTS fabrics (
    id               INT AUTO_INCREMENT PRIMARY KEY,
    name             VARCHAR(120) NOT NULL,
    type             VARCHAR(80),
    color            VARCHAR(60),
    quantity_meters  DECIMAL(10,2) NOT NULL DEFAULT 0,
    price_per_meter  DECIMAL(10,2) NOT NULL DEFAULT 0,
    supplier         VARCHAR(120),
    created_at       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Measurements (linked to a customer)
CREATE TABLE IF NOT EXISTS measurements (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    customer_id   INT NOT NULL,
    garment_type  VARCHAR(80) NOT NULL,
    chest         DECIMAL(6,2),
    waist         DECIMAL(6,2),
    hip           DECIMAL(6,2),
    shoulder      DECIMAL(6,2),
    sleeve_length DECIMAL(6,2),
    neck          DECIMAL(6,2),
    inseam        DECIMAL(6,2),
    length        DECIMAL(6,2),
    notes         TEXT,
    taken_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_meas_customer FOREIGN KEY (customer_id)
        REFERENCES customers(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Orders
CREATE TABLE IF NOT EXISTS orders (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    order_no      VARCHAR(30) NOT NULL UNIQUE,
    customer_id   INT NOT NULL,
    staff_id      INT,
    fabric_id     INT,
    garment_type  VARCHAR(80) NOT NULL,
    description   TEXT,
    quantity      INT NOT NULL DEFAULT 1,
    price         DECIMAL(10,2) NOT NULL DEFAULT 0,
    advance_paid  DECIMAL(10,2) NOT NULL DEFAULT 0,
    status        ENUM('pending','in_progress','ready','delivered','cancelled') NOT NULL DEFAULT 'pending',
    order_date    DATE NOT NULL,
    due_date      DATE,
    created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_order_customer FOREIGN KEY (customer_id)
        REFERENCES customers(id) ON DELETE CASCADE,
    CONSTRAINT fk_order_staff FOREIGN KEY (staff_id)
        REFERENCES staff(id) ON DELETE SET NULL,
    CONSTRAINT fk_order_fabric FOREIGN KEY (fabric_id)
        REFERENCES fabrics(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE INDEX idx_orders_status ON orders(status);
CREATE INDEX idx_orders_due ON orders(due_date);
CREATE INDEX idx_meas_customer ON measurements(customer_id);
