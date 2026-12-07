-- ============================================================================
-- BT504(A) Internet & Web Technology (IWT) - Mini Project
-- Topic: Inventory Management System (StockPulse)
-- Database: inventory_db
-- ============================================================================

CREATE DATABASE IF NOT EXISTS inventory_db
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE inventory_db;

-- Drop tables in reverse dependency order if re-importing
DROP TABLE IF EXISTS stock_transactions;
DROP TABLE IF EXISTS items;
DROP TABLE IF EXISTS suppliers;
DROP TABLE IF EXISTS contact_messages;
DROP TABLE IF EXISTS users;

-- ----------------------------------------------------------------------------
-- 1. Users Table (Authentication & Session Tracking)
-- ----------------------------------------------------------------------------
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(120) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('admin', 'staff') NOT NULL DEFAULT 'staff',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ----------------------------------------------------------------------------
-- 2. Suppliers Table
-- ----------------------------------------------------------------------------
CREATE TABLE suppliers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    contact_person VARCHAR(100) NOT NULL,
    phone VARCHAR(25) NOT NULL,
    email VARCHAR(120) NOT NULL,
    address VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ----------------------------------------------------------------------------
-- 3. Items Table (Related to Suppliers via supplier_id)
-- ----------------------------------------------------------------------------
CREATE TABLE items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    sku VARCHAR(40) NOT NULL UNIQUE,
    name VARCHAR(120) NOT NULL,
    category VARCHAR(60) NOT NULL,
    supplier_id INT NULL,
    quantity INT NOT NULL DEFAULT 0,
    reorder_level INT NOT NULL DEFAULT 10,
    unit_price DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_items_supplier
        FOREIGN KEY (supplier_id) REFERENCES suppliers(id)
        ON DELETE SET NULL
        ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ----------------------------------------------------------------------------
-- 4. Stock Transactions Table (Related to Items, Users, and Suppliers)
-- ----------------------------------------------------------------------------
CREATE TABLE stock_transactions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    item_id INT NOT NULL,
    user_id INT NULL,
    supplier_id INT NULL,
    transaction_type ENUM('IN', 'OUT') NOT NULL,
    quantity INT NOT NULL,
    unit_price DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    reference_note VARCHAR(255) DEFAULT '',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_tx_item
        FOREIGN KEY (item_id) REFERENCES items(id)
        ON DELETE CASCADE
        ON UPDATE CASCADE,
    CONSTRAINT fk_tx_user
        FOREIGN KEY (user_id) REFERENCES users(id)
        ON DELETE SET NULL
        ON UPDATE CASCADE,
    CONSTRAINT fk_tx_supplier
        FOREIGN KEY (supplier_id) REFERENCES suppliers(id)
        ON DELETE SET NULL
        ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ----------------------------------------------------------------------------
-- 5. Contact Messages Table (Stores About/Contact inquiries)
-- ----------------------------------------------------------------------------
CREATE TABLE contact_messages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(120) NOT NULL,
    subject VARCHAR(150) NOT NULL,
    message TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ============================================================================
-- Seed Data for Testing & Demonstration
-- ============================================================================

-- Demo user accounts (password for both: Admin@123; upgraded to bcrypt hash on first login)
INSERT INTO users (full_name, username, email, password_hash, role) VALUES
('System Administrator', 'admin', 'admin@stockpulse.local', 'DEMO_PASSWORD_Admin@123', 'admin'),
('Inventory Staff', 'staff', 'staff@stockpulse.local', 'DEMO_PASSWORD_Admin@123', 'staff');

-- Suppliers
INSERT INTO suppliers (name, contact_person, phone, email, address) VALUES
('Apex Electronics Pvt. Ltd.', 'Rajesh Sharma', '+91-9876543210', 'sales@apexelectronics.in', 'Plot 14, Industrial Area, Indore, MP'),
('Nova Office Supplies', 'Priya Verma', '+91-9826011223', 'orders@novaoffice.in', '22 MG Road, Bhopal, MP'),
('Global Packaging Co.', 'Ankit Patel', '+91-9755099887', 'support@globalpack.co.in', 'Sector 3, Pithampur, MP'),
('Vertex Hardware Systems', 'Sneha Kulkarni', '+91-9981234567', 'contact@vertexhw.in', '88 Vijay Nagar, Indore, MP');

-- Items
INSERT INTO items (sku, name, category, supplier_id, quantity, reorder_level, unit_price) VALUES
('ELEC-101', 'Wireless Optical Mouse', 'Electronics', 1, 45, 15, 499.00),
('ELEC-102', 'Mechanical Keyboard USB', 'Electronics', 1, 8, 10, 1850.00),
('ELEC-103', '24-Inch LED Monitor', 'Electronics', 4, 14, 5, 9500.00),
('OFF-201', 'A4 Copier Paper (500 Sheets)', 'Stationery', 2, 120, 30, 260.00),
('OFF-202', 'Whiteboard Marker Set (4pc)', 'Stationery', 2, 6, 12, 120.00),
('PKG-301', 'Corrugated Shipping Box (Medium)', 'Packaging', 3, 200, 50, 35.00),
('PKG-302', 'Bubble Wrap Roll (50m)', 'Packaging', 3, 0, 8, 620.00),
('NET-401', 'CAT6 Ethernet Patch Cable (5m)', 'Networking', 4, 34, 10, 210.00);

-- Stock Transactions
INSERT INTO stock_transactions (item_id, user_id, supplier_id, transaction_type, quantity, unit_price, reference_note) VALUES
(1, 1, 1, 'IN', 50, 499.00, 'Initial opening stock - PO #1001'),
(1, 1, NULL, 'OUT', 5, 499.00, 'Issued to CS Lab 2'),
(2, 1, 1, 'IN', 15, 1850.00, 'Quarterly procurement - PO #1002'),
(2, 2, NULL, 'OUT', 7, 1850.00, 'Dispatched to Engineering Dept'),
(4, 1, 2, 'IN', 150, 260.00, 'Bulk stationery order - PO #1005'),
(4, 2, NULL, 'OUT', 30, 260.00, 'Exam cell distribution'),
(6, 1, 3, 'IN', 200, 35.00, 'Warehouse packaging restock'),
(7, 1, 3, 'IN', 10, 620.00, 'Initial packaging stock'),
(7, 2, NULL, 'OUT', 10, 620.00, 'Used for fragile shipment batch #44');
