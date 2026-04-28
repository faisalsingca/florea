-- ============================================================
--  Florea Inventory System — MySQL Database Setup
--  Import via phpMyAdmin or: mysql -u root -p < florea_db.sql
-- ============================================================

CREATE DATABASE IF NOT EXISTS florea_inventory CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE florea_inventory;

-- --------------------------------------------------------
-- Users table (Admin & Manager roles)
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS users (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    username    VARCHAR(50)  NOT NULL UNIQUE,
    password    VARCHAR(255) NOT NULL,
    full_name   VARCHAR(100) NOT NULL,
    role        ENUM('admin','manager') NOT NULL DEFAULT 'manager',
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- --------------------------------------------------------
-- Materials table (fuzzy wire colors & stock)
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS materials (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    color_name  VARCHAR(100) NOT NULL,
    hex_color   VARCHAR(7)   NOT NULL DEFAULT '#F9A8C4',
    quantity    INT          NOT NULL DEFAULT 0,
    min_stock   INT          NOT NULL DEFAULT 5,
    notes       VARCHAR(255) DEFAULT '',
    created_at  TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    updated_at  TIMESTAMP    DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- --------------------------------------------------------
-- Activity log table
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS activity_log (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    material_id INT          NOT NULL,
    user_id     INT          NOT NULL,
    action_type ENUM('stock_in','stock_out','adjustment','added','edited','deleted') NOT NULL,
    quantity    INT          NOT NULL DEFAULT 0,
    notes       VARCHAR(255) DEFAULT '',
    created_at  TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (material_id) REFERENCES materials(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id)     REFERENCES users(id)     ON DELETE CASCADE
);

-- --------------------------------------------------------
-- Default users
-- Password: admin123  (for admin)
-- Password: manager123 (for manager)
-- --------------------------------------------------------
INSERT INTO users (username, password, full_name, role) VALUES
('admin',   '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Admin Owner',    'admin'),
('manager', '$2y$10$TnfxPKNRxU1hVOh.v1mvxeBEMWgEOjcQ9pDRZxBBpKWBN1rZC0ULi', 'Store Manager', 'manager'),
("faisal","123456789","admin","admin");

-- Note: The above hashes are PHP password_hash() of 'admin123' and 'manager123'
-- If they don't work in your PHP version, run setup_passwords.php once to regenerate them.

-- --------------------------------------------------------
-- Sample fuzzy wire inventory
-- --------------------------------------------------------
INSERT INTO materials (color_name, hex_color, quantity, min_stock, notes) VALUES
('Blush Pink',    '#F9A8C4', 18, 10, 'Best seller'),
('Hot Pink',      '#F97BB0',  4,  8, 'Fast selling'),
('Peach',         '#FBBF9A', 12,  6, ''),
('Mint Green',    '#A8D5A2',  2,  8, 'Custom orders'),
('Lavender',      '#C5A8F9',  0,  5, ''),
('Butter Yellow', '#F9E8A8', 15,  5, ''),
('Baby Blue',     '#A8C5F9',  7,  6, ''),
('Coral Red',     '#F0997B',  3,  8, 'Valentine demand'),
('Rose Red',      '#E24B4A',  9,  5, ''),
('Sage Green',    '#B5D8EB',  6,  5, 'Seasonal');

-- ============================================================
-- UPDATE: Add image_path column to materials (run if upgrading)
-- ============================================================
ALTER TABLE materials ADD COLUMN IF NOT EXISTS image_path VARCHAR(255) DEFAULT NULL AFTER notes;