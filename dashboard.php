<?php
require_once 'config.php';
requireLogin();

$db = Database::getInstance()->getConnection();
$user_role = getCurrentUserRole();
$user_name = getCurrentUserName();

// Get statistics based on role
$stats = [];

if ($user_role === 'admin') {
    // Total events
    $stmt = $db->query("SELECT COUNT(*) as count FROM events WHERE is_active = 1");
    $stats['total_events'] = $stmt->fetch()['count'];
    
    // Total registrations
    $stmt = $db->query("SELECT COUNT(*) as count FROM registrations");
    $stats['total_registrations'] = $stmt->fetch()['count'];
    
    // Total payments collected
    $stmt = $db->query("SELECT SUM(amount_paid) as total FROM payments");
    $stats['total_collected'] = $stmt->fetch()['total'] ?? 0;
    
    // Total users
    $stmt = $db->query("SELECT COUNT(*) as count FROM users WHERE is_active = 1");
    $stats['total_users'] = $stmt->fetch()['count'];
}

// Get recent events
$stmt = $db->query("SELECT * FROM events WHERE is_active = 1 ORDER BY created_at DESC LIMIT 5");
$recent_events = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="assets/css/aura.css">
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
        
        .container {
            display: flex;
            min-height: 100vh;
        }
        
        /* Sidebar */
        .sidebar {
            width: 260px;
            background: linear-gradient(180deg, #2d3748 0%, #1a202c 100%);
            color: white;
            padding: 0;
            position: fixed;
            height: 100vh;
            overflow-y: auto;
        }
        
        .sidebar-header {
            padding: 24px 20px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        .sidebar-header h2 {
            font-size: 18px;
            margin-bottom: 4px;
        }
        
        .sidebar-header p {
            font-size: 12px;
            color: #a0aec0;
        }
        
        .nav-menu {
            list-style: none;
            padding: 16px 0;
        }
        
        .nav-item {
            margin-bottom: 4px;
        }
        
        .nav-link {
            display: block;
            padding: 12px 20px;
            color: #e2e8f0;
            text-decoration: none;
            transition: all 0.3s ease;
            border-left: 3px solid transparent;
        }
        
        .nav-link:hover,
        .nav-link.active {
            background: rgba(102, 126, 234, 0.15);
            border-left-color: #667eea;
            color: white;
        }
        
        .nav-link svg {
            width: 18px;
            height: 18px;
            margin-right: 10px;
            vertical-align: middle;
        }
        
        /* Main Content */
        .main-content {
            flex: 1;
            margin-left: 260px;
            padding: 0;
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
            color: #2d3748;
        }
        
        .user-info {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
        }
        
        .logout-btn {
            padding: 8px 16px;
            background: #e53e3e;
            color: white;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            text-decoration: none;
            font-size: 14px;
            transition: all 0.3s ease;
        }
        
        .logout-btn:hover {
            background: #c53030;
            transform: translateY(-2px);
        }
        
        .content-area {
            padding: 32px;
        }
        
        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 24px;
            margin-bottom: 32px;
        }
        
        .stat-card {
            background: white;
            padding: 24px;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
            transition: all 0.3s ease;
        }
        
        .stat-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 8px 16px rgba(0, 0, 0, 0.12);
        }
        
        .stat-card h3 {
            font-size: 14px;
            color: #718096;
            margin-bottom: 8px;
            font-weight: 500;
        }
        
        .stat-card .value {
            font-size: 32px;
            font-weight: bold;
            color: #2d3748;
        }
        
        .stat-card.purple {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        
        .stat-card.purple h3,
        .stat-card.purple .value {
            color: white;
        }
        
        /* Events Table */
        .events-section {
            background: white;
            padding: 24px;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
        }
        
        .events-section h2 {
            font-size: 20px;
            margin-bottom: 20px;
            color: #2d3748;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
        }
        
        th {
            background: #f7fafc;
            padding: 12px;
            text-align: left;
            font-weight: 600;
            color: #4a5568;
            font-size: 14px;
        }
        
        td {
            padding: 12px;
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
    </style>
</head>
    

            
<body>
    <div class="container">
        <!-- Sidebar -->
        <aside class="sidebar">
            <div class="sidebar-header">
                <h2><?php echo APP_NAME; ?></h2>
                <p>Version <?php echo APP_VERSION; ?></p>
            </div>
            
            <ul class="nav-menu">
                <li class="nav-item">
                    <a href="dashboard.php" class="nav-link active">
                        <span>📊</span> Dashboard
                    </a>
                </li>
                
                <?php if ($user_role === 'admin'): ?>
                <li class="nav-item">
                    <a href="admin_events.php" class="nav-link">
                        <span>📅</span> Manage Events
                    </a>
                </li>
                <li class="nav-item">
                    <a href="admin_users.php" class="nav-link">
                        <span>👥</span> Manage Users
                    </a>
                </li>
                <li class="nav-item">
                    <a href="admin_approvals.php" class="nav-link">
                        <span>✓</span> User Approvals
                    </a>
                </li>
                <li class="nav-item">
                    <a href="admin_reports.php" class="nav-link">
                        <span>📄</span> Reports
                    </a>
                </li>
                <li class="nav-item">
                    <a href="admin_logs.php" class="nav-link">
                        <span>📝</span> Activity Logs
                    </a>
                </li>
                <li class="nav-item">
                    <a href="admin_emails.php" class="nav-link">
                        <span>📧</span> Email Notifications
                    </a>
                </li>
                <?php endif; ?>
                
                <?php if ($user_role === 'registrar' || $user_role === 'admin'): ?>
                <li class="nav-item">
                    <a href="registration.php" class="nav-link">
                        <span>✍️</span> Registration
                    </a>
                </li>
                <?php endif; ?>
                
                <?php if ($user_role === 'cashier' || $user_role === 'admin'): ?>
                <li class="nav-item">
                    <a href="payment.php" class="nav-link">
                        <span>💰</span> Payments
                    </a>
                </li>
                <?php endif; ?>
                
                <?php if ($user_role === 'distributor' || $user_role === 'admin'): ?>
                <li class="nav-item">
                    <a href="distribution.php" class="nav-link">
                        <span>📦</span> Distribution
                    </a>
                </li>
                <?php endif; ?>
            </ul>
        </aside>
        
        <!-- Main Content -->
        <main class="main-content">
            <div class="topbar">
                <h1>Dashboard</h1>
                <div class="user-info">
                    <div class="user-avatar"><?php echo strtoupper(substr($user_name, 0, 1)); ?></div>
                    <div>
                        <div style="font-weight: 600;"><?php echo $user_name; ?></div>
                        <div style="font-size: 12px; color: #718096;"><?php echo ucfirst($user_role); ?></div>
                    </div>
                    <a href="logout.php" class="logout-btn">Logout</a>
                </div>
            </div>
            
            <div class="content-area">
                <?php if ($user_role === 'admin'): ?>
                <div class="stats-grid">
                    <div class="stat-card purple">
                        <h3>Total Events</h3>
                        <div class="value"><?php echo $stats['total_events']; ?></div>
                    </div>
                    <div class="stat-card">
                        <h3>Total Registrations</h3>
                        <div class="value"><?php echo $stats['total_registrations']; ?></div>
                    </div>
                    <div class="stat-card">
                        <h3>Total Collected</h3>
                        <div class="value"><?php echo formatMoney($stats['total_collected']); ?></div>
                    </div>
                    <div class="stat-card">
                        <h3>System Users</h3>
                        <div class="value"><?php echo $stats['total_users']; ?></div>
                    </div>
                </div>
                <?php endif; ?>
                
                <div class="events-section">
                    <h2>Recent Events</h2>
                    <?php if (empty($recent_events)): ?>
                        <p style="color: #718096; padding: 20px 0;">No events found. Create your first event to get started.</p>
                    <?php else: ?>
                    <table>
                        <thead>
                            <tr>
                                <th>Event Name</th>
                                <th>Date</th>
                                <th>Location</th>
                                <th>Amount/Member</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recent_events as $event): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($event['event_name']); ?></td>
                                <td><?php echo date('M d, Y', strtotime($event['event_date'])); ?></td>
                                <td><?php echo htmlspecialchars($event['event_location']); ?></td>
                                <td><?php echo formatMoney($event['amount_per_member']); ?></td>
                                <td><span class="badge active">Active</span></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>
</body>
</html>