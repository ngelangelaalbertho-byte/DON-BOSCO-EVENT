<?php
require_once 'config.php';
requireRole(['admin']);

$db = Database::getInstance()->getConnection();
$message = '';
$error = '';

// Handle user creation
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'create') {
        $username = sanitize($_POST['username']);
        $password = $_POST['password'];
        $full_name = sanitize($_POST['full_name']);
        $role = $_POST['role'];
        
        if (strlen($password) < 6) {
            $error = 'Password must be at least 6 characters long';
        } else {
            try {
                $password_hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $db->prepare("INSERT INTO users (username, password_hash, full_name, role, created_by) VALUES (?, ?, ?, ?, ?)");
                $stmt->execute([$username, $password_hash, $full_name, $role, getCurrentUserId()]);
                
                logActivity('Create User', 'Admin', "Created user: $username ($role)");
                $message = 'User created successfully!';
            } catch(PDOException $e) {
                if ($e->getCode() == 23000) {
                    $error = 'Username already exists';
                } else {
                    $error = 'Failed to create user: ' . $e->getMessage();
                }
            }
        }
    }
    
    if ($action === 'reset_password') {
        $user_id = intval($_POST['user_id']);
        $new_password = $_POST['new_password'];
        
        if (strlen($new_password) < 6) {
            $error = 'Password must be at least 6 characters long';
        } else {
            try {
                $password_hash = password_hash($new_password, PASSWORD_DEFAULT);
                $stmt = $db->prepare("UPDATE users SET password_hash = ? WHERE user_id = ?");
                $stmt->execute([$password_hash, $user_id]);
                
                logActivity('Reset Password', 'Admin', "Reset password for user ID: $user_id");
                $message = 'Password reset successfully!';
            } catch(PDOException $e) {
                $error = 'Failed to reset password: ' . $e->getMessage();
            }
        }
    }
    
    if ($action === 'toggle_status') {
        $user_id = intval($_POST['user_id']);
        $new_status = intval($_POST['new_status']);
        
        try {
            $stmt = $db->prepare("UPDATE users SET is_active = ? WHERE user_id = ? AND user_id != ?");
            $stmt->execute([$new_status, $user_id, getCurrentUserId()]);
            
            $status_text = $new_status ? 'activated' : 'deactivated';
            logActivity('Toggle User Status', 'Admin', "User ID $user_id $status_text");
            $message = "User $status_text successfully!";
        } catch(PDOException $e) {
            $error = 'Failed to update user status: ' . $e->getMessage();
        }
    }
    
    if ($action === 'delete') {
        $user_id = intval($_POST['user_id']);
        
        // Don't allow deleting yourself
        if ($user_id == getCurrentUserId()) {
            $error = 'You cannot delete your own account';
        } else {
            try {
                $stmt = $db->prepare("DELETE FROM users WHERE user_id = ?");
                $stmt->execute([$user_id]);
                
                logActivity('Delete User', 'Admin', "Deleted user ID: $user_id");
                $message = 'User deleted successfully!';
            } catch(PDOException $e) {
                $error = 'Failed to delete user: ' . $e->getMessage();
            }
        }
    }
}

// Get all users
$stmt = $db->query("SELECT * FROM users ORDER BY created_at DESC");
$users = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Management - <?php echo APP_NAME; ?></title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f7fafc;
            color: #2d3748;
        }
        
        .topbar {
            background: white;
            padding: 16px 32px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .topbar h1 {
            font-size: 24px;
        }
        
        .back-btn {
            padding: 10px 20px;
            background: #4299e1;
            color: white;
            text-decoration: none;
            border-radius: 6px;
            transition: all 0.3s ease;
        }
        
        .back-btn:hover {
            background: #3182ce;
            transform: translateY(-2px);
        }
        
        .content {
            max-width: 1400px;
            margin: 32px auto;
            padding: 0 20px;
        }
        
        .alert {
            padding: 16px 20px;
            border-radius: 8px;
            margin-bottom: 24px;
        }
        
        .alert-success {
            background: #c6f6d5;
            color: #22543d;
            border-left: 4px solid #38a169;
        }
        
        .alert-error {
            background: #fed7d7;
            color: #c53030;
            border-left: 4px solid #e53e3e;
        }
        
        .card {
            background: white;
            padding: 28px;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
            margin-bottom: 24px;
        }
        
        .card h2 {
            font-size: 20px;
            margin-bottom: 20px;
            color: #2d3748;
        }
        
        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        label {
            display: block;
            font-weight: 500;
            margin-bottom: 8px;
            color: #2d3748;
            font-size: 14px;
        }
        
        input[type="text"],
        input[type="password"],
        select {
            width: 100%;
            padding: 12px 16px;
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            font-size: 15px;
            transition: all 0.3s ease;
            font-family: inherit;
        }
        
        input:focus,
        select:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }
        
        .btn {
            padding: 12px 24px;
            border: none;
            border-radius: 8px;
            font-size: 15px;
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
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.4);
        }
        
        .btn-reset {
            background: #ed8936;
            color: white;
            padding: 8px 16px;
            font-size: 13px;
        }
        
        .btn-reset:hover {
            background: #dd6b20;
        }
        
        .btn-toggle {
            background: #4299e1;
            color: white;
            padding: 8px 16px;
            font-size: 13px;
        }
        
        .btn-toggle:hover {
            background: #3182ce;
        }
        
        .btn-delete {
            background: #e53e3e;
            color: white;
            padding: 8px 16px;
            font-size: 13px;
        }
        
        .btn-delete:hover {
            background: #c53030;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
        }
        
        th {
            background: #f7fafc;
            padding: 14px;
            text-align: left;
            font-weight: 600;
            color: #4a5568;
            font-size: 14px;
        }
        
        td {
            padding: 14px;
            border-bottom: 1px solid #e2e8f0;
            font-size: 14px;
        }
        
        tr:hover {
            background: #f7fafc;
        }
        
        .badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 500;
        }
        
        .badge.active {
            background: #c6f6d5;
            color: #22543d;
        }
        
        .badge.inactive {
            background: #fed7d7;
            color: #c53030;
        }
        
        .badge.admin {
            background: #d6bcfa;
            color: #553c9a;
        }
        
        .badge.registrar {
            background: #bee3f8;
            color: #2c5282;
        }
        
        .badge.cashier {
            background: #c6f6d5;
            color: #22543d;
        }
        
        .badge.distributor {
            background: #feebc8;
            color: #7c2d12;
        }
        
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            z-index: 1000;
        }
        
        .modal-content {
            background: white;
            max-width: 500px;
            margin: 80px auto;
            padding: 32px;
            border-radius: 12px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
        }
        
        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 24px;
        }
        
        .modal-header h3 {
            font-size: 20px;
        }
        
        .close-btn {
            font-size: 28px;
            cursor: pointer;
            color: #718096;
        }
        
        .close-btn:hover {
            color: #2d3748;
        }
    </style>
</head>
<body>
    <div class="topbar">
        <h1>User Management</h1>
        <a href="dashboard.php" class="back-btn">← Back to Dashboard</a>
    </div>
    
    <div class="content">
        <?php if ($message): ?>
            <div class="alert alert-success"><?php echo $message; ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <!-- Create User Form -->
        <div class="card">
            <h2>Create New User</h2>
            <form method="POST" action="">
                <input type="hidden" name="action" value="create">
                <div class="form-grid">
                    <div class="form-group">
                        <label for="username">Username *</label>
                        <input type="text" id="username" name="username" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="password">Password *</label>
                        <input type="password" id="password" name="password" required minlength="6">
                        <small style="color: #718096; font-size: 12px;">Minimum 6 characters</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="full_name">Full Name *</label>
                        <input type="text" id="full_name" name="full_name" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="role">Role *</label>
                        <select id="role" name="role" required>
                            <option value="">-- Select Role --</option>
                            <option value="admin">Administrator</option>
                            <option value="registrar">Registrar</option>
                            <option value="cashier">Cashier</option>
                            <option value="distributor">Distributor</option>
                        </select>
                    </div>
                </div>
                
                <button type="submit" class="btn btn-primary">Create User</button>
            </form>
        </div>
        
        <!-- Users List -->
        <div class="card">
            <h2>All Users</h2>
            <table>
                <thead>
                    <tr>
                        <th>Username</th>
                        <th>Full Name</th>
                        <th>Role</th>
                        <th>Status</th>
                        <th>Created</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $user): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($user['username']); ?></td>
                        <td><?php echo htmlspecialchars($user['full_name']); ?></td>
                        <td>
                            <span class="badge <?php echo $user['role']; ?>">
                                <?php echo ucfirst($user['role']); ?>
                            </span>
                        </td>
                        <td>
                            <span class="badge <?php echo $user['is_active'] ? 'active' : 'inactive'; ?>">
                                <?php echo $user['is_active'] ? 'Active' : 'Inactive'; ?>
                            </span>
                        </td>
                        <td><?php echo date('M d, Y', strtotime($user['created_at'])); ?></td>
                        <td>
                            <button class="btn btn-reset" onclick="resetPassword(<?php echo $user['user_id']; ?>, '<?php echo htmlspecialchars($user['username']); ?>')">
                                Reset Password
                            </button>
                            
                            <?php if ($user['user_id'] != getCurrentUserId()): ?>
                            <form method="POST" style="display: inline;">
                                <input type="hidden" name="action" value="toggle_status">
                                <input type="hidden" name="user_id" value="<?php echo $user['user_id']; ?>">
                                <input type="hidden" name="new_status" value="<?php echo $user['is_active'] ? 0 : 1; ?>">
                                <button type="submit" class="btn btn-toggle">
                                    <?php echo $user['is_active'] ? 'Deactivate' : 'Activate'; ?>
                                </button>
                            </form>
                            
                            <form method="POST" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete this user? This action cannot be undone.');">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="user_id" value="<?php echo $user['user_id']; ?>">
                                <button type="submit" class="btn btn-delete">Delete</button>
                            </form>
                            <?php else: ?>
                            <span style="color: #718096; font-size: 13px;">(Current User)</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <!-- Reset Password Modal -->
    <div id="resetModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Reset Password</h3>
                <span class="close-btn" onclick="closeModal()">&times;</span>
            </div>
            <form method="POST" action="">
                <input type="hidden" name="action" value="reset_password">
                <input type="hidden" name="user_id" id="reset_user_id">
                
                <div class="form-group">
                    <label>Username</label>
                    <div id="reset_username" style="font-weight: 600; color: #2d3748;"></div>
                </div>
                
                <div class="form-group">
                    <label for="new_password">New Password *</label>
                    <input type="password" id="new_password" name="new_password" required minlength="6">
                    <small style="color: #718096; font-size: 12px;">Minimum 6 characters</small>
                </div>
                
                <button type="submit" class="btn btn-primary">Reset Password</button>
            </form>
        </div>
    </div>
    
    <script>
        function resetPassword(userId, username) {
            document.getElementById('reset_user_id').value = userId;
            document.getElementById('reset_username').textContent = username;
            document.getElementById('resetModal').style.display = 'block';
        }
        
        function closeModal() {
            document.getElementById('resetModal').style.display = 'none';
        }
        
        window.onclick = function(event) {
            const modal = document.getElementById('resetModal');
            if (event.target === modal) {
                closeModal();
            }
        }
    </script>
</body>
</html>