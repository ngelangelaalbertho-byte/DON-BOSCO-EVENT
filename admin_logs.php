<?php
require_once 'config.php';
requireRole(['admin']);

$db = Database::getInstance()->getConnection();

// Pagination
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$per_page = 50;
$offset = ($page - 1) * $per_page;

// Filters
$filter_module = isset($_GET['module']) ? sanitize($_GET['module']) : '';
$filter_user = isset($_GET['user_id']) ? intval($_GET['user_id']) : 0;
$filter_date = isset($_GET['date']) ? $_GET['date'] : '';

// Build query
$where_clauses = [];
$params = [];

if ($filter_module) {
    $where_clauses[] = "l.module = ?";
    $params[] = $filter_module;
}

if ($filter_user > 0) {
    $where_clauses[] = "l.user_id = ?";
    $params[] = $filter_user;
}

if ($filter_date) {
    $where_clauses[] = "DATE(l.created_at) = ?";
    $params[] = $filter_date;
}

$where_sql = !empty($where_clauses) ? 'WHERE ' . implode(' AND ', $where_clauses) : '';

// Get total count
$count_sql = "SELECT COUNT(*) as total FROM activity_logs l $where_sql";
$stmt = $db->prepare($count_sql);
$stmt->execute($params);
$total_logs = $stmt->fetch()['total'];
$total_pages = ceil($total_logs / $per_page);

// Get logs
$sql = "
    SELECT 
        l.*,
        u.username,
        u.full_name
    FROM activity_logs l
    LEFT JOIN users u ON l.user_id = u.user_id
    $where_sql
    ORDER BY l.created_at DESC
    LIMIT $per_page OFFSET $offset
";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$logs = $stmt->fetchAll();

// Get unique modules for filter
$stmt = $db->query("SELECT DISTINCT module FROM activity_logs ORDER BY module");
$modules = $stmt->fetchAll(PDO::FETCH_COLUMN);

// Get users for filter
$stmt = $db->query("SELECT user_id, username, full_name FROM users ORDER BY username");
$users = $stmt->fetchAll();

// Statistics
$stmt = $db->query("
    SELECT 
        COUNT(*) as total_actions,
        COUNT(DISTINCT user_id) as unique_users,
        COUNT(DISTINCT DATE(created_at)) as active_days
    FROM activity_logs
    WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
");
$stats = $stmt->fetch();

// Recent activity by module
$stmt = $db->query("
    SELECT 
        module,
        COUNT(*) as count
    FROM activity_logs
    WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
    GROUP BY module
    ORDER BY count DESC
");
$module_stats = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Activity Logs - <?php echo APP_NAME; ?></title>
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
        }
        
        .content {
            max-width: 1600px;
            margin: 32px auto;
            padding: 0 20px;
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
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 24px;
        }
        
        .stat-box {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px;
            border-radius: 12px;
        }
        
        .stat-label {
            font-size: 13px;
            opacity: 0.9;
            margin-bottom: 8px;
        }
        
        .stat-value {
            font-size: 32px;
            font-weight: bold;
        }
        
        .filters {
            display: flex;
            gap: 16px;
            margin-bottom: 24px;
            flex-wrap: wrap;
        }
        
        .filter-group {
            flex: 1;
            min-width: 200px;
        }
        
        label {
            display: block;
            font-size: 13px;
            font-weight: 500;
            margin-bottom: 6px;
            color: #4a5568;
        }
        
        select, input[type="date"] {
            width: 100%;
            padding: 10px 12px;
            border: 2px solid #e2e8f0;
            border-radius: 6px;
            font-size: 14px;
            font-family: inherit;
        }
        
        .btn-filter {
            padding: 10px 24px;
            background: #667eea;
            color: white;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
            align-self: flex-end;
        }
        
        .btn-filter:hover {
            background: #5568d3;
        }
        
        .btn-clear {
            padding: 10px 24px;
            background: #718096;
            color: white;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
            align-self: flex-end;
        }
        
        .btn-clear:hover {
            background: #4a5568;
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
            font-size: 13px;
        }
        
        td {
            padding: 12px;
            border-bottom: 1px solid #e2e8f0;
            font-size: 13px;
        }
        
        tr:hover {
            background: #f7fafc;
        }
        
        .badge {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 500;
        }
        
        .badge.admin {
            background: #d6bcfa;
            color: #553c9a;
        }
        
        .badge.registration {
            background: #bee3f8;
            color: #2c5282;
        }
        
        .badge.payment {
            background: #c6f6d5;
            color: #22543d;
        }
        
        .badge.distribution {
            background: #feebc8;
            color: #7c2d12;
        }
        
        .badge.authentication {
            background: #fed7d7;
            color: #c53030;
        }
        
        .pagination {
            display: flex;
            justify-content: center;
            gap: 8px;
            margin-top: 24px;
        }
        
        .pagination a, .pagination span {
            padding: 8px 12px;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            text-decoration: none;
            color: #2d3748;
            font-size: 14px;
        }
        
        .pagination a:hover {
            background: #f7fafc;
        }
        
        .pagination .active {
            background: #667eea;
            color: white;
            border-color: #667eea;
        }
        
        .log-description {
            color: #718096;
            font-size: 12px;
            max-width: 400px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
        
        .module-chart {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }
        
        .module-item {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        .module-label {
            width: 150px;
            font-size: 13px;
        }
        
        .module-bar {
            flex: 1;
            height: 24px;
            background: #e2e8f0;
            border-radius: 12px;
            overflow: hidden;
        }
        
        .module-fill {
            height: 100%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            padding: 0 12px;
            color: white;
            font-size: 11px;
            font-weight: 600;
        }
    </style>
</head>
<body>
    <div class="topbar">
        <h1>Activity Logs</h1>
        <a href="dashboard.php" class="back-btn">← Back to Dashboard</a>
    </div>
    
    <div class="content">
        <!-- Statistics -->
        <div class="stats-grid">
            <div class="stat-box">
                <div class="stat-label">Total Actions (30 days)</div>
                <div class="stat-value"><?php echo number_format($stats['total_actions']); ?></div>
            </div>
            
            <div class="stat-box">
                <div class="stat-label">Active Users</div>
                <div class="stat-value"><?php echo $stats['unique_users']; ?></div>
            </div>
            
            <div class="stat-box">
                <div class="stat-label">Active Days</div>
                <div class="stat-value"><?php echo $stats['active_days']; ?></div>
            </div>
        </div>
        
        <!-- Module Activity Chart -->
        <?php if (!empty($module_stats)): ?>
        <div class="card">
            <h2>📊 Activity by Module (Last 7 Days)</h2>
            <div class="module-chart">
                <?php 
                $max_count = max(array_column($module_stats, 'count'));
                foreach ($module_stats as $mod): 
                    $percentage = ($mod['count'] / $max_count) * 100;
                ?>
                <div class="module-item">
                    <div class="module-label"><?php echo ucfirst($mod['module']); ?></div>
                    <div class="module-bar">
                        <div class="module-fill" style="width: <?php echo $percentage; ?>%;">
                            <?php echo $mod['count']; ?> actions
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
        
        <!-- Filters -->
        <div class="card">
            <h2>🔍 Filter Logs</h2>
            <form method="GET" action="">
                <div class="filters">
                    <div class="filter-group">
                        <label>Module</label>
                        <select name="module">
                            <option value="">All Modules</option>
                            <?php foreach ($modules as $module): ?>
                                <option value="<?php echo htmlspecialchars($module); ?>" <?php echo $filter_module === $module ? 'selected' : ''; ?>>
                                    <?php echo ucfirst($module); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="filter-group">
                        <label>User</label>
                        <select name="user_id">
                            <option value="0">All Users</option>
                            <?php foreach ($users as $user): ?>
                                <option value="<?php echo $user['user_id']; ?>" <?php echo $filter_user === $user['user_id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($user['username']); ?> - <?php echo htmlspecialchars($user['full_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="filter-group">
                        <label>Date</label>
                        <input type="date" name="date" value="<?php echo htmlspecialchars($filter_date); ?>">
                    </div>
                    
                    <button type="submit" class="btn-filter">Apply Filters</button>
                    <a href="admin_logs.php" class="btn-clear" style="text-decoration: none; display: inline-block;">Clear</a>
                </div>
            </form>
        </div>
        
        <!-- Logs Table -->
        <div class="card">
            <h2>📝 Activity Log Entries (<?php echo number_format($total_logs); ?> total)</h2>
            
            <?php if (empty($logs)): ?>
                <p style="text-align: center; color: #718096; padding: 40px;">No logs found matching your criteria</p>
            <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>Date & Time</th>
                        <th>User</th>
                        <th>Action</th>
                        <th>Module</th>
                        <th>Description</th>
                        <th>IP Address</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($logs as $log): ?>
                    <tr>
                        <td><?php echo date('M d, Y H:i:s', strtotime($log['created_at'])); ?></td>
                        <td>
                            <strong><?php echo htmlspecialchars($log['username'] ?? 'System'); ?></strong>
                            <br>
                            <small style="color: #718096;"><?php echo htmlspecialchars($log['full_name'] ?? 'N/A'); ?></small>
                        </td>
                        <td><?php echo htmlspecialchars($log['action']); ?></td>
                        <td>
                            <span class="badge <?php echo strtolower($log['module']); ?>">
                                <?php echo ucfirst($log['module']); ?>
                            </span>
                        </td>
                        <td>
                            <div class="log-description" title="<?php echo htmlspecialchars($log['description']); ?>">
                                <?php echo htmlspecialchars($log['description']); ?>
                            </div>
                        </td>
                        <td><?php echo htmlspecialchars($log['ip_address']); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            
            <!-- Pagination -->
            <?php if ($total_pages > 1): ?>
            <div class="pagination">
                <?php if ($page > 1): ?>
                    <a href="?page=<?php echo $page - 1; ?>&module=<?php echo urlencode($filter_module); ?>&user_id=<?php echo $filter_user; ?>&date=<?php echo $filter_date; ?>">
                        ← Previous
                    </a>
                <?php endif; ?>
                
                <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
                    <?php if ($i === $page): ?>
                        <span class="active"><?php echo $i; ?></span>
                    <?php else: ?>
                        <a href="?page=<?php echo $i; ?>&module=<?php echo urlencode($filter_module); ?>&user_id=<?php echo $filter_user; ?>&date=<?php echo $filter_date; ?>">
                            <?php echo $i; ?>
                        </a>
                    <?php endif; ?>
                <?php endfor; ?>
                
                <?php if ($page < $total_pages): ?>
                    <a href="?page=<?php echo $page + 1; ?>&module=<?php echo urlencode($filter_module); ?>&user_id=<?php echo $filter_user; ?>&date=<?php echo $filter_date; ?>">
                        Next →
                    </a>
                <?php endif; ?>
            </div>
            <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>