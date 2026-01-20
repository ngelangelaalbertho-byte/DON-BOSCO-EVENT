<?php
require_once 'config.php';

// If already logged in, redirect to dashboard
if (isLoggedIn()) {
    redirect('dashboard.php');
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = sanitize($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $full_name = sanitize($_POST['full_name'] ?? '');
    $email = sanitize($_POST['email'] ?? '');
    $phone = sanitize($_POST['phone'] ?? '');
    $role = $_POST['role'] ?? 'registrar'; // Default role for self-registration
    
    // Validation
    if (empty($username) || empty($password) || empty($full_name)) {
        $error = 'Please fill in all required fields';
    } elseif (strlen($username) < 4) {
        $error = 'Username must be at least 4 characters long';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters long';
    } elseif ($password !== $confirm_password) {
        $error = 'Passwords do not match';
    } elseif (!in_array($role, ['registrar', 'cashier', 'distributor'])) {
        $error = 'Invalid role selected';
    } else {
        try {
            $db = Database::getInstance()->getConnection();
            
            // Check if username already exists
            $stmt = $db->prepare("SELECT COUNT(*) as count FROM users WHERE username = ?");
            $stmt->execute([$username]);
            if ($stmt->fetch()['count'] > 0) {
                $error = 'Username already exists. Please choose another username.';
            } else {
                // Create user account
                $password_hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $db->prepare("INSERT INTO users (username, password_hash, full_name, role, is_active) VALUES (?, ?, ?, ?, 1)");
                $stmt->execute([$username, $password_hash, $full_name, $role]);
                
                // Log the registration
                $user_id = $db->lastInsertId();
                $stmt = $db->prepare("INSERT INTO activity_logs (user_id, action, module, description, ip_address) VALUES (?, ?, ?, ?, ?)");
                $stmt->execute([
                    $user_id,
                    'Self Registration',
                    'Authentication',
                    "New user registered: $username as $role",
                    $_SERVER['REMOTE_ADDR']
                ]);
                
                $success = 'Registration successful! You can now login with your credentials.';
                
                // Auto-redirect to login after 2 seconds
                header("refresh:2;url=login.php");
            }
        } catch(PDOException $e) {
            $error = 'Registration failed. Please try again later.';
            error_log("Registration Error: " . $e->getMessage());
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - <?php echo APP_NAME; ?></title>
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
        
        .register-container {
            background: #ffffff;
            border-radius: 16px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            width: 100%;
            max-width: 520px;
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
        
        .form-group {
            margin-bottom: 20px;
        }
        
        label {
            display: block;
            color: #2d3748;
            font-weight: 500;
            margin-bottom: 8px;
            font-size: 14px;
        }
        
        .required {
            color: #e53e3e;
        }
        
        input[type="text"],
        input[type="password"],
        input[type="email"],
        input[type="tel"],
        select {
            width: 100%;
            padding: 12px 16px;
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            font-size: 15px;
            transition: all 0.3s ease;
            background: #f7fafc;
            font-family: inherit;
        }
        
        input:focus,
        select:focus {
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
            animation: shake 0.5s ease;
        }
        
        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            25% { transform: translateX(-10px); }
            75% { transform: translateX(10px); }
        }
        
        .success-message {
            background: #c6f6d5;
            color: #22543d;
            padding: 12px 16px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 14px;
            border-left: 4px solid #38a169;
        }
        
        .btn-register {
            width: 100%;
            padding: 14px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .btn-register:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(102, 126, 234, 0.4);
        }
        
        .btn-register:active {
            transform: translateY(0);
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
            transition: color 0.3s ease;
        }
        
        .footer a:hover {
            color: #764ba2;
            text-decoration: underline;
        }
        
        .role-info {
            background: #ebf8ff;
            border-left: 4px solid #4299e1;
            padding: 12px;
            border-radius: 6px;
            margin-top: 8px;
            font-size: 13px;
            color: #2c5282;
        }
        
        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }
        
        .form-group.full-width {
            grid-column: 1 / -1;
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
    </style>
</head>
<body>
    <div class="register-container">
        <div class="logo">
            <h1><?php echo APP_NAME; ?></h1>
            <p>Create your account</p>
        </div>
        
        <?php if ($error): ?>
            <div class="error-message"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="success-message">
                <?php echo $success; ?>
                <br><small style="color: #22543d;">Redirecting to login page...</small>
            </div>
        <?php else: ?>
        
        <form method="POST" action="" id="registerForm">
            <div class="form-group full-width">
                <label for="username">Username <span class="required">*</span></label>
                <input type="text" id="username" name="username" required minlength="4" 
                       placeholder="Choose a unique username" autocomplete="off">
                <small>Minimum 4 characters, letters and numbers only</small>
            </div>
            
            <div class="form-group full-width">
                <label for="full_name">Full Name <span class="required">*</span></label>
                <input type="text" id="full_name" name="full_name" required 
                       placeholder="Your full name">
            </div>
            
            <div class="form-grid">
                <div class="form-group">
                    <label for="email">Email (Optional)</label>
                    <input type="email" id="email" name="email" 
                           placeholder="your@email.com">
                </div>
                
                <div class="form-group">
                    <label for="phone">Phone (Optional)</label>
                    <input type="tel" id="phone" name="phone" 
                           placeholder="+255712345678">
                </div>
            </div>
            
            <div class="form-group full-width">
                <label for="role">Select Your Role <span class="required">*</span></label>
                <select id="role" name="role" required onchange="showRoleInfo()">
                    <option value="">-- Choose Your Role --</option>
                    <option value="registrar">Registrar</option>
                    <option value="cashier">Cashier</option>
                    <option value="distributor">Distributor</option>
                </select>
                <div id="roleInfo" class="role-info" style="display: none; margin-top: 8px;">
                    <div id="roleDescription"></div>
                </div>
            </div>
            
            <div class="form-group full-width">
                <label for="password">Password <span class="required">*</span></label>
                <input type="password" id="password" name="password" required minlength="6" 
                       placeholder="Create a strong password" onkeyup="checkPasswordStrength()">
                <div class="password-strength">
                    <div class="password-strength-bar" id="strengthBar"></div>
                </div>
                <small>Minimum 6 characters</small>
            </div>
            
            <div class="form-group full-width">
                <label for="confirm_password">Confirm Password <span class="required">*</span></label>
                <input type="password" id="confirm_password" name="confirm_password" required minlength="6" 
                       placeholder="Re-enter your password" onkeyup="checkPasswordMatch()">
                <small id="matchMessage"></small>
            </div>
            
            <button type="submit" class="btn-register">Create Account</button>
        </form>
        
        <div class="footer">
            <p>Already have an account? <a href="login.php">Login here</a></p>
            <p style="margin-top: 8px;">Need to submit T-shirt orders? <a href="tshirt_public.php">Click here</a></p>
        </div>
        
        <?php endif; ?>
    </div>
    
    <script>
        const roleDescriptions = {
            registrar: '👤 <strong>Registrar:</strong> You will be able to register participants for events and view registration records.',
            cashier: '💰 <strong>Cashier:</strong> You will be able to process payments, update payment records, and print receipts.',
            distributor: '📦 <strong>Distributor:</strong> You will be able to distribute T-shirts, verify payments, and print distribution receipts.'
        };
        
        function showRoleInfo() {
            const role = document.getElementById('role').value;
            const roleInfo = document.getElementById('roleInfo');
            const roleDescription = document.getElementById('roleDescription');
            
            if (role && roleDescriptions[role]) {
                roleDescription.innerHTML = roleDescriptions[role];
                roleInfo.style.display = 'block';
            } else {
                roleInfo.style.display = 'none';
            }
        }
        
        function checkPasswordStrength() {
            const password = document.getElementById('password').value;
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
            const password = document.getElementById('password').value;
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
        
        // Username validation
        document.getElementById('username').addEventListener('input', function(e) {
            this.value = this.value.toLowerCase().replace(/[^a-z0-9_]/g, '');
        });
    </script>
</body>
</html>