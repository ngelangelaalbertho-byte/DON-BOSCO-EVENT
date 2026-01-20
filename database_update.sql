-- Add approval system to existing database
USE conference_management;

-- Add approval status column to users table (if not exists)
ALTER TABLE users 
ADD COLUMN IF NOT EXISTS approval_status ENUM('pending', 'approved', 'rejected') DEFAULT 'approved' AFTER is_active,
ADD COLUMN IF NOT EXISTS approved_by INT NULL AFTER approval_status,
ADD COLUMN IF NOT EXISTS approved_at TIMESTAMP NULL AFTER approved_by;

-- Update existing users to approved status
UPDATE users SET approval_status = 'approved' WHERE approval_status IS NULL OR approval_status = 'pending';

-- Add foreign key for approved_by (if not exists)
-- Note: This may fail if constraint already exists, which is fine
ALTER TABLE users 
ADD CONSTRAINT fk_approved_by 
FOREIGN KEY (approved_by) REFERENCES users(user_id) ON DELETE SET NULL;

-- Create notification/alert table for pending approvals
CREATE TABLE IF NOT EXISTS user_approval_notifications (
    notification_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    notification_type ENUM('new_registration', 'approval', 'rejection') DEFAULT 'new_registration',
    message TEXT,
    is_read TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Create a view for pending user approvals
CREATE OR REPLACE VIEW vw_pending_users AS
SELECT 
    u.user_id,
    u.username,
    u.full_name,
    u.role,
    u.created_at,
    u.approval_status,
    COUNT(r.registration_id) as registration_count,
    COUNT(p.payment_id) as payment_count
FROM users u
LEFT JOIN registrations r ON u.user_id = r.registered_by
LEFT JOIN payments p ON u.user_id = p.processed_by
WHERE u.approval_status = 'pending'
GROUP BY u.user_id;

-- Trigger to create notification when new user registers
DELIMITER //
CREATE TRIGGER IF NOT EXISTS trg_notify_admin_new_user
AFTER INSERT ON users
FOR EACH ROW
BEGIN
    IF NEW.approval_status = 'pending' THEN
        -- Get all admin users and notify them
        INSERT INTO activity_logs (user_id, action, module, description, ip_address)
        VALUES (NEW.user_id, 'Self Registration Pending', 'Authentication', 
                CONCAT('New user pending approval: ', NEW.username, ' as ', NEW.role), 
                '0.0.0.0');
    END IF;
END //
DELIMITER ;

-- Optional: Set new self-registrations to require approval
-- Uncomment below if you want admin approval for new registrations
-- This will be handled in the register.php file instead