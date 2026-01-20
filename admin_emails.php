<?php
require_once 'config.php';
require_once 'email_helper.php';
requireRole(['admin']);

// Get email logs
$email_logs = getRecentEmailLogs(100);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Email Notifications - <?php echo APP_NAME; ?></title>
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
        
        .info-banner {
            background: linear-gradient(135deg, #ebf8ff 0%, #bee3f8 100%);
            border-left: 4px solid #4299e1;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 24px;
        }
        
        .info-banner h3 {
            color: #2c5282;
            margin-bottom: 8px;
        }
        
        .info-banner p {
            color: #2c5282;
            font-size: 14px;
            line-height: 1.6;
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
        
        .badge.welcome {
            background: #c6f6d5;
            color: #22543d;
        }
        
        .badge.approval {
            background: #bee3f8;
            color: #2c5282;
        }
        
        .badge.password_reset {
            background: #feebc8;
            color: #7c2d12;
        }
        
        .badge.payment_receipt {
            background: #d6bcfa;
            color: #553c9a;
        }
        
        .badge.admin_notification {
            background: #fed7d7;
            color: #c53030;
        }
        
        .btn-view {
            padding: 6px 12px;
            background: #4299e1;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 12px;
        }
        
        .btn-view:hover {
            background: #3182ce;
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
            max-width: 700px;
            margin: 50px auto;
            padding: 32px;
            border-radius: 12px;
            max-height: 80vh;
            overflow-y: auto;
        }
        
        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 16px;
            border-bottom: 2px solid #e2e8f0;
        }
        
        .close-btn {
            font-size: 28px;
            cursor: pointer;
            color: #718096;
        }
        
        .email-preview {
            background: #f7fafc;
            padding: 20px;
            border-radius: 8px;
            border: 1px solid #e2e8f0;
        }
    </style>
</head>
<body>
    <div class="topbar">
        <h1>📧 Email Notifications</h1>
        <a href="dashboard.php" class="back-btn">← Back to Dashboard</a>
    </div>
    
    <div class="content">
        <div class="info-banner">
            <h3>📨 Email Notification </h3>
            
            
        </div>
        
        <div class="card">
            <h2>Recent Email Notifications (Last 100)</h2>
            
            <?php if (empty($email_logs)): ?>
                <p style="text-align: center; color: #718096; padding: 40px;">No email notifications logged yet</p>
            <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>Date & Time</th>
                        <th>Recipient</th>
                        <th>Subject</th>
                        <th>Type</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($email_logs as $log): ?>
                    <tr>
                        <td><?php echo date('M d, Y H:i', strtotime($log['sent_at'])); ?></td>
                        <td><?php echo htmlspecialchars($log['recipient']); ?></td>
                        <td><?php echo htmlspecialchars($log['subject']); ?></td>
                        <td>
                            <span class="badge <?php echo $log['email_type']; ?>">
                                <?php echo ucwords(str_replace('_', ' ', $log['email_type'])); ?>
                            </span>
                        </td>
                        <td><?php echo ucfirst($log['status']); ?></td>
                        <td>
                            <button class="btn-view" onclick='viewEmail(<?php echo json_encode($log); ?>)'>
                                View
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Email Preview Modal -->
    <div id="emailModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Email Preview</h3>
                <span class="close-btn" onclick="closeModal()">&times;</span>
            </div>
            
            <div style="margin-bottom: 20px;">
                <strong>To:</strong> <span id="modal_recipient"></span><br>
                <strong>Subject:</strong> <span id="modal_subject"></span><br>
                <strong>Date:</strong> <span id="modal_date"></span><br>
                <strong>Type:</strong> <span id="modal_type"></span>
            </div>
            
            <div class="email-preview" id="modal_message"></div>
        </div>
    </div>
    
    <script>
        function viewEmail(log) {
            document.getElementById('modal_recipient').textContent = log.recipient;
            document.getElementById('modal_subject').textContent = log.subject;
            document.getElementById('modal_date').textContent = new Date(log.sent_at).toLocaleString();
            document.getElementById('modal_type').textContent = log.email_type.replace(/_/g, ' ').toUpperCase();
            document.getElementById('modal_message').innerHTML = log.message;
            document.getElementById('emailModal').style.display = 'block';
        }
        
        function closeModal() {
            document.getElementById('emailModal').style.display = 'none';
        }
        
        window.onclick = function(event) {
            const modal = document.getElementById('emailModal');
            if (event.target === modal) {
                closeModal();
            }
        }
    </script>
</body>
</html>