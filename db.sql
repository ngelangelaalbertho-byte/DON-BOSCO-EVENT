-- ============================================================================
-- CONFERENCE MANAGEMENT SYSTEM - COMPLETE DATABASE SCHEMA
-- ============================================================================
-- Version: 2.0 (Complete with all enhancements)
-- Features: User management, Events, Registration, Payments, T-shirts,
--           Distribution, Activity logs, Email logs, Approval system,
--           Password reset functionality
-- ============================================================================

-- Drop existing database if exists and create fresh
DROP DATABASE IF EXISTS conference_management;
CREATE DATABASE conference_management CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE conference_management;

-- ============================================================================
-- USERS TABLE (Enhanced with Approval and Password Reset)
-- ============================================================================
CREATE TABLE users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NULL,
    phone VARCHAR(20) NULL,
    role ENUM('admin', 'registrar', 'cashier', 'distributor') NOT NULL,
    is_active TINYINT(1) DEFAULT 1,
    approval_status ENUM('pending', 'approved', 'rejected') DEFAULT 'approved',
    approved_by INT NULL,
    approved_at TIMESTAMP NULL,
    reset_token VARCHAR(100) NULL,
    reset_expires TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    created_by INT NULL,
    last_login TIMESTAMP NULL,
    INDEX idx_username (username),
    INDEX idx_role (role),
    INDEX idx_approval_status (approval_status),
    INDEX idx_reset_token (reset_token),
    FOREIGN KEY (approved_by) REFERENCES users(user_id) ON DELETE SET NULL,
    FOREIGN KEY (created_by) REFERENCES users(user_id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ============================================================================
-- EVENTS/CONFERENCES TABLE
-- ============================================================================
CREATE TABLE events (
    event_id INT AUTO_INCREMENT PRIMARY KEY,
    event_name VARCHAR(200) NOT NULL,
    event_description TEXT,
    event_date DATE NOT NULL,
    event_location VARCHAR(200) NOT NULL,
    amount_per_member DECIMAL(10,2) DEFAULT 0.00,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    created_by INT,
    INDEX idx_event_name (event_name),
    INDEX idx_event_date (event_date),
    INDEX idx_is_active (is_active),
    FOREIGN KEY (created_by) REFERENCES users(user_id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ============================================================================
-- REGISTRATION TABLE
-- ============================================================================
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
    notes TEXT NULL,
    INDEX idx_event_id (event_id),
    INDEX idx_brothers_name (brothers_name),
    INDEX idx_phone (phone_number),
    INDEX idx_place_from (place_from),
    FOREIGN KEY (event_id) REFERENCES events(event_id) ON DELETE CASCADE,
    FOREIGN KEY (registered_by) REFERENCES users(user_id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ============================================================================
-- PAYMENT TABLE
-- ============================================================================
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
    payment_method VARCHAR(50) NULL,
    notes TEXT NULL,
    INDEX idx_registration_id (registration_id),
    INDEX idx_event_id (event_id),
    INDEX idx_payment_status (payment_status),
    INDEX idx_receipt_number (receipt_number),
    UNIQUE KEY unique_registration_payment (registration_id),
    FOREIGN KEY (registration_id) REFERENCES registrations(registration_id) ON DELETE CASCADE,
    FOREIGN KEY (event_id) REFERENCES events(event_id) ON DELETE CASCADE,
    FOREIGN KEY (processed_by) REFERENCES users(user_id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ============================================================================
-- T-SHIRT ORDERS TABLE
-- ============================================================================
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
    ip_address VARCHAR(45) NULL,
    notes TEXT NULL,
    INDEX idx_event_id (event_id),
    INDEX idx_participant_name (participant_name),
    INDEX idx_category (category),
    INDEX idx_size (size),
    INDEX idx_color (color),
    FOREIGN KEY (event_id) REFERENCES events(event_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================================
-- DISTRIBUTION TABLE
-- ============================================================================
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
    INDEX idx_registration_id (registration_id),
    INDEX idx_event_id (event_id),
    INDEX idx_distribution_status (distribution_status),
    INDEX idx_receipt_number (receipt_number),
    FOREIGN KEY (order_id) REFERENCES tshirt_orders(order_id) ON DELETE CASCADE,
    FOREIGN KEY (registration_id) REFERENCES registrations(registration_id) ON DELETE SET NULL,
    FOREIGN KEY (event_id) REFERENCES events(event_id) ON DELETE CASCADE,
    FOREIGN KEY (distributed_by) REFERENCES users(user_id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ============================================================================
-- ACTIVITY LOGS TABLE
-- ============================================================================
CREATE TABLE activity_logs (
    log_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    action VARCHAR(100) NOT NULL,
    module VARCHAR(50) NOT NULL,
    description TEXT,
    ip_address VARCHAR(45),
    user_agent VARCHAR(255) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_user_id (user_id),
    INDEX idx_module (module),
    INDEX idx_action (action),
    INDEX idx_created_at (created_at),
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ============================================================================
-- EMAIL LOGS TABLE (NEW)
-- ============================================================================
CREATE TABLE email_logs (
    log_id INT AUTO_INCREMENT PRIMARY KEY,
    recipient VARCHAR(255) NOT NULL,
    subject VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    email_type VARCHAR(50) DEFAULT 'notification',
    sent_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    status ENUM('logged', 'sent', 'failed') DEFAULT 'logged',
    error_message TEXT NULL,
    INDEX idx_recipient (recipient),
    INDEX idx_email_type (email_type),
    INDEX idx_sent_at (sent_at),
    INDEX idx_status (status)
) ENGINE=InnoDB;

-- ============================================================================
-- USER APPROVAL NOTIFICATIONS TABLE (NEW)
-- ============================================================================
CREATE TABLE user_approval_notifications (
    notification_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    notification_type ENUM('new_registration', 'approval', 'rejection') DEFAULT 'new_registration',
    message TEXT,
    is_read TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    read_at TIMESTAMP NULL,
    INDEX idx_user_id (user_id),
    INDEX idx_is_read (is_read),
    INDEX idx_notification_type (notification_type),
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================================
-- SYSTEM SETTINGS TABLE (NEW)
-- ============================================================================
CREATE TABLE system_settings (
    setting_id INT AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(100) UNIQUE NOT NULL,
    setting_value TEXT,
    setting_type VARCHAR(50) DEFAULT 'text',
    description TEXT,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    updated_by INT,
    INDEX idx_setting_key (setting_key),
    FOREIGN KEY (updated_by) REFERENCES users(user_id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ============================================================================
-- INSERT DEFAULT DATA
-- ============================================================================

-- Default Admin User
-- Password: admin123 (hashed with bcrypt)
INSERT INTO users (username, password_hash, full_name, role, is_active, approval_status) 
VALUES ('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'System Administrator', 'admin', 1, 'approved');

-- Default System Settings
INSERT INTO system_settings (setting_key, setting_value, setting_type, description) VALUES
('system_name', 'Conference Management System', 'text', 'Name of the system'),
('require_approval', '0', 'boolean', 'Require admin approval for new user registrations'),
('email_enabled', '0', 'boolean', 'Enable email notifications'),
('smtp_host', '', 'text', 'SMTP server host'),
('smtp_port', '587', 'text', 'SMTP server port'),
('smtp_username', '', 'text', 'SMTP username'),
('smtp_password', '', 'password', 'SMTP password'),
('from_email', 'noreply@example.com', 'text', 'From email address'),
('from_name', 'Conference Management System', 'text', 'From name'),
('session_timeout', '3600', 'number', 'Session timeout in seconds'),
('max_login_attempts', '5', 'number', 'Maximum login attempts before lockout'),
('password_min_length', '6', 'number', 'Minimum password length'),
('records_per_page', '50', 'number', 'Number of records per page');

-- ============================================================================
-- CREATE VIEWS FOR REPORTING
-- ============================================================================

-- View: Registration Summary by Event
CREATE VIEW vw_registration_summary AS
SELECT 
    e.event_id,
    e.event_name,
    e.event_date,
    e.event_location,
    e.amount_per_member,
    COUNT(DISTINCT r.registration_id) AS total_registrations,
    SUM(r.total_members) AS total_members,
    ROUND(AVG(r.total_members), 2) AS avg_members_per_group,
    SUM(p.amount_paid) AS total_collected,
    SUM(p.total_amount_payable) AS total_expected,
    ROUND((SUM(p.amount_paid) / NULLIF(SUM(p.total_amount_payable), 0)) * 100, 2) AS collection_percentage
FROM events e
LEFT JOIN registrations r ON e.event_id = r.event_id
LEFT JOIN payments p ON r.registration_id = p.registration_id
GROUP BY e.event_id, e.event_name, e.event_date, e.event_location, e.amount_per_member;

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
    r.registration_date,
    p.payment_id,
    p.total_amount_payable,
    p.amount_paid,
    p.payment_status,
    p.receipt_number,
    p.payment_date,
    (p.total_amount_payable - p.amount_paid) AS balance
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
    SUM(t.quantity) AS total_quantity_ordered,
    COUNT(d.distribution_id) AS distributed_count,
    SUM(d.distributed_quantity) AS total_distributed,
    SUM(CASE WHEN d.distribution_status = 'complete' THEN 1 ELSE 0 END) AS complete_distributions,
    SUM(CASE WHEN d.distribution_status = 'invalid' THEN 1 ELSE 0 END) AS invalid_distributions,
    SUM(CASE WHEN d.distribution_status = 'pending' THEN 1 ELSE 0 END) AS pending_distributions
FROM events e
INNER JOIN tshirt_orders t ON e.event_id = t.event_id
LEFT JOIN distributions d ON t.order_id = d.order_id
GROUP BY e.event_id, e.event_name, t.category, t.size, t.color;

-- View: User Activity Summary
CREATE VIEW vw_user_activity AS
SELECT 
    u.user_id,
    u.username,
    u.full_name,
    u.role,
    COUNT(DISTINCT l.log_id) AS total_actions,
    MAX(l.created_at) AS last_activity,
    COUNT(DISTINCT DATE(l.created_at)) AS active_days,
    COUNT(DISTINCT l.module) AS modules_used
FROM users u
LEFT JOIN activity_logs l ON u.user_id = l.user_id
WHERE u.is_active = 1
GROUP BY u.user_id, u.username, u.full_name, u.role;

-- View: Pending User Approvals
CREATE VIEW vw_pending_users AS
SELECT 
    u.user_id,
    u.username,
    u.full_name,
    u.email,
    u.phone,
    u.role,
    u.created_at,
    u.approval_status,
    COUNT(DISTINCT r.registration_id) AS registration_count,
    COUNT(DISTINCT p.payment_id) AS payment_count,
    COUNT(DISTINCT d.distribution_id) AS distribution_count
FROM users u
LEFT JOIN registrations r ON u.user_id = r.registered_by
LEFT JOIN payments p ON u.user_id = p.processed_by
LEFT JOIN distributions d ON u.user_id = d.distributed_by
WHERE u.approval_status = 'pending'
GROUP BY u.user_id, u.username, u.full_name, u.email, u.phone, u.role, u.created_at, u.approval_status;

-- View: Event Dashboard Statistics
CREATE VIEW vw_event_dashboard AS
SELECT 
    e.event_id,
    e.event_name,
    e.event_date,
    COUNT(DISTINCT r.registration_id) AS total_registrations,
    SUM(r.total_members) AS total_participants,
    SUM(p.amount_paid) AS total_revenue,
    COUNT(DISTINCT t.order_id) AS total_tshirt_orders,
    COUNT(DISTINCT d.distribution_id) AS total_distributions,
    SUM(CASE WHEN p.payment_status = 'paid' THEN 1 ELSE 0 END) AS fully_paid_count,
    SUM(CASE WHEN p.payment_status = 'partial' THEN 1 ELSE 0 END) AS partial_paid_count,
    SUM(CASE WHEN p.payment_status = 'unpaid' THEN 1 ELSE 0 END) AS unpaid_count
FROM events e
LEFT JOIN registrations r ON e.event_id = r.event_id
LEFT JOIN payments p ON r.registration_id = p.registration_id
LEFT JOIN tshirt_orders t ON e.event_id = t.event_id
LEFT JOIN distributions d ON e.event_id = d.event_id
WHERE e.is_active = 1
GROUP BY e.event_id, e.event_name, e.event_date;

-- ============================================================================
-- STORED PROCEDURES
-- ============================================================================

-- Procedure: Auto-calculate Payment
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

-- Procedure: Update Payment Status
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

-- Procedure: Get Event Statistics
DELIMITER //
CREATE PROCEDURE sp_get_event_stats(IN evt_id INT)
BEGIN
    SELECT 
        e.event_id,
        e.event_name,
        e.event_date,
        e.event_location,
        e.amount_per_member,
        COUNT(DISTINCT r.registration_id) AS total_registrations,
        SUM(r.total_members) AS total_members,
        SUM(p.total_amount_payable) AS total_expected,
        SUM(p.amount_paid) AS total_collected,
        COUNT(DISTINCT t.order_id) AS total_tshirt_orders,
        COUNT(DISTINCT d.distribution_id) AS total_distributions
    FROM events e
    LEFT JOIN registrations r ON e.event_id = r.event_id
    LEFT JOIN payments p ON r.registration_id = p.registration_id
    LEFT JOIN tshirt_orders t ON e.event_id = t.event_id
    LEFT JOIN distributions d ON e.event_id = d.event_id
    WHERE e.event_id = evt_id
    GROUP BY e.event_id, e.event_name, e.event_date, e.event_location, e.amount_per_member;
END //
DELIMITER ;

-- ============================================================================
-- TRIGGERS
-- ============================================================================

-- Trigger: Auto-calculate payment after registration
DELIMITER //
CREATE TRIGGER trg_after_registration_insert
AFTER INSERT ON registrations
FOR EACH ROW
BEGIN
    CALL sp_calculate_payment(NEW.registration_id);
    
    -- Log activity
    INSERT INTO activity_logs (user_id, action, module, description, ip_address)
    VALUES (NEW.registered_by, 'New Registration', 'Registration', 
            CONCAT('Registered: ', NEW.brothers_name, ' with ', NEW.total_members, ' members'),
            '0.0.0.0');
END //
DELIMITER ;

-- Trigger: Update payment status after amount change
DELIMITER //
CREATE TRIGGER trg_before_payment_update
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

-- Trigger: Log user updates
DELIMITER //
CREATE TRIGGER trg_after_user_update
AFTER UPDATE ON users
FOR EACH ROW
BEGIN
    IF OLD.approval_status = 'pending' AND NEW.approval_status = 'approved' THEN
        INSERT INTO activity_logs (user_id, action, module, description, ip_address)
        VALUES (NEW.approved_by, 'User Approved', 'Admin', 
                CONCAT('Approved user: ', NEW.username),
                '0.0.0.0');
    END IF;
    
    IF OLD.is_active = 1 AND NEW.is_active = 0 THEN
        INSERT INTO activity_logs (user_id, action, module, description, ip_address)
        VALUES (NEW.user_id, 'Account Deactivated', 'Admin', 
                CONCAT('Account deactivated: ', NEW.username),
                '0.0.0.0');
    END IF;
END //
DELIMITER ;

-- Trigger: Update registration when members change
DELIMITER //
CREATE TRIGGER trg_after_registration_update
AFTER UPDATE ON registrations
FOR EACH ROW
BEGIN
    IF OLD.total_members != NEW.total_members THEN
        CALL sp_calculate_payment(NEW.registration_id);
        
        INSERT INTO activity_logs (user_id, action, module, description, ip_address)
        VALUES (NEW.registered_by, 'Registration Updated', 'Registration',
                CONCAT('Updated members from ', OLD.total_members, ' to ', NEW.total_members, ' for ', NEW.brothers_name),
                '0.0.0.0');
    END IF;
END //
DELIMITER ;

-- ============================================================================
-- INDEXES FOR PERFORMANCE OPTIMIZATION
-- ============================================================================

-- Additional indexes for common queries
CREATE INDEX idx_payment_date ON payments(payment_date);
CREATE INDEX idx_distribution_date ON distributions(distribution_date);
CREATE INDEX idx_submission_date ON tshirt_orders(submission_date);
CREATE INDEX idx_user_last_login ON users(last_login);

-- Composite indexes for complex queries
CREATE INDEX idx_event_registration ON registrations(event_id, registration_date);
CREATE INDEX idx_event_payment_status ON payments(event_id, payment_status);
CREATE INDEX idx_event_category_size ON tshirt_orders(event_id, category, size);

-- ============================================================================
-- GRANT PERMISSIONS (Adjust as needed for production)
-- ============================================================================

-- Create application user (optional - for production)
-- CREATE USER 'cms_app'@'localhost' IDENTIFIED BY 'your_secure_password';
-- GRANT SELECT, INSERT, UPDATE, DELETE ON conference_management.* TO 'cms_app'@'localhost';
-- GRANT EXECUTE ON conference_management.* TO 'cms_app'@'localhost';
-- FLUSH PRIVILEGES;

-- ============================================================================
-- DATABASE INFORMATION
-- ============================================================================

SELECT 
    'Conference Management System Database' AS 'System',
    'Version 2.0 - Complete Edition' AS 'Version',
    DATABASE() AS 'Database Name',
    COUNT(*) AS 'Total Tables'
FROM information_schema.tables 
WHERE table_schema = DATABASE();

-- Show all tables
SELECT 
    table_name AS 'Table Name',
    table_rows AS 'Estimated Rows',
    ROUND(((data_length + index_length) / 1024 / 1024), 2) AS 'Size (MB)'
FROM information_schema.tables
WHERE table_schema = DATABASE()
ORDER BY table_name;

-- ============================================================================
-- END OF DATABASE SCHEMA
-- ============================================================================
-- 
-- NOTES:
-- 1. Default admin credentials: username='admin', password='admin123'
-- 2. Change admin password after first login
-- 3. Configure email settings in system_settings table
-- 4. All triggers and procedures are created automatically
-- 5. Views provide optimized reporting queries
-- 6. Foreign keys ensure referential integrity
-- 7. Indexes optimize query performance
-- 8. Activity logs track all important actions
-- 9. Email logs store notification history
-- 10. System settings allow runtime configuration
--
-- ============================================================================