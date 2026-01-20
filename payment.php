<?php
require_once 'config.php';
requireRole(['admin', 'cashier']);

$db = Database::getInstance()->getConnection();
$message = '';
$error = '';

// Handle payment update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'update_payment') {
        $payment_id = intval($_POST['payment_id']);
        $amount_paid = floatval($_POST['amount_paid']);
        
        try {
            $stmt = $db->prepare("UPDATE payments SET amount_paid = ?, processed_by = ? WHERE payment_id = ?");
            $stmt->execute([$amount_paid, getCurrentUserId(), $payment_id]);
            
            // Generate receipt number if not exists and payment is complete
            $stmt = $db->prepare("SELECT * FROM payments WHERE payment_id = ?");
            $stmt->execute([$payment_id]);
            $payment = $stmt->fetch();
            
            if ($payment['payment_status'] === 'paid' && empty($payment['receipt_number'])) {
                $receipt_number = generateReceiptNumber('PAY');
                $stmt = $db->prepare("UPDATE payments SET receipt_number = ? WHERE payment_id = ?");
                $stmt->execute([$receipt_number, $payment_id]);
            }
            
            logActivity('Update Payment', 'Payment', "Updated payment ID: $payment_id, Amount: $amount_paid");
            $message = 'Payment updated successfully!';
        } catch(PDOException $e) {
            $error = 'Failed to update payment: ' . $e->getMessage();
        }
    }
}

// Get all payments with registration details
$stmt = $db->query("
    SELECT 
        p.*,
        r.brothers_name,
        r.total_members,
        r.place_from,
        r.phone_number,
        e.event_name,
        e.amount_per_member
    FROM payments p
    INNER JOIN registrations r ON p.registration_id = r.registration_id
    INNER JOIN events e ON p.event_id = e.event_id
    ORDER BY p.payment_date DESC
");
$payments = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Management - <?php echo APP_NAME; ?></title>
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
            max-width: 1600px;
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
        
        .search-box {
            margin-bottom: 20px;
        }
        
        .search-box input {
            max-width: 400px;
            width: 100%;
            padding: 12px 16px;
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            font-size: 15px;
        }
        
        .table-wrapper {
            overflow-x: auto;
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
            font-size: 13px;
            white-space: nowrap;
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
        
        .btn {
            padding: 8px 16px;
            border: none;
            border-radius: 6px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .btn-update {
            background: #4299e1;
            color: white;
        }
        
        .btn-update:hover {
            background: #3182ce;
        }
        
        .btn-print {
            background: #48bb78;
            color: white;
        }
        
        .btn-print:hover {
            background: #38a169;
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
        
        input[type="number"] {
            width: 100%;
            padding: 12px 16px;
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            font-size: 15px;
            font-family: inherit;
        }
        
        input:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }
        
        .btn-primary {
            width: 100%;
            padding: 14px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.4);
        }
        
        @media print {
            .no-print {
                display: none;
            }
        }
    </style>
</head>
<body>
    <div class="topbar no-print">
        <h1>Payment Management</h1>
        <a href="dashboard.php" class="back-btn">← Back to Dashboard</a>
    </div>
    
    <div class="content">
        <?php if ($message): ?>
            <div class="alert alert-success no-print"><?php echo $message; ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-error no-print"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <div class="card">
            <h2>All Payments</h2>
            
            <div class="search-box no-print">
                <input type="text" id="searchInput" placeholder="🔍 Search by name, event, or phone..." onkeyup="searchTable()">
            </div>
            
            <?php if (empty($payments)): ?>
                <p style="color: #718096; padding: 20px 0;">No payment records found.</p>
            <?php else: ?>
            <div class="table-wrapper">
                <table id="paymentsTable">
                    <thead>
                        <tr>
                            <th>Event</th>
                            <th>Brother's Name</th>
                            <th>Members</th>
                            <th>Place</th>
                            <th>Phone</th>
                            <th>Total Payable</th>
                            <th>Amount Paid</th>
                            <th>Balance</th>
                            <th>Status</th>
                            <th>Receipt No.</th>
                            <th class="no-print">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($payments as $payment): ?>
                        <?php 
                            $balance = $payment['total_amount_payable'] - $payment['amount_paid'];
                        ?>
                        <tr>
                            <td><?php echo htmlspecialchars($payment['event_name']); ?></td>
                            <td><?php echo htmlspecialchars($payment['brothers_name']); ?></td>
                            <td><?php echo $payment['total_members']; ?></td>
                            <td><?php echo htmlspecialchars($payment['place_from']); ?></td>
                            <td><?php echo htmlspecialchars($payment['phone_number']); ?></td>
                            <td><?php echo formatMoney($payment['total_amount_payable']); ?></td>
                            <td><?php echo formatMoney($payment['amount_paid']); ?></td>
                            <td><?php echo formatMoney($balance); ?></td>
                            <td>
                                <span class="badge <?php echo $payment['payment_status']; ?>">
                                    <?php echo ucfirst($payment['payment_status']); ?>
                                </span>
                            </td>
                            <td><?php echo $payment['receipt_number'] ?: '-'; ?></td>
                            <td class="no-print">
                                <button class="btn btn-update" onclick='updatePayment(<?php echo json_encode($payment); ?>)'>
                                    Update
                                </button>
                                <?php if ($payment['receipt_number']): ?>
                                <button class="btn btn-print" onclick='printReceipt(<?php echo json_encode($payment); ?>)'>
                                    Print
                                </button>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Update Payment Modal -->
    <div id="updateModal" class="modal no-print">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Update Payment</h3>
                <span class="close-btn" onclick="closeModal()">&times;</span>
            </div>
            <form method="POST" action="">
                <input type="hidden" name="action" value="update_payment">
                <input type="hidden" name="payment_id" id="update_payment_id">
                
                <div class="form-group">
                    <label>Brother's Name</label>
                    <div id="update_brothers_name" style="font-weight: 600; color: #2d3748;"></div>
                </div>
                
                <div class="form-group">
                    <label>Total Payable</label>
                    <div id="update_total_payable" style="font-weight: 600; color: #2d3748;"></div>
                </div>
                
                <div class="form-group">
                    <label for="update_amount_paid">Amount Paid (TZS) *</label>
                    <input type="number" id="update_amount_paid" name="amount_paid" step="0.01" min="0" required>
                </div>
                
                <button type="submit" class="btn btn-primary">Update Payment</button>
            </form>
        </div>
    </div>
    
    <script>
        function searchTable() {
            const input = document.getElementById('searchInput');
            const filter = input.value.toUpperCase();
            const table = document.getElementById('paymentsTable');
            const tr = table.getElementsByTagName('tr');
            
            for (let i = 1; i < tr.length; i++) {
                let found = false;
                const td = tr[i].getElementsByTagName('td');
                
                for (let j = 0; j < td.length; j++) {
                    if (td[j]) {
                        const txtValue = td[j].textContent || td[j].innerText;
                        if (txtValue.toUpperCase().indexOf(filter) > -1) {
                            found = true;
                            break;
                        }
                    }
                }
                
                tr[i].style.display = found ? '' : 'none';
            }
        }
        
        function updatePayment(payment) {
            document.getElementById('update_payment_id').value = payment.payment_id;
            document.getElementById('update_brothers_name').textContent = payment.brothers_name;
            document.getElementById('update_total_payable').textContent = formatMoney(payment.total_amount_payable);
            document.getElementById('update_amount_paid').value = payment.amount_paid;
            document.getElementById('updateModal').style.display = 'block';
        }
        
        function closeModal() {
            document.getElementById('updateModal').style.display = 'none';
        }
        
        function formatMoney(amount) {
            return parseFloat(amount).toFixed(2) + ' TZS';
        }
        
        function printReceipt(payment) {
            const printWindow = window.open('', '', 'height=600,width=800');
            printWindow.document.write(`
                <html>
                <head>
                    <title>Payment Receipt</title>
                    <style>
                        body { font-family: Arial, sans-serif; padding: 40px; }
                        .receipt { max-width: 600px; margin: 0 auto; border: 2px solid #000; padding: 30px; }
                        h1 { text-align: center; margin-bottom: 10px; }
                        .subtitle { text-align: center; margin-bottom: 30px; color: #666; }
                        .info { margin-bottom: 20px; }
                        .info-row { display: flex; justify-content: space-between; margin-bottom: 10px; }
                        .label { font-weight: bold; }
                        .divider { border-top: 2px dashed #000; margin: 20px 0; }
                        .footer { text-align: center; margin-top: 30px; font-size: 12px; }
                    </style>
                </head>
                <body>
                    <div class="receipt">
                        <h1>PAYMENT RECEIPT</h1>
                        <div class="subtitle">${payment.event_name}</div>
                        <div class="info">
                            <div class="info-row">
                                <span class="label">Receipt No:</span>
                                <span>${payment.receipt_number}</span>
                            </div>
                            <div class="info-row">
                                <span class="label">Date:</span>
                                <span>${new Date(payment.payment_date).toLocaleString()}</span>
                            </div>
                            <div class="info-row">
                                <span class="label">Name:</span>
                                <span>${payment.brothers_name}</span>
                            </div>
                            <div class="info-row">
                                <span class="label">Place:</span>
                                <span>${payment.place_from}</span>
                            </div>
                            <div class="info-row">
                                <span class="label">Phone:</span>
                                <span>${payment.phone_number}</span>
                            </div>
                        </div>
                        <div class="divider"></div>
                        <div class="info">
                            <div class="info-row">
                                <span class="label">Total Members:</span>
                                <span>${payment.total_members}</span>
                            </div>
                            <div class="info-row">
                                <span class="label">Total Payable:</span>
                                <span>${formatMoney(payment.total_amount_payable)}</span>
                            </div>
                            <div class="info-row">
                                <span class="label">Amount Paid:</span>
                                <span style="font-size: 18px; font-weight: bold;">${formatMoney(payment.amount_paid)}</span>
                            </div>
                            <div class="info-row">
                                <span class="label">Status:</span>
                                <span style="font-weight: bold; text-transform: uppercase;">${payment.payment_status}</span>
                            </div>
                        </div>
                        <div class="footer">
                            <p>Thank you for your payment!</p>
                            <p>Generated by Conference Management System</p>
                        </div>
                    </div>
                </body>
                </html>
            `);
            printWindow.document.close();
            printWindow.print();
        }
        
        window.onclick = function(event) {
            const modal = document.getElementById('updateModal');
            if (event.target === modal) {
                closeModal();
            }
        }
    </script>
</body>
</html>