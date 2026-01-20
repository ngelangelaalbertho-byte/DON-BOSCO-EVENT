<?php
require_once 'config.php';
requireRole(['admin']);

$db = Database::getInstance()->getConnection();
$message = '';
$error = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'create') {
        $event_name = sanitize($_POST['event_name']);
        $event_description = sanitize($_POST['event_description']);
        $event_date = $_POST['event_date'];
        $event_location = sanitize($_POST['event_location']);
        $amount_per_member = floatval($_POST['amount_per_member']);
        
        try {
            $stmt = $db->prepare("INSERT INTO events (event_name, event_description, event_date, event_location, amount_per_member, created_by) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$event_name, $event_description, $event_date, $event_location, $amount_per_member, getCurrentUserId()]);
            
            logActivity('Create Event', 'Admin', "Created event: $event_name");
            $message = 'Event created successfully!';
        } catch(PDOException $e) {
            $error = 'Failed to create event: ' . $e->getMessage();
        }
    }
    
    if ($action === 'update') {
        $event_id = intval($_POST['event_id']);
        $event_name = sanitize($_POST['event_name']);
        $event_description = sanitize($_POST['event_description']);
        $event_date = $_POST['event_date'];
        $event_location = sanitize($_POST['event_location']);
        $amount_per_member = floatval($_POST['amount_per_member']);
        
        try {
            $stmt = $db->prepare("UPDATE events SET event_name = ?, event_description = ?, event_date = ?, event_location = ?, amount_per_member = ? WHERE event_id = ?");
            $stmt->execute([$event_name, $event_description, $event_date, $event_location, $amount_per_member, $event_id]);
            
            logActivity('Update Event', 'Admin', "Updated event ID: $event_id");
            $message = 'Event updated successfully!';
        } catch(PDOException $e) {
            $error = 'Failed to update event: ' . $e->getMessage();
        }
    }
    
    if ($action === 'delete') {
        $event_id = intval($_POST['event_id']);
        
        try {
            $stmt = $db->prepare("UPDATE events SET is_active = 0 WHERE event_id = ?");
            $stmt->execute([$event_id]);
            
            logActivity('Delete Event', 'Admin', "Deactivated event ID: $event_id");
            $message = 'Event deactivated successfully!';
        } catch(PDOException $e) {
            $error = 'Failed to deactivate event: ' . $e->getMessage();
        }
    }
}

// Get all events
$stmt = $db->query("SELECT * FROM events ORDER BY created_at DESC");
$events = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Events - <?php echo APP_NAME; ?></title>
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
            max-width: 1200px;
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
        
        .form-group.full-width {
            grid-column: 1 / -1;
        }
        
        label {
            display: block;
            font-weight: 500;
            margin-bottom: 8px;
            color: #2d3748;
            font-size: 14px;
        }
        
        input[type="text"],
        input[type="date"],
        input[type="number"],
        textarea {
            width: 100%;
            padding: 12px 16px;
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            font-size: 15px;
            transition: all 0.3s ease;
            font-family: inherit;
        }
        
        input:focus,
        textarea:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }
        
        textarea {
            min-height: 100px;
            resize: vertical;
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
        
        .btn-edit {
            background: #4299e1;
            color: white;
            padding: 8px 16px;
            font-size: 13px;
        }
        
        .btn-edit:hover {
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
        
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            z-index: 1000;
            animation: fadeIn 0.3s ease;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        
        .modal-content {
            background: white;
            max-width: 600px;
            margin: 50px auto;
            padding: 32px;
            border-radius: 12px;
            animation: slideDown 0.3s ease;
        }
        
        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-50px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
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
        <h1>Manage Events</h1>
        <a href="dashboard.php" class="back-btn">← Back to Dashboard</a>
    </div>
    
    <div class="content">
        <?php if ($message): ?>
            <div class="alert alert-success"><?php echo $message; ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <!-- Create Event Form -->
        <div class="card">
            <h2>Create New Event</h2>
            <form method="POST" action="">
                <input type="hidden" name="action" value="create">
                <div class="form-grid">
                    <div class="form-group">
                        <label for="event_name">Event Name *</label>
                        <input type="text" id="event_name" name="event_name" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="event_date">Event Date *</label>
                        <input type="date" id="event_date" name="event_date" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="event_location">Event Location *</label>
                        <input type="text" id="event_location" name="event_location" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="amount_per_member">Amount per Member (TZS) *</label>
                        <input type="number" id="amount_per_member" name="amount_per_member" step="0.01" min="0" required>
                    </div>
                    
                    <div class="form-group full-width">
                        <label for="event_description">Event Description</label>
                        <textarea id="event_description" name="event_description"></textarea>
                    </div>
                </div>
                
                <button type="submit" class="btn btn-primary">Create Event</button>
            </form>
        </div>
        
        <!-- Events List -->
        <div class="card">
            <h2>All Events</h2>
            <?php if (empty($events)): ?>
                <p style="color: #718096; padding: 20px 0;">No events created yet.</p>
            <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>Event Name</th>
                        <th>Date</th>
                        <th>Location</th>
                        <th>Amount/Member</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($events as $event): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($event['event_name']); ?></td>
                        <td><?php echo date('M d, Y', strtotime($event['event_date'])); ?></td>
                        <td><?php echo htmlspecialchars($event['event_location']); ?></td>
                        <td><?php echo formatMoney($event['amount_per_member']); ?></td>
                        <td>
                            <span class="badge <?php echo $event['is_active'] ? 'active' : 'inactive'; ?>">
                                <?php echo $event['is_active'] ? 'Active' : 'Inactive'; ?>
                            </span>
                        </td>
                        <td>
                            <button class="btn btn-edit" onclick="editEvent(<?php echo htmlspecialchars(json_encode($event)); ?>)">Edit</button>
                            <?php if ($event['is_active']): ?>
                            <form method="POST" style="display: inline;" onsubmit="return confirm('Are you sure you want to deactivate this event?');">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="event_id" value="<?php echo $event['event_id']; ?>">
                                <button type="submit" class="btn btn-delete">Deactivate</button>
                            </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Edit Modal -->
    <div id="editModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Edit Event</h3>
                <span class="close-btn" onclick="closeModal()">&times;</span>
            </div>
            <form method="POST" action="">
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="event_id" id="edit_event_id">
                
                <div class="form-group">
                    <label for="edit_event_name">Event Name *</label>
                    <input type="text" id="edit_event_name" name="event_name" required>
                </div>
                
                <div class="form-group">
                    <label for="edit_event_date">Event Date *</label>
                    <input type="date" id="edit_event_date" name="event_date" required>
                </div>
                
                <div class="form-group">
                    <label for="edit_event_location">Event Location *</label>
                    <input type="text" id="edit_event_location" name="event_location" required>
                </div>
                
                <div class="form-group">
                    <label for="edit_amount_per_member">Amount per Member (TZS) *</label>
                    <input type="number" id="edit_amount_per_member" name="amount_per_member" step="0.01" min="0" required>
                </div>
                
                <div class="form-group">
                    <label for="edit_event_description">Event Description</label>
                    <textarea id="edit_event_description" name="event_description"></textarea>
                </div>
                
                <button type="submit" class="btn btn-primary">Update Event</button>
            </form>
        </div>
    </div>
    
    <script>
        function editEvent(event) {
            document.getElementById('edit_event_id').value = event.event_id;
            document.getElementById('edit_event_name').value = event.event_name;
            document.getElementById('edit_event_date').value = event.event_date;
            document.getElementById('edit_event_location').value = event.event_location;
            document.getElementById('edit_amount_per_member').value = event.amount_per_member;
            document.getElementById('edit_event_description').value = event.event_description || '';
            document.getElementById('editModal').style.display = 'block';
        }
        
        function closeModal() {
            document.getElementById('editModal').style.display = 'none';
        }
        
        window.onclick = function(event) {
            const modal = document.getElementById('editModal');
            if (event.target === modal) {
                closeModal();
            }
        }
    </script>
</body>
</html>