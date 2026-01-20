<?php


require_once 'config.php';

/**
 * Log email to database (for demonstration)
 */
function logEmail($to, $subject, $message, $type = 'notification') {
    try {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare("
            INSERT INTO email_logs (recipient, subject, message, email_type, sent_at, status)
            VALUES (?, ?, ?, ?, NOW(), 'logged')
        ");
        $stmt->execute([$to, $subject, $message, $type]);
        return true;
    } catch(PDOException $e) {
        error_log("Email Log Error: " . $e->getMessage());
        return false;
    }
}

/**
 * Send Welcome Email
 */
function sendWelcomeEmail($user_id, $username, $full_name, $role) {
    $subject = "Welcome to " . APP_NAME;
    $message = "
        <h2>Welcome to " . APP_NAME . "!</h2>
        <p>Hello <strong>" . htmlspecialchars($full_name) . "</strong>,</p>
        <p>Your account has been successfully created with the following details:</p>
        <ul>
            <li><strong>Username:</strong> " . htmlspecialchars($username) . "</li>
            <li><strong>Role:</strong> " . ucfirst($role) . "</li>
        </ul>
        <p>You can now login and start using the system.</p>
        <p><a href='" . BASE_URL . "login.php'>Click here to login</a></p>
        <br>
        <p>Best regards,<br>The " . APP_NAME . " Team</p>
    ";
    
    return logEmail($username, $subject, $message, 'welcome');
}

/**
 * Send Account Approval Email
 */
function sendApprovalEmail($user_id, $username, $full_name) {
    $subject = "Your Account Has Been Approved";
    $message = "
        <h2>Account Approved!</h2>
        <p>Hello <strong>" . htmlspecialchars($full_name) . "</strong>,</p>
        <p>Great news! Your account has been approved by an administrator.</p>
        <p>You can now login and start using the system.</p>
        <p><a href='" . BASE_URL . "login.php'>Click here to login</a></p>
        <br>
        <p>Best regards,<br>The " . APP_NAME . " Team</p>
    ";
    
    return logEmail($username, $subject, $message, 'approval');
}

/**
 * Send Account Rejection Email
 */
function sendRejectionEmail($user_id, $username, $full_name, $reason = '') {
    $subject = "Account Registration Update";
    $message = "
        <h2>Account Registration Update</h2>
        <p>Hello <strong>" . htmlspecialchars($full_name) . "</strong>,</p>
        <p>We regret to inform you that your account registration could not be approved at this time.</p>
        " . ($reason ? "<p><strong>Reason:</strong> " . htmlspecialchars($reason) . "</p>" : "") . "
        <p>If you believe this is an error, please contact the administrator.</p>
        <br>
        <p>Best regards,<br>The " . APP_NAME . " Team</p>
    ";
    
    return logEmail($username, $subject, $message, 'rejection');
}

/**
 * Send Password Reset Email
 */
function sendPasswordResetEmail($user_id, $username, $full_name, $reset_token) {
    $reset_link = BASE_URL . "reset_password.php?token=" . $reset_token;
    
    $subject = "Password Reset Request";
    $message = "
        <h2>Password Reset Request</h2>
        <p>Hello <strong>" . htmlspecialchars($full_name) . "</strong>,</p>
        <p>We received a request to reset your password. Click the link below to create a new password:</p>
        <p><a href='" . $reset_link . "' style='background: #667eea; color: white; padding: 12px 24px; text-decoration: none; border-radius: 6px; display: inline-block;'>Reset Password</a></p>
        <p>Or copy and paste this link into your browser:</p>
        <p style='word-break: break-all;'>" . $reset_link . "</p>
        <p><strong>This link will expire in 1 hour.</strong></p>
        <p>If you didn't request this, please ignore this email.</p>
        <br>
        <p>Best regards,<br>The " . APP_NAME . " Team</p>
    ";
    
    return logEmail($username, $subject, $message, 'password_reset');
}

/**
 * Send Payment Receipt Email
 */
function sendPaymentReceiptEmail($user_id, $participant_name, $event_name, $amount_paid, $receipt_number) {
    $subject = "Payment Receipt - " . $event_name;
    $message = "
        <h2>Payment Received</h2>
        <p>Hello <strong>" . htmlspecialchars($participant_name) . "</strong>,</p>
        <p>Thank you for your payment. Here are the details:</p>
        <ul>
            <li><strong>Event:</strong> " . htmlspecialchars($event_name) . "</li>
            <li><strong>Amount Paid:</strong> " . formatMoney($amount_paid) . "</li>
            <li><strong>Receipt Number:</strong> " . htmlspecialchars($receipt_number) . "</li>
            <li><strong>Date:</strong> " . date('F d, Y H:i:s') . "</li>
        </ul>
        <p>Please keep this receipt for your records.</p>
        <br>
        <p>Best regards,<br>The " . APP_NAME . " Team</p>
    ";
    
    return logEmail($participant_name, $subject, $message, 'payment_receipt');
}

/**
 * Send Admin Notification for Pending Approval
 */
function notifyAdminPendingApproval($username, $full_name, $role) {
    try {
        $db = Database::getInstance()->getConnection();
        
        // Get all admin users
        $stmt = $db->query("SELECT user_id, username, full_name FROM users WHERE role = 'admin' AND is_active = 1");
        $admins = $stmt->fetchAll();
        
        $subject = "New User Registration Pending Approval";
        $message = "
            <h2>New User Registration</h2>
            <p>A new user has registered and is awaiting approval:</p>
            <ul>
                <li><strong>Username:</strong> " . htmlspecialchars($username) . "</li>
                <li><strong>Full Name:</strong> " . htmlspecialchars($full_name) . "</li>
                <li><strong>Role:</strong> " . ucfirst($role) . "</li>
                <li><strong>Registration Date:</strong> " . date('F d, Y H:i:s') . "</li>
            </ul>
            <p><a href='" . BASE_URL . "admin_approvals.php'>Click here to review pending approvals</a></p>
            <br>
            <p>" . APP_NAME . " System</p>
        ";
        
        foreach ($admins as $admin) {
            logEmail($admin['username'], $subject, $message, 'admin_notification');
        }
        
        return true;
    } catch(PDOException $e) {
        error_log("Admin Notification Error: " . $e->getMessage());
        return false;
    }
}

/**
 * Send Event Reminder Email
 */
function sendEventReminderEmail($participant_name, $event_name, $event_date, $event_location) {
    $subject = "Event Reminder - " . $event_name;
    $message = "
        <h2>Event Reminder</h2>
        <p>Hello <strong>" . htmlspecialchars($participant_name) . "</strong>,</p>
        <p>This is a reminder about the upcoming event:</p>
        <ul>
            <li><strong>Event:</strong> " . htmlspecialchars($event_name) . "</li>
            <li><strong>Date:</strong> " . date('F d, Y', strtotime($event_date)) . "</li>
            <li><strong>Location:</strong> " . htmlspecialchars($event_location) . "</li>
        </ul>
        <p>We look forward to seeing you there!</p>
        <br>
        <p>Best regards,<br>The " . APP_NAME . " Team</p>
    ";
    
    return logEmail($participant_name, $subject, $message, 'event_reminder');
}

/**
 * Get Email Log for Admin Review
 */
function getRecentEmailLogs($limit = 50) {
    try {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare("SELECT * FROM email_logs ORDER BY sent_at DESC LIMIT ?");
        $stmt->execute([$limit]);
        return $stmt->fetchAll();
    } catch(PDOException $e) {
        error_log("Get Email Logs Error: " . $e->getMessage());
        return [];
    }
}

// Create email_logs table if it doesn't exist
function createEmailLogsTable() {
    try {
        $db = Database::getInstance()->getConnection();
        $db->exec("
            CREATE TABLE IF NOT EXISTS email_logs (
                log_id INT AUTO_INCREMENT PRIMARY KEY,
                recipient VARCHAR(255) NOT NULL,
                subject VARCHAR(255) NOT NULL,
                message TEXT NOT NULL,
                email_type VARCHAR(50) DEFAULT 'notification',
                sent_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                status ENUM('logged', 'sent', 'failed') DEFAULT 'logged',
                INDEX idx_recipient (recipient),
                INDEX idx_email_type (email_type),
                INDEX idx_sent_at (sent_at)
            ) ENGINE=InnoDB
        ");
        return true;
    } catch(PDOException $e) {
        error_log("Create Email Logs Table Error: " . $e->getMessage());
        return false;
    }
}

// Initialize email logs table
createEmailLogsTable();

/**
 * PRODUCTION CONFIGURATION GUIDE:
 * 
 * To enable real email sending in production, you can use:
 * 
 * 1. PHPMailer (Recommended)
 *    composer require phpmailer/phpmailer
 *    
 * 2. SendGrid
 *    composer require sendgrid/sendgrid
 *    
 * 3. AWS SES
 *    composer require aws/aws-sdk-php
 *    
 * 4. Native PHP mail() function (not recommended for production)
 * 
 * Example PHPMailer implementation:
 * 
 * use PHPMailer\PHPMailer\PHPMailer;
 * 
 * function sendRealEmail($to, $subject, $message) {
 *     $mail = new PHPMailer(true);
 *     $mail->isSMTP();
 *     $mail->Host = 'smtp.example.com';
 *     $mail->SMTPAuth = true;
 *     $mail->Username = 'your-email@example.com';
 *     $mail->Password = 'your-password';
 *     $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
 *     $mail->Port = 587;
 *     $mail->setFrom('noreply@example.com', APP_NAME);
 *     $mail->addAddress($to);
 *     $mail->isHTML(true);
 *     $mail->Subject = $subject;
 *     $mail->Body = $message;
 *     return $mail->send();
 * }
 */
?>