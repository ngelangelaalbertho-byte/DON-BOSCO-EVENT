<?php
require_once 'config.php';
requireRole(['admin']);

$db = Database::getInstance()->getConnection();

// Get event for report
$selected_event = isset($_GET['event_id']) ? intval($_GET['event_id']) : 0;

// Get all events
$stmt = $db->query("SELECT event_id, event_name, event_date FROM events ORDER BY event_date DESC");
$events = $stmt->fetchAll();

// Initialize report data
$report_data = [];

if ($selected_event > 0) {
    // Get event details
    $stmt = $db->prepare("SELECT * FROM events WHERE event_id = ?");
    $stmt->execute([$selected_event]);
    $event = $stmt->fetch();
    
    // Registration summary
    $stmt = $db->prepare("
        SELECT 
            COUNT(*) as total_registrations,
            SUM(total_members) as total_members,
            AVG(total_members) as avg_members_per_group
        FROM registrations 
        WHERE event_id = ?
    ");
    $stmt->execute([$selected_event]);
    $registration_summary = $stmt->fetch();
    
    // Payment summary
    $stmt = $db->prepare("
        SELECT 
            SUM(total_amount_payable) as total_expected,
            SUM(amount_paid) as total_collected,
            SUM(CASE WHEN payment_status = 'paid' THEN 1 ELSE 0 END) as fully_paid_count,
            SUM(CASE WHEN payment_status = 'partial' THEN 1 ELSE 0 END) as partial_paid_count,
            SUM(CASE WHEN payment_status = 'unpaid' THEN 1 ELSE 0 END) as unpaid_count
        FROM payments 
        WHERE event_id = ?
    ");
    $stmt->execute([$selected_event]);
    $payment_summary = $stmt->fetch();
    
    // T-shirt summary
    $stmt = $db->prepare("
        SELECT 
            category,
            size,
            color,
            COUNT(*) as order_count,
            SUM(quantity) as total_quantity
        FROM tshirt_orders 
        WHERE event_id = ?
        GROUP BY category, size, color
        ORDER BY category, size, color
    ");
    $stmt->execute([$selected_event]);
    $tshirt_summary = $stmt->fetchAll();
    
    // Distribution summary
    $stmt = $db->prepare("
        SELECT 
            COUNT(*) as total_distributions,
            SUM(distributed_quantity) as total_distributed,
            SUM(CASE WHEN distribution_status = 'complete' THEN 1 ELSE 0 END) as complete_count,
            SUM(CASE WHEN distribution_status = 'invalid' THEN 1 ELSE 0 END) as invalid_count
        FROM distributions 
        WHERE event_id = ?
    ");
    $stmt->execute([$selected_event]);
    $distribution_summary = $stmt->fetch();
    
    // Detailed registrations
    $stmt = $db->prepare("
        SELECT 
            r.*,
            p.total_amount_payable,
            p.amount_paid,
            p.payment_status,
            p.receipt_number
        FROM registrations r
        LEFT JOIN payments p ON r.registration_id = p.registration_id
        WHERE r.event_id = ?
        ORDER BY r.registration_date DESC
    ");
    $stmt->execute([$selected_event]);
    $detailed_registrations = $stmt->fetchAll();
    
    // Top parishes/centers
    $stmt = $db->prepare("
        SELECT 
            place_from,
            COUNT(*) as registration_count,
            SUM(total_members) as total_members
        FROM registrations
        WHERE event_id = ?
        GROUP BY place_from
        ORDER BY total_members DESC
        LIMIT 10
    ");
    $stmt->execute([$selected_event]);
    $top_places = $stmt->fetchAll();
    
    $report_data = [
        'event' => $event,
        'registration_summary' => $registration_summary,
        'payment_summary' => $payment_summary,
        'tshirt_summary' => $tshirt_summary,
        'distribution_summary' => $distribution_summary,
        'detailed_registrations' => $detailed_registrations,
        'top_places' => $top_places
    ];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports - <?php echo APP_NAME; ?></title>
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
        
        .topbar-actions {
            display: flex;
            gap: 12px;
        }
        
        .back-btn, .print-btn {
            padding: 10px 20px;
            background: #4299e1;
            color: white;
            text-decoration: none;
            border: none;
            border-radius: 6px;
            transition: all 0.3s ease;
            cursor: pointer;
            font-size: 14px;
        }
        
        .print-btn {
            background: #48bb78;
        }
        
        .back-btn:hover {
            background: #3182ce;
        }
        
        .print-btn:hover {
            background: #38a169;
        }
        
        .content {
            max-width: 1400px;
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
        
        .filter-section {
            display: flex;
            gap: 16px;
            align-items: center;
            margin-bottom: 24px;
        }
        
        select {
            padding: 12px 16px;
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            font-size: 15px;
            font-family: inherit;
            min-width: 300px;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 32px;
        }
        
        .stat-box {
            background: linear-gradient(135deg, #f7fafc 0%, #e2e8f0 100%);
            padding: 24px;
            border-radius: 12px;
            border-left: 4px solid #667eea;
        }
        
        .stat-box.success {
            border-left-color: #48bb78;
        }
        
        .stat-box.warning {
            border-left-color: #ed8936;
        }
        
        .stat-box.danger {
            border-left-color: #e53e3e;
        }
        
        .stat-label {
            font-size: 13px;
            color: #718096;
            margin-bottom: 8px;
            font-weight: 500;
        }
        
        .stat-value {
            font-size: 32px;
            font-weight: bold;
            color: #2d3748;
        }
        
        .stat-sub {
            font-size: 12px;
            color: #718096;
            margin-top: 8px;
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
            font-size: 14px;
        }
        
        tr:hover {
            background: #f7fafc;
        }
        
        .badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 500;
        }
        
        .badge.paid {
            background: #c6f6d5;
            color: #22543d;
        }
        
        .badge.partial {
            background: #feebc8;
            color: #7c2d12;
        }
        
        .badge.unpaid {
            background: #fed7d7;
            color: #c53030;
        }
        
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #718096;
        }
        
        .empty-state svg {
            width: 80px;
            height: 80px;
            margin-bottom: 20px;
            opacity: 0.4;
        }
        
        .chart-container {
            margin: 24px 0;
            padding: 20px;
            background: #f7fafc;
            border-radius: 8px;
        }
        
        .progress-bar {
            height: 24px;
            background: #e2e8f0;
            border-radius: 12px;
            overflow: hidden;
            margin: 8px 0;
        }
        
        .progress-fill {
            height: 100%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            transition: width 0.3s ease;
            display: flex;
            align-items: center;
            padding: 0 12px;
            color: white;
            font-size: 12px;
            font-weight: 600;
        }
        
        @media print {
            .no-print {
                display: none !important;
            }
            
            body {
                background: white;
            }
            
            .card {
                box-shadow: none;
                border: 1px solid #e2e8f0;
            }
        }
        
        .report-header {
            text-align: center;
            margin-bottom: 32px;
            padding-bottom: 20px;
            border-bottom: 2px solid #e2e8f0;
        }
        
        .report-header h1 {
            font-size: 28px;
            margin-bottom: 8px;
        }
        
        .report-header p {
            color: #718096;
        }
    </style>
</head>
<body>
    <div class="topbar no-print">
        <h1>Event Reports</h1>
        <div class="topbar-actions">
            <?php if ($selected_event > 0): ?>
                <button onclick="window.print()" class="print-btn">🖨️ Print Report</button>
            <?php endif; ?>
            <a href="dashboard.php" class="back-btn">← Back to Dashboard</a>
        </div>
    </div>
    
    <div class="content">
        <div class="card no-print">
            <h2>Select Event</h2>
            <div class="filter-section">
                <select id="eventSelect" onchange="loadReport()">
                    <option value="0">-- Select Event to Generate Report --</option>
                    <?php foreach ($events as $event): ?>
                        <option value="<?php echo $event['event_id']; ?>" <?php echo $selected_event == $event['event_id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($event['event_name']); ?> (<?php echo date('M d, Y', strtotime($event['event_date'])); ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        
        <?php if ($selected_event > 0 && !empty($report_data)): ?>
            <div class="report-header">
                <h1><?php echo htmlspecialchars($report_data['event']['event_name']); ?></h1>
                <p><?php echo date('F d, Y', strtotime($report_data['event']['event_date'])); ?> | <?php echo htmlspecialchars($report_data['event']['event_location']); ?></p>
                <p style="font-size: 12px; margin-top: 8px;">Report Generated: <?php echo date('F d, Y H:i:s'); ?></p>
            </div>
            
            <!-- Summary Statistics -->
            <div class="card">
                <h2>📊 Event Summary</h2>
                <div class="stats-grid">
                    <div class="stat-box">
                        <div class="stat-label">Total Registrations</div>
                        <div class="stat-value"><?php echo $report_data['registration_summary']['total_registrations']; ?></div>
                        <div class="stat-sub">Groups registered</div>
                    </div>
                    
                    <div class="stat-box success">
                        <div class="stat-label">Total Members</div>
                        <div class="stat-value"><?php echo $report_data['registration_summary']['total_members']; ?></div>
                        <div class="stat-sub">Participants attending</div>
                    </div>
                    
                    <div class="stat-box warning">
                        <div class="stat-label">Expected Revenue</div>
                        <div class="stat-value"><?php echo formatMoney($report_data['payment_summary']['total_expected']); ?></div>
                    </div>
                    
                    <div class="stat-box success">
                        <div class="stat-label">Collected Revenue</div>
                        <div class="stat-value"><?php echo formatMoney($report_data['payment_summary']['total_collected']); ?></div>
                        <div class="stat-sub">
                            <?php 
                                $collection_rate = $report_data['payment_summary']['total_expected'] > 0 
                                    ? ($report_data['payment_summary']['total_collected'] / $report_data['payment_summary']['total_expected']) * 100 
                                    : 0;
                                echo number_format($collection_rate, 1);
                            ?>% collection rate
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Payment Status -->
            <div class="card">
                <h2>💰 Payment Status</h2>
                <div class="chart-container">
                    <div style="margin-bottom: 16px;">
                        <strong>Fully Paid:</strong> <?php echo $report_data['payment_summary']['fully_paid_count']; ?> groups
                        <div class="progress-bar">
                            <div class="progress-fill" style="width: <?php echo $report_data['registration_summary']['total_registrations'] > 0 ? ($report_data['payment_summary']['fully_paid_count'] / $report_data['registration_summary']['total_registrations']) * 100 : 0; ?>%; background: #48bb78;">
                                <?php echo number_format(($report_data['payment_summary']['fully_paid_count'] / max($report_data['registration_summary']['total_registrations'], 1)) * 100, 1); ?>%
                            </div>
                        </div>
                    </div>
                    
                    <div style="margin-bottom: 16px;">
                        <strong>Partial Payment:</strong> <?php echo $report_data['payment_summary']['partial_paid_count']; ?> groups
                        <div class="progress-bar">
                            <div class="progress-fill" style="width: <?php echo $report_data['registration_summary']['total_registrations'] > 0 ? ($report_data['payment_summary']['partial_paid_count'] / $report_data['registration_summary']['total_registrations']) * 100 : 0; ?>%; background: #ed8936;">
                                <?php echo number_format(($report_data['payment_summary']['partial_paid_count'] / max($report_data['registration_summary']['total_registrations'], 1)) * 100, 1); ?>%
                            </div>
                        </div>
                    </div>
                    
                    <div>
                        <strong>Unpaid:</strong> <?php echo $report_data['payment_summary']['unpaid_count']; ?> groups
                        <div class="progress-bar">
                            <div class="progress-fill" style="width: <?php echo $report_data['registration_summary']['total_registrations'] > 0 ? ($report_data['payment_summary']['unpaid_count'] / $report_data['registration_summary']['total_registrations']) * 100 : 0; ?>%; background: #e53e3e;">
                                <?php echo number_format(($report_data['payment_summary']['unpaid_count'] / max($report_data['registration_summary']['total_registrations'], 1)) * 100, 1); ?>%
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- T-Shirt Summary -->
            <?php if (!empty($report_data['tshirt_summary'])): ?>
            <div class="card">
                <h2>👕 T-Shirt Orders Summary</h2>
                <table>
                    <thead>
                        <tr>
                            <th>Category</th>
                            <th>Size</th>
                            <th>Color</th>
                            <th>Orders</th>
                            <th>Total Quantity</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($report_data['tshirt_summary'] as $tshirt): ?>
                        <tr>
                            <td><?php echo ucfirst($tshirt['category']); ?></td>
                            <td><?php echo htmlspecialchars($tshirt['size']); ?></td>
                            <td><?php echo htmlspecialchars($tshirt['color']); ?></td>
                            <td><?php echo $tshirt['order_count']; ?></td>
                            <td><strong><?php echo $tshirt['total_quantity']; ?></strong></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
            
            <!-- Top Parishes/Centers -->
            <?php if (!empty($report_data['top_places'])): ?>
            <div class="card">
                <h2>🏆 Top Participating Parishes/Centers</h2>
                <table>
                    <thead>
                        <tr>
                            <th>Rank</th>
                            <th>Parish/Center/School</th>
                            <th>Registrations</th>
                            <th>Total Members</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $rank = 1; foreach ($report_data['top_places'] as $place): ?>
                        <tr>
                            <td><?php echo $rank++; ?></td>
                            <td><?php echo htmlspecialchars($place['place_from']); ?></td>
                            <td><?php echo $place['registration_count']; ?></td>
                            <td><strong><?php echo $place['total_members']; ?></strong></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
            
            <!-- Detailed Registrations -->
            <div class="card">
                <h2>📋 Detailed Registration List</h2>
                <table>
                    <thead>
                        <tr>
                            <th>Brother's Name</th>
                            <th>Members</th>
                            <th>Place From</th>
                            <th>Phone</th>
                            <th>Amount Payable</th>
                            <th>Amount Paid</th>
                            <th>Status</th>
                            <th>Receipt No.</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($report_data['detailed_registrations'] as $reg): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($reg['brothers_name']); ?></td>
                            <td><?php echo $reg['total_members']; ?></td>
                            <td><?php echo htmlspecialchars($reg['place_from']); ?></td>
                            <td><?php echo htmlspecialchars($reg['phone_number']); ?></td>
                            <td><?php echo formatMoney($reg['total_amount_payable']); ?></td>
                            <td><?php echo formatMoney($reg['amount_paid']); ?></td>
                            <td>
                                <span class="badge <?php echo $reg['payment_status']; ?>">
                                    <?php echo ucfirst($reg['payment_status']); ?>
                                </span>
                            </td>
                            <td><?php echo $reg['receipt_number'] ?: '-'; ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
        <?php elseif ($selected_event == 0): ?>
            <div class="card">
                <div class="empty-state">
                    <div style="font-size: 64px; margin-bottom: 16px;">📊</div>
                    <h3>Select an Event</h3>
                    <p>Choose an event from the dropdown above to generate a comprehensive report</p>
                </div>
            </div>
        <?php endif; ?>
    </div>
    
    <script>
        function loadReport() {
            const eventId = document.getElementById('eventSelect').value;
            if (eventId > 0) {
                window.location.href = 'admin_reports.php?event_id=' + eventId;
            }
        }
    </script>
</body>
</html>