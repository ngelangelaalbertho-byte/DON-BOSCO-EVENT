<?php
require_once 'config.php';

$message = '';
$error = '';
$success = false;
$valid_token = false;
$user_data = null;

// Get token from URL
$token = isset($_GET['token']) ? sanitize($_GET['token']) : '';

if (empty($token)) {
    $error = 'Invalid reset link';
} else {
    try {
        $db = Database::getInstance()->getConnection();
        
        // Verify token
        $stmt = $db->prepare("
            SELECT user_id, username, full_name, reset_expires 
            FROM users 
            WHERE reset_token = ? AND is_active = 1
        ");
        $stmt->execute([$token]);
        $user_data = $stmt->fetch();
        
        if (!$user_data) {
            $error = 'Invalid or expired reset link';
        } elseif (strtotime($user_data['reset_expires']) < time()) {
            $error = 'This reset link has expired. Please request a new one.';
        } else {
            $valid_token = true;
        }
    } catch(PDOException $e) {
        $error = 'System error. Please try again later.';
        error_log("Token Verification Error: " . $e->getMessage());
    }
}

// Handle password reset submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $valid_token) {
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    if (empty($new_password) || empty($confirm_password)) {
        $error = 'Please fill in all fields';
    } elseif (strlen($new_password) < 6) {
        $error = 'Password must be at least 6 characters long';
    } elseif ($new_password !== $confirm_password) {
        $error = 'Passwords do not match';
    } else {
        try {
            $db = Database::getInstance()->getConnection();
            
            // Update password
            $password_hash = password_hash($new_password, PASSWORD_DEFAULT);
            $stmt = $db->prepare("
                UPDATE users 
                SET password_hash = ?, reset_token = NULL, reset_expires = NULL 
                WHERE user_id = ?
            ");
            $stmt->execute([$password_hash, $user_data['user_id']]);
            
            // Log activity
            $stmt = $db->prepare("INSERT INTO activity_logs (user_id, action, module, description, ip_address) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([
                $user_data['user_id'],
                'Password Reset',
                'Authentication',
                "Password successfully reset for username: " . $user_data['username'],
                $_SERVER['REMOTE_ADDR']
            ]);
            
            $success = true;
            $message = 'Password reset successful! You can now login with your new password.';
            
            // Auto-redirect to login after 3 seconds
            header("refresh:3;url=login.php");
        } catch(PDOException $e) {
            $error = 'Failed to reset password. Please try again.';
            error_log("Password Reset Error: " . $e->getMessage());
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password - <?php echo APP_NAME; ?></title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        
        .container {
            background: #ffffff;
            border-radius: 16px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            width: 100%;
            max-width: 480px;
            padding: 40px;
            animation: slideUp 0.5s ease;
        }
        
        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .logo {
            text-align: center;
            margin-bottom: 30px;
        }
        
        .logo h1 {
            color: #2d3748;
            font-size: 28px;
            margin-bottom: 8px;
        }
        
        .logo p {
            color: #718096;
            font-size: 14px;
        }
        
        .user-info {
            background: #f7fafc;
            padding: 16px;
            border-radius: 8px;
            margin-bottom: 24px;
            text-align: center;
        }
        
        .user-info strong {
            color: #2d3748;
            font-size: 16px;
        }
        
        .user-info small {
            color: #718096;
            font-size: 13px;
        }
        
        .form-group {
            margin-bottom: 24px;
        }
        
        label {
            display: block;
            color: #2d3748;
            font-weight: 500;
            margin-bottom: 8px;
            font-size: 14px;
        }
        
        input[type="password"] {
            width: 100%;
            padding: 12px 16px;
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            font-size: 15px;
            transition: all 0.3s ease;
            background: #f7fafc;
        }
        
        input:focus {
            outline: none;
            border-color: #667eea;
            background: #ffffff;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.15);
        }
        
        .error-message {
            background: #fed7d7;
            color: #c53030;
            padding: 12px 16px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 14px;
            border-left: 4px solid #c53030;
        }
        
        .success-message {
            background: #c6f6d5;
            color: #22543d;
            padding: 16px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 14px;
            border-left: 4px solid #38a169;
        }
        
        .btn {
            width: 100%;
            padding: 14px;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(102, 126, 234, 0.4);
        }
        
        .password-strength {
            height: 4px;
            background: #e2e8f0;
            border-radius: 2px;
            margin-top: 8px;
            overflow: hidden;
        }
        
        .password-strength-bar {
            height: 100%;
            width: 0;
            transition: all 0.3s ease;
        }
        
        .password-strength-bar.weak {
            width: 33%;
            background: #e53e3e;
        }
        
        .password-strength-bar.medium {
            width: 66%;
            background: #ed8936;
        }
        
        .password-strength-bar.strong {
            width: 100%;
            background: #48bb78;
        }
        
        small {
            color: #718096;
            font-size: 12px;
            display: block;
            margin-top: 4px;
        }
        
        .footer {
            text-align: center;
            margin-top: 24px;
            color: #718096;
            font-size: 14px;
        }
        
        .footer a {
            color: #667eea;
            text-decoration: none;
            font-weight: 500;
        }
        
        .footer a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="logo">
            <h1><?php echo APP_NAME; ?></h1>
            <p>Create new password</p>
        </div>
        
        <?php if ($error): ?>
            <div class="error-message"><?php echo $error; ?></div>
            <a href="forgot_password.php" class="btn btn-primary" style="text-decoration: none; display: block; text-align: center;">
                Request New Reset Link
            </a>
        <?php elseif ($success): ?>
            <div class="success-message">
                <?php echo $message; ?><br>
                <small style="color: #22543d;">Redirecting to login page...</small>
            </div>
        <?php elseif ($valid_token): ?>
            <div class="user-info">
                <strong><?php echo htmlspecialchars($user_data['full_name']); ?></strong><br>
                <small>@<?php echo htmlspecialchars($user_data['username']); ?></small>
            </div>
            
            <form method="POST" action="">
                <div class="form-group">
                    <label for="new_password">New Password</label>
                    <input type="password" id="new_password" name="new_password" required 
                           minlength="6" placeholder="Enter new password" onkeyup="checkPasswordStrength()">
                    <div class="password-strength">
                        <div class="password-strength-bar" id="strengthBar"></div>
                    </div>
                    <small>Minimum 6 characters</small>
                </div>
                
                <div class="form-group">
                    <label for="confirm_password">Confirm New Password</label>
                    <input type="password" id="confirm_password" name="confirm_password" required 
                           minlength="6" placeholder="Re-enter new password" onkeyup="checkPasswordMatch()">
                    <small id="matchMessage"></small>
                </div>
                
                <button type="submit" class="btn btn-primary">Reset Password</button>
            </form>
        <?php endif; ?>
        
        <div class="footer">
            <p><a href="login.php">Back to Login</a></p>
        </div>
    </div>
    
    <script>
        function checkPasswordStrength() {
            const password = document.getElementById('new_password').value;
            const strengthBar = document.getElementById('strengthBar');
            
            let strength = 0;
            if (password.length >= 6) strength++;
            if (password.length >= 8) strength++;
            if (/[A-Z]/.test(password)) strength++;
            if (/[0-9]/.test(password)) strength++;
            if (/[^A-Za-z0-9]/.test(password)) strength++;
            
            strengthBar.className = 'password-strength-bar';
            
            if (strength <= 2) {
                strengthBar.classList.add('weak');
            } else if (strength <= 4) {
                strengthBar.classList.add('medium');
            } else {
                strengthBar.classList.add('strong');
            }
        }
        
        function checkPasswordMatch() {
            const password = document.getElementById('new_password').value;
            const confirmPassword = document.getElementById('confirm_password').value;
            const matchMessage = document.getElementById('matchMessage');
            
            if (confirmPassword.length > 0) {
                if (password === confirmPassword) {
                    matchMessage.textContent = '✓ Passwords match';
                    matchMessage.style.color = '#38a169';
                } else {
                    matchMessage.textContent = '✗ Passwords do not match';
                    matchMessage.style.color = '#e53e3e';
                }
            } else {
                matchMessage.textContent = '';
            }
        }
    </script>
</body>
</html>