<?php
require_once 'config.php';
requireRole(['admin']);

$db = Database::getInstance()->getConnection();
$message = '';
$error = '';

// Check if approval_status column exists (for backward compatibility)
try {
    $stmt = $db->query("SHOW COLUMNS FROM users LIKE 'approval_status'");
    $approval_enabled = $stmt->rowCount() > 0;
} catch(PDOException $e) {
    $approval_enabled = false;
}

// Handle approval/rejection
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $approval_enabled) {
    $action = $_POST['action'] ?? '';
    $user_id = intval($_POST['user_id']);
    
    if ($action === 'approve') {
        try {
            $stmt = $db->prepare("UPDATE users SET approval_status = 'approved', is_active = 1, approved_by = ?, approved_at = NOW() WHERE user_id = ?");
            $stmt->execute([getCurrentUserId(), $user_id]);
            
            logActivity('Approve User', 'Admin', "Approved user ID: $user_id");
            $message = 'User approved successfully!';
        } catch(PDOException $e) {
            $error = 'Failed to approve user: ' . $e->getMessage();
        }
    }
    
    if ($action === 'reject') {
        try {
            $stmt = $db->prepare("UPDATE users SET approval_status = 'rejected', is_active = 0 WHERE user_id = ?");
            $stmt->execute([$user_id]);
            
            logActivity('Reject User', 'Admin', "Rejected user ID: $user_id");
            $message = 'User rejected!';
        } catch(PDOException $e) {
            $error = 'Failed to reject user: ' . $e->getMessage();
        }
    }
    
    if ($action === 'delete_rejected') {
        try {
            $stmt = $db->prepare("DELETE FROM users WHERE user_id = ? AND approval_status = 'rejected'");
            $stmt->execute([$user_id]);
            
            logActivity('Delete Rejected User', 'Admin', "Deleted rejected user ID: $user_id");
            $message = 'Rejected user deleted!';
        } catch(PDOException $e) {
            $error = 'Failed to delete user: ' . $e->getMessage();
        }
    }
}

// Get pending users
$pending_users = [];
$approved_users = [];
$rejected_users = [];

if ($approval_enabled) {
    $stmt = $db->query("SELECT * FROM users WHERE approval_status = 'pending' ORDER BY created_at DESC");
    $pending_users = $stmt->fetchAll();
    
    $stmt = $db->query("SELECT u.*, approver.username as approved_by_name FROM users u LEFT JOIN users approver ON u.approved_by = approver.user_id WHERE u.approval_status = 'approved' ORDER BY u.approved_at DESC LIMIT 10");
    $approved_users = $stmt->fetchAll();
    
    $stmt = $db->query("SELECT * FROM users WHERE approval_status = 'rejected' ORDER BY updated_at DESC");
    $rejected_users = $stmt->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Approvals - <?php echo APP_NAME; ?></title>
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
        
        .alert-info {
            background: #bee3f8;
            color: #2c5282;
            border-left: 4px solid #4299e1;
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
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .badge-count {
            background: #e53e3e;
            color: white;
            padding: 4px 12px;
            border-radius: 12px;
            font-size: 14px;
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
        
        .badge.pending {
            background: #feebc8;
            color: #7c2d12;
        }
        
        .badge.approved {
            background: #c6f6d5;
            color: #22543d;
        }
        
        .badge.rejected {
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
        
        .btn {
            padding: 8px 16px;
            border: none;
            border-radius: 6px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-right: 8px;
        }
        
        .btn-approve {
            background: #48bb78;
            color: white;
        }
        
        .btn-approve:hover {
            background: #38a169;
        }
        
        .btn-reject {
            background: #e53e3e;
            color: white;
        }
        
        .btn-reject:hover {
            background: #c53030;
        }
        
        .btn-delete {
            background: #2d3748;
            color: white;
        }
        
        .btn-delete:hover {
            background: #1a202c;
        }
        
        .empty-state {
            text-align: center;
            padding: 40px 20px;
            color: #718096;
        }
        
        .empty-state svg {
            width: 64px;
            height: 64px;
            margin-bottom: 16px;
            opacity: 0.5;
        }
        
        .tabs {
            display: flex;
            gap: 8px;
            margin-bottom: 24px;
            border-bottom: 2px solid #e2e8f0;
        }
        
        .tab {
            padding: 12px 24px;
            background: none;
            border: none;
            border-bottom: 3px solid transparent;
            cursor: pointer;
            font-size: 15px;
            font-weight: 500;
            color: #718096;
            transition: all 0.3s ease;
        }
        
        .tab.active {
            color: #667eea;
            border-bottom-color: #667eea;
        }
        
        .tab:hover {
            color: #2d3748;
        }
        
        .tab-content {
            display: none;
        }
        
        .tab-content.active {
            display: block;
        }
    </style>
</head>
<body>
    <div class="topbar">
        <h1>User Approvals</h1>
        <a href="dashboard.php" class="back-btn">← Back to Dashboard</a>
    </div>
    
    <div class="content">
        <?php if (!$approval_enabled): ?>
            <div class="alert alert-info">
                <strong>Note:</strong> User approval system is not enabled. Run the database_update.sql script to enable this feature.
            </div>
        <?php endif; ?>
        
        <?php if ($message): ?>
            <div class="alert alert-success"><?php echo $message; ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <?php if ($approval_enabled): ?>
        <div class="tabs">
            <button class="tab active" onclick="showTab('pending')">
                Pending <?php if (count($pending_users) > 0): ?><span class="badge-count"><?php echo count($pending_users); ?></span><?php endif; ?>
            </button>
            <button class="tab" onclick="showTab('approved')">Approved</button>
            <button class="tab" onclick="showTab('rejected')">Rejected</button>
        </div>
        
        <!-- Pending Users Tab -->
        <div id="pending" class="tab-content active">
            <div class="card">
                <h2>
                    Pending User Approvals
                    <?php if (count($pending_users) > 0): ?>
                        <span class="badge-count"><?php echo count($pending_users); ?></span>
                    <?php endif; ?>
                </h2>
                
                <?php if (empty($pending_users)): ?>
                    <div class="empty-state">
                        <div style="font-size: 48px; margin-bottom: 16px;">✓</div>
                        <p>No pending approvals</p>
                        <small>All user registrations have been reviewed</small>
                    </div>
                <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>Username</th>
                            <th>Full Name</th>
                            <th>Role</th>
                            <th>Registered</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($pending_users as $user): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($user['username']); ?></td>
                            <td><?php echo htmlspecialchars($user['full_name']); ?></td>
                            <td>
                                <span class="badge <?php echo $user['role']; ?>">
                                    <?php echo ucfirst($user['role']); ?>
                                </span>
                            </td>
                            <td><?php echo date('M d, Y H:i', strtotime($user['created_at'])); ?></td>
                            <td>
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="action" value="approve">
                                    <input type="hidden" name="user_id" value="<?php echo $user['user_id']; ?>">
                                    <button type="submit" class="btn btn-approve" onclick="return confirm('Approve this user?')">
                                        ✓ Approve
                                    </button>
                                </form>
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="action" value="reject">
                                    <input type="hidden" name="user_id" value="<?php echo $user['user_id']; ?>">
                                    <button type="submit" class="btn btn-reject" onclick="return confirm('Reject this user?')">
                                        ✗ Reject
                                    </button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Approved Users Tab -->
        <div id="approved" class="tab-content">
            <div class="card">
                <h2>Recently Approved Users</h2>
                
                <?php if (empty($approved_users)): ?>
                    <div class="empty-state">
                        <p>No approved users yet</p>
                    </div>
                <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>Username</th>
                            <th>Full Name</th>
                            <th>Role</th>
                            <th>Approved By</th>
                            <th>Approved Date</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($approved_users as $user): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($user['username']); ?></td>
                            <td><?php echo htmlspecialchars($user['full_name']); ?></td>
                            <td>
                                <span class="badge <?php echo $user['role']; ?>">
                                    <?php echo ucfirst($user['role']); ?>
                                </span>
                            </td>
                            <td><?php echo htmlspecialchars($user['approved_by_name'] ?? 'Auto'); ?></td>
                            <td><?php echo $user['approved_at'] ? date('M d, Y H:i', strtotime($user['approved_at'])) : '-'; ?></td>
                            <td>
                                <span class="badge approved">Approved</span>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Rejected Users Tab -->
        <div id="rejected" class="tab-content">
            <div class="card">
                <h2>Rejected Users</h2>
                
                <?php if (empty($rejected_users)): ?>
                    <div class="empty-state">
                        <p>No rejected users</p>
                    </div>
                <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>Username</th>
                            <th>Full Name</th>
                            <th>Role</th>
                            <th>Registered</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rejected_users as $user): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($user['username']); ?></td>
                            <td><?php echo htmlspecialchars($user['full_name']); ?></td>
                            <td>
                                <span class="badge <?php echo $user['role']; ?>">
                                    <?php echo ucfirst($user['role']); ?>
                                </span>
                            </td>
                            <td><?php echo date('M d, Y H:i', strtotime($user['created_at'])); ?></td>
                            <td>
                                <span class="badge rejected">Rejected</span>
                            </td>
                            <td>
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="action" value="approve">
                                    <input type="hidden" name="user_id" value="<?php echo $user['user_id']; ?>">
                                    <button type="submit" class="btn btn-approve">Re-approve</button>
                                </form>
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="action" value="delete_rejected">
                                    <input type="hidden" name="user_id" value="<?php echo $user['user_id']; ?>">
                                    <button type="submit" class="btn btn-delete" onclick="return confirm('Permanently delete this user?')">
                                        Delete
                                    </button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
    
    <script>
        function showTab(tabName) {
            // Hide all tabs
            document.querySelectorAll('.tab-content').forEach(content => {
                content.classList.remove('active');
            });
            document.querySelectorAll('.tab').forEach(tab => {
                tab.classList.remove('active');
            });
            
            // Show selected tab
            document.getElementById(tabName).classList.add('active');
            event.target.classList.add('active');
        }
    </script>
</body>
</html>