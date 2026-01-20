-- Conference Management System Database Schema
-- Drop existing database if exists and create fresh
DROP DATABASE IF EXISTS conference_management;
CREATE DATABASE conference_management CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE conference_management;

-- Users Table (Admin, Registrar, Cashier, Distributor)
CREATE TABLE users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    role ENUM('admin', 'registrar', 'cashier', 'distributor') NOT NULL,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    created_by INT,
    INDEX idx_username (username),
    INDEX idx_role (role)
) ENGINE=InnoDB;

-- Events/Conferences Table
CREATE TABLE events (
    event_id INT AUTO_INCREMENT PRIMARY KEY,
    event_name VARCHAR(200) NOT NULL,
    event_description TEXT,
    event_date DATE,
    event_location VARCHAR(200),
    amount_per_member DECIMAL(10,2) DEFAULT 0.00,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    created_by INT,
    INDEX idx_event_name (event_name),
    INDEX idx_is_active (is_active),
    FOREIGN KEY (created_by) REFERENCES users(user_id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Registration Table
CREATE TABLE registrations (
    registration_id INT AUTO_INCREMENT PRIMARY KEY,
    event_id INT NOT NULL,
    brothers_name VARCHAR(100) NOT NULL,
    total_members INT NOT NULL,
    place_from VARCHAR(150) NOT NULL,
    phone_number VARCHAR(20) NOT NULL,
    registration_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    registered_by INT,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_event_id (event_id),
    INDEX idx_brothers_name (brothers_name),
    INDEX idx_phone (phone_number),
    FOREIGN KEY (event_id) REFERENCES events(event_id) ON DELETE CASCADE,
    FOREIGN KEY (registered_by) REFERENCES users(user_id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Payment Table
CREATE TABLE payments (
    payment_id INT AUTO_INCREMENT PRIMARY KEY,
    registration_id INT NOT NULL,
    event_id INT NOT NULL,
    total_amount_payable DECIMAL(10,2) NOT NULL,
    amount_paid DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    payment_status ENUM('paid', 'partial', 'unpaid') DEFAULT 'unpaid',
    payment_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    processed_by INT,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    receipt_number VARCHAR(50) UNIQUE,
    INDEX idx_registration_id (registration_id),
    INDEX idx_event_id (event_id),
    INDEX idx_payment_status (payment_status),
    INDEX idx_receipt_number (receipt_number),
    FOREIGN KEY (registration_id) REFERENCES registrations(registration_id) ON DELETE CASCADE,
    FOREIGN KEY (event_id) REFERENCES events(event_id) ON DELETE CASCADE,
    FOREIGN KEY (processed_by) REFERENCES users(user_id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- T-Shirt Orders Table
CREATE TABLE tshirt_orders (
    order_id INT AUTO_INCREMENT PRIMARY KEY,
    event_id INT NOT NULL,
    participant_name VARCHAR(100) NOT NULL,
    category ENUM('youth', 'children') NOT NULL,
    size VARCHAR(10) NOT NULL,
    color VARCHAR(50) NOT NULL,
    quantity INT NOT NULL DEFAULT 1,
    submission_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_event_id (event_id),
    INDEX idx_participant_name (participant_name),
    INDEX idx_category (category),
    FOREIGN KEY (event_id) REFERENCES events(event_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Distribution Table
CREATE TABLE distributions (
    distribution_id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    registration_id INT,
    event_id INT NOT NULL,
    participant_name VARCHAR(100) NOT NULL,
    paid_members INT NOT NULL,
    distributed_quantity INT NOT NULL,
    distribution_status ENUM('complete', 'invalid', 'pending') DEFAULT 'pending',
    distribution_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    distributed_by INT,
    receipt_number VARCHAR(50) UNIQUE,
    notes TEXT,
    INDEX idx_order_id (order_id),
    INDEX idx_event_id (event_id),
    INDEX idx_distribution_status (distribution_status),
    INDEX idx_receipt_number (receipt_number),
    FOREIGN KEY (order_id) REFERENCES tshirt_orders(order_id) ON DELETE CASCADE,
    FOREIGN KEY (registration_id) REFERENCES registrations(registration_id) ON DELETE SET NULL,
    FOREIGN KEY (event_id) REFERENCES events(event_id) ON DELETE CASCADE,
    FOREIGN KEY (distributed_by) REFERENCES users(user_id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Activity Logs Table
CREATE TABLE activity_logs (
    log_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    action VARCHAR(100) NOT NULL,
    module VARCHAR(50) NOT NULL,
    description TEXT,
    ip_address VARCHAR(45),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_user_id (user_id),
    INDEX idx_module (module),
    INDEX idx_created_at (created_at),
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Insert Default Admin User
-- Password: admin123 (should be changed after first login)
INSERT INTO users (username, password_hash, full_name, role, is_active) 
VALUES ('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'System Administrator', 'admin', 1);

-- Create Views for Reports

-- View: Registration Summary by Event
CREATE VIEW vw_registration_summary AS
SELECT 
    e.event_id,
    e.event_name,
    COUNT(r.registration_id) AS total_registrations,
    SUM(r.total_members) AS total_members,
    SUM(p.amount_paid) AS total_collected,
    SUM(p.total_amount_payable) AS total_expected
FROM events e
LEFT JOIN registrations r ON e.event_id = r.event_id
LEFT JOIN payments p ON r.registration_id = p.registration_id
GROUP BY e.event_id, e.event_name;

-- View: Payment Status by Event
CREATE VIEW vw_payment_status AS
SELECT 
    e.event_id,
    e.event_name,
    r.registration_id,
    r.brothers_name,
    r.total_members,
    r.place_from,
    r.phone_number,
    p.total_amount_payable,
    p.amount_paid,
    p.payment_status,
    p.receipt_number,
    p.payment_date
FROM events e
INNER JOIN registrations r ON e.event_id = r.event_id
LEFT JOIN payments p ON r.registration_id = p.registration_id;

-- View: T-Shirt Distribution Summary
CREATE VIEW vw_distribution_summary AS
SELECT 
    e.event_id,
    e.event_name,
    t.category,
    t.size,
    t.color,
    COUNT(t.order_id) AS total_orders,
    SUM(t.quantity) AS total_quantity,
    COUNT(d.distribution_id) AS distributed_count,
    SUM(d.distributed_quantity) AS total_distributed
FROM events e
INNER JOIN tshirt_orders t ON e.event_id = t.event_id
LEFT JOIN distributions d ON t.order_id = d.order_id
GROUP BY e.event_id, e.event_name, t.category, t.size, t.color;

-- Stored Procedure: Auto-calculate Payment
DELIMITER //
CREATE PROCEDURE sp_calculate_payment(IN reg_id INT)
BEGIN
    DECLARE v_event_id INT;
    DECLARE v_total_members INT;
    DECLARE v_amount_per_member DECIMAL(10,2);
    DECLARE v_total_payable DECIMAL(10,2);
    
    SELECT r.event_id, r.total_members, e.amount_per_member
    INTO v_event_id, v_total_members, v_amount_per_member
    FROM registrations r
    INNER JOIN events e ON r.event_id = e.event_id
    WHERE r.registration_id = reg_id;
    
    SET v_total_payable = v_total_members * v_amount_per_member;
    
    INSERT INTO payments (registration_id, event_id, total_amount_payable, payment_status)
    VALUES (reg_id, v_event_id, v_total_payable, 'unpaid')
    ON DUPLICATE KEY UPDATE total_amount_payable = v_total_payable;
END //
DELIMITER ;

-- Stored Procedure: Update Payment Status
DELIMITER //
CREATE PROCEDURE sp_update_payment_status(IN pay_id INT)
BEGIN
    DECLARE v_total_payable DECIMAL(10,2);
    DECLARE v_amount_paid DECIMAL(10,2);
    
    SELECT total_amount_payable, amount_paid
    INTO v_total_payable, v_amount_paid
    FROM payments
    WHERE payment_id = pay_id;
    
    IF v_amount_paid >= v_total_payable THEN
        UPDATE payments SET payment_status = 'paid' WHERE payment_id = pay_id;
    ELSEIF v_amount_paid > 0 THEN
        UPDATE payments SET payment_status = 'partial' WHERE payment_id = pay_id;
    ELSE
        UPDATE payments SET payment_status = 'unpaid' WHERE payment_id = pay_id;
    END IF;
END //
DELIMITER ;

-- Trigger: Auto-calculate payment after registration
DELIMITER //
CREATE TRIGGER trg_after_registration_insert
AFTER INSERT ON registrations
FOR EACH ROW
BEGIN
    CALL sp_calculate_payment(NEW.registration_id);
END //
DELIMITER ;

-- Trigger: Update payment status after amount change
DELIMITER //
CREATE TRIGGER trg_after_payment_update
BEFORE UPDATE ON payments
FOR EACH ROW
BEGIN
    IF NEW.amount_paid >= NEW.total_amount_payable THEN
        SET NEW.payment_status = 'paid';
    ELSEIF NEW.amount_paid > 0 THEN
        SET NEW.payment_status = 'partial';
    ELSE
        SET NEW.payment_status = 'unpaid';
    END IF;
END //
DELIMITER ;

-- Trigger: Validate distribution quantity
DELIMITER //
CREATE TRIGGER trg_before_distribution_insert
BEFORE INSERT ON distributions
FOR EACH ROW
BEGIN
    IF NEW.distributed_quantity = NEW.paid_members THEN
        SET NEW.distribution_status = 'complete';
    ELSE
        SET NEW.distribution_status = 'invalid';
    END IF;
END //
DELIMITER ;