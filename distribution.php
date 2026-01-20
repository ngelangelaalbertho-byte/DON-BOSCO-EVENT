<?php
require_once 'config.php';
requireRole(['admin', 'distributor']);

$db = Database::getInstance()->getConnection();
$message = '';
$error = '';

// --- EDIT ORDERED QTY LOGIC ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'edit_quantity') {
    $order_id = intval($_POST['order_id']);
    $new_qty = intval($_POST['quantity']);
    try {
        $stmt = $db->prepare("UPDATE tshirt_orders SET quantity = ? WHERE order_id = ?");
        $stmt->execute([$new_qty, $order_id]);
        $message = "Ordered quantity updated successfully!";
    } catch(PDOException $e) { $error = 'Update failed: ' . $e->getMessage(); }
}

// --- NEW: EDIT DISTRIBUTED QTY LOGIC ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'edit_distributed') {
    $dist_id = intval($_POST['distribution_id']);
    $new_dist_qty = intval($_POST['distributed_quantity']);
    try {
        $stmt = $db->prepare("UPDATE distributions SET distributed_quantity = ? WHERE distribution_id = ?");
        $stmt->execute([$new_dist_qty, $dist_id]);
        $message = "Distributed quantity updated successfully!";
    } catch(PDOException $e) { $error = 'Update failed: ' . $e->getMessage(); }
}

// Handle distribution (Existing Logic)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'distribute') {
    $order_id = intval($_POST['order_id']);
    $distributed_quantity = intval($_POST['distributed_quantity']);
    try {
        $stmt = $db->prepare("
            SELECT t.*, r.registration_id, r.brothers_name, r.total_members, p.payment_status, p.amount_paid, p.total_amount_payable
            FROM tshirt_orders t
            INNER JOIN registrations r ON t.participant_name = r.brothers_name AND t.event_id = r.event_id
            LEFT JOIN payments p ON r.registration_id = p.registration_id
            WHERE t.order_id = ?
        ");
        $stmt->execute([$order_id]);
        $order = $stmt->fetch();
        
        if (!$order) { $error = 'Order not found.'; } else {
            $paid_members = 0;
            if ($order['payment_status'] === 'paid') { $paid_members = $order['total_members']; }
            elseif ($order['payment_status'] === 'partial') {
                $amount_per_member = $order['total_amount_payable'] / $order['total_members'];
                $paid_members = floor($order['amount_paid'] / $amount_per_member);
            }
            
            if ($paid_members < 1) { $error = 'No payment found.'; } else {
                $receipt_number = generateReceiptNumber('DIST');
                $stmt = $db->prepare("INSERT INTO distributions (order_id, registration_id, event_id, participant_name, paid_members, distributed_quantity, distributed_by, receipt_number) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([$order_id, $order['registration_id'], $order['event_id'], $order['participant_name'], $paid_members, $distributed_quantity, getCurrentUserId(), $receipt_number]);
                $message = "Distribution completed!";
            }
        }
    } catch(PDOException $e) { $error = 'Failed: ' . $e->getMessage(); }
}

// Get Data
$stmt = $db->query("
    SELECT t.*, r.registration_id, r.brothers_name, r.total_members, r.place_from, p.payment_status, p.amount_paid, e.event_name, e.amount_per_member,
           d.distribution_id, d.distributed_quantity, d.distribution_status, d.receipt_number as dist_receipt, d.distribution_date
    FROM tshirt_orders t
    INNER JOIN events e ON t.event_id = e.event_id
    LEFT JOIN registrations r ON t.participant_name = r.brothers_name AND t.event_id = r.event_id
    LEFT JOIN payments p ON r.registration_id = p.registration_id
    LEFT JOIN distributions d ON t.order_id = d.order_id
    ORDER BY t.submission_date DESC
");
$orders = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>T-Shirt Distribution</title>
    <style>
        /* ... keeping all your original styles ... */
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', sans-serif; background: #f7fafc; color: #2d3748; }
        .topbar { background: white; padding: 16px 32px; box-shadow: 0 2px 4px rgba(0,0,0,0.05); display: flex; justify-content: space-between; align-items: center; }
        .back-btn { padding: 10px 20px; background: #4299e1; color: white; text-decoration: none; border-radius: 6px; }
        .content { max-width: 1800px; margin: 32px auto; padding: 0 20px; }
        .alert { padding: 16px 20px; border-radius: 8px; margin-bottom: 24px; }
        .alert-success { background: #c6f6d5; color: #22543d; border-left: 4px solid #38a169; }
        .alert-error { background: #fed7d7; color: #c53030; border-left: 4px solid #e53e3e; }
        .card { background: white; padding: 28px; border-radius: 12px; box-shadow: 0 2px 8px rgba(0,0,0,0.08); }
        .search-box input { max-width: 400px; width: 100%; padding: 12px 16px; border: 2px solid #e2e8f0; border-radius: 8px; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th { background: #f7fafc; padding: 14px; text-align: left; font-size: 13px; color: #4a5568; }
        td { padding: 14px; border-bottom: 1px solid #e2e8f0; font-size: 14px; }
        .badge { padding: 4px 12px; border-radius: 12px; font-size: 12px; }
        .badge.paid { background: #c6f6d5; color: #22543d; }
        .btn { padding: 8px 16px; border: none; border-radius: 6px; cursor: pointer; font-weight: 600; }
        .btn-distribute { background: #48bb78; color: white; }
        .modal { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000; }
        .modal-content { background: white; max-width: 500px; margin: 80px auto; padding: 30px; border-radius: 12px; }
        .form-group { margin-bottom: 15px; }
        input[type="number"] { width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 5px; }
        .btn-primary { width: 100%; padding: 12px; background: #667eea; color: white; border-radius: 6px; }
        .info-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; background: #f9f9f9; padding: 15px; border-radius: 8px; margin-bottom: 15px; }
    </style>
</head>
<body>
    <div class="topbar">
        <h1>T-Shirt Distribution</h1>
        <a href="dashboard.php" class="back-btn">← Back</a>
    </div>

    <div class="content">
        <?php if ($message): ?><div class="alert alert-success"><?php echo $message; ?></div><?php endif; ?>
        <?php if ($error): ?><div class="alert alert-error"><?php echo $error; ?></div><?php endif; ?>

        <div class="card">
            <div class="search-box"><input type="text" id="searchInput" placeholder="Search..." onkeyup="searchTable()"></div>
            <table>
                <thead>
                    <tr>
                        <th>Event</th><th>Participant</th><th>Category</th><th>Size</th><th>Color</th>
                        <th>Ordered Qty</th><th>Paid Members</th><th>Distributed</th><th>Status</th><th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($orders as $order): 
                        $paid_members = ($order['payment_status'] === 'paid') ? ($order['total_members'] ?? 0) : 0;
                        if ($order['payment_status'] === 'partial' && $order['amount_per_member'] > 0) {
                            $paid_members = floor($order['amount_paid'] / $order['amount_per_member']);
                        }
                    ?>
                    <tr>
                        <td><?php echo htmlspecialchars($order['event_name']); ?></td>
                        <td><?php echo htmlspecialchars($order['participant_name']); ?></td>
                        <td><?php echo ucfirst($order['category']); ?></td>
                        <td><?php echo $order['size']; ?></td>
                        <td><?php echo $order['color']; ?></td>
                        
                        <td onclick="openEditOrderModal('<?php echo $order['order_id']; ?>', '<?php echo $order['quantity']; ?>')" style="cursor: pointer; color: #4299e1; font-weight: bold;">
                            <?php echo $order['quantity']; ?> ✏️
                        </td>

                        <td><?php echo $paid_members; ?></td>

                        <td <?php if($order['distribution_id']): ?> onclick="openEditDistModal('<?php echo $order['distribution_id']; ?>', '<?php echo $order['distributed_quantity']; ?>')" style="cursor: pointer; color: #48bb78; font-weight: bold;" <?php endif; ?>>
                            <?php echo $order['distributed_quantity'] ?? '-'; ?> <?php echo $order['distribution_id'] ? '✏️' : ''; ?>
                        </td>

                        <td><span class="badge <?php echo $order['distribution_status'] ?? 'pending'; ?>"><?php echo ucfirst($order['distribution_status'] ?? 'pending'); ?></span></td>
                        <td>
                            <?php if (!$order['distribution_id'] && $paid_members > 0): ?>
                                <button class="btn btn-distribute" onclick='openDistributeModal(<?php echo json_encode($order); ?>, <?php echo $paid_members; ?>)'>Distribute</button>
                            <?php elseif ($order['distribution_id']): ?>
                                <button class="btn" style="background:#4299e1; color:white;" onclick='printDistributionReceipt(<?php echo json_encode($order); ?>)'>Print</button>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div id="editOrderModal" class="modal">
        <div class="modal-content">
            <h3>Edit Ordered Quantity</h3>
            <form method="POST">
                <input type="hidden" name="action" value="edit_quantity">
                <input type="hidden" name="order_id" id="eo_id">
                <div class="form-group"><input type="number" name="quantity" id="eo_qty" required min="1"></div>
                <button type="submit" class="btn btn-primary">Save Changes</button>
                <button type="button" onclick="closeModals()" style="background:none; border:none; color:grey; margin-top:10px; cursor:pointer;">Cancel</button>
            </form>
        </div>
    </div>

    <div id="editDistModal" class="modal">
        <div class="modal-content">
            <h3>Edit Distributed Quantity</h3>
            <form method="POST">
                <input type="hidden" name="action" value="edit_distributed">
                <input type="hidden" name="distribution_id" id="ed_id">
                <div class="form-group"><input type="number" name="distributed_quantity" id="ed_qty" required min="0"></div>
                <button type="submit" class="btn btn-primary">Update Distributed Qty</button>
                <button type="button" onclick="closeModals()" style="background:none; border:none; color:grey; margin-top:10px; cursor:pointer;">Cancel</button>
            </form>
        </div>
    </div>

    <div id="distributeModal" class="modal">
        <div class="modal-content">
            <h3>Distribute T-Shirts</h3>
            <div class="info-grid">
                <div><small>Participant</small><div id="dist_participant"></div></div>
                <div><small>Paid</small><div id="dist_paid_members"></div></div>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="distribute">
                <input type="hidden" name="order_id" id="dist_order_id">
                <div class="form-group"><label>Qty to Distribute</label><input type="number" name="distributed_quantity" id="distributed_quantity" required></div>
                <button type="submit" class="btn btn-primary">Confirm</button>
                <button type="button" onclick="closeModals()" style="background:none; border:none; color:grey; margin-top:10px; cursor:pointer;">Cancel</button>
            </form>
        </div>
    </div>

    <script>
        function openEditOrderModal(id, qty) { document.getElementById('eo_id').value = id; document.getElementById('eo_qty').value = qty; document.getElementById('editOrderModal').style.display = 'block'; }
        function openEditDistModal(id, qty) { document.getElementById('ed_id').value = id; document.getElementById('ed_qty').value = qty; document.getElementById('editDistModal').style.display = 'block'; }
        function closeModals() { document.querySelectorAll('.modal').forEach(m => m.style.display = 'none'); }
        
        function openDistributeModal(order, paidMembers) {
            document.getElementById('dist_order_id').value = order.order_id;
            document.getElementById('dist_participant').textContent = order.participant_name;
            document.getElementById('dist_paid_members').textContent = paidMembers;
            document.getElementById('distributed_quantity').value = Math.min(order.quantity, paidMembers);
            document.getElementById('distributeModal').style.display = 'block';
        }

        function searchTable() {
            let filter = document.getElementById('searchInput').value.toUpperCase();
            let trs = document.querySelectorAll('#ordersTable tr:not(:first-child)');
            trs.forEach(tr => {
                tr.style.display = tr.innerText.toUpperCase().includes(filter) ? '' : 'none';
            });
        }

        function printDistributionReceipt(order) {
            const printWindow = window.open('', '', 'height=600,width=800');
            printWindow.document.write('<html><body><h1>Receipt: '+order.dist_receipt+'</h1><p>Participant: '+order.participant_name+'</p><p>Qty: '+order.distributed_quantity+'</p></body></html>');
            printWindow.document.close();
            printWindow.print();
        }

        window.onclick = (e) => { if(e.target.className === 'modal') closeModals(); };
    </script>
</body>
</html>