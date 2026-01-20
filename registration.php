<?php
require_once 'config.php';
requireRole(['admin', 'registrar']);

$db = Database::getInstance()->getConnection();
$message = '';
$error = '';

// --- NEW: Handle Delete Action ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    $reg_id = intval($_POST['registration_id']);
    try {
        $stmt = $db->prepare("DELETE FROM registrations WHERE registration_id = ?");
        $stmt->execute([$reg_id]);
        logActivity('Registration Deleted', 'Registration', "Deleted registration ID: $reg_id");
        $message = 'Registration deleted successfully.';
    } catch(PDOException $e) {
        $error = 'Delete failed: ' . $e->getMessage();
    }
}

// --- NEW: Handle Edit/Update Action ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update') {
    $reg_id = intval($_POST['registration_id']);
    $brothers_name = sanitize($_POST['brothers_name']);
    $total_members = intval($_POST['total_members']);
    $place_from = sanitize($_POST['place_from']);
    $phone_number = sanitize($_POST['phone_number']);

    if ($total_members < 1) {
        $error = 'Total members must be at least 1';
    } else {
        try {
            $stmt = $db->prepare("UPDATE registrations SET brothers_name = ?, total_members = ?, place_from = ?, phone_number = ? WHERE registration_id = ?");
            $stmt->execute([$brothers_name, $total_members, $place_from, $phone_number, $reg_id]);
            logActivity('Registration Updated', 'Registration', "Updated: $brothers_name");
            $message = 'Details updated successfully!';
        } catch(PDOException $e) {
            $error = 'Update failed: ' . $e->getMessage();
        }
    }
}

// Handle registration form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'register') {
    $event_id = intval($_POST['event_id']);
    $brothers_name = sanitize($_POST['brothers_name']);
    $total_members = intval($_POST['total_members']);
    $place_from = sanitize($_POST['place_from']);
    $phone_number = sanitize($_POST['phone_number']);
    
    if ($total_members < 1) {
        $error = 'Total members must be at least 1';
    } else {
        try {
            $db->beginTransaction();
            $stmt = $db->prepare("INSERT INTO registrations (event_id, brothers_name, total_members, place_from, phone_number, registered_by) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$event_id, $brothers_name, $total_members, $place_from, $phone_number, getCurrentUserId()]);
            $db->commit();
            logActivity('New Registration', 'Registration', "Registered: $brothers_name with $total_members members");
            $message = 'Participant registered successfully!';
        } catch(PDOException $e) {
            $db->rollBack();
            $error = 'Registration failed: ' . $e->getMessage();
        }
    }
}

// Get active events for dropdown
$stmt = $db->query("SELECT event_id, event_name FROM events WHERE is_active = 1 ORDER BY event_date DESC");
$events = $stmt->fetchAll();

// Get all registrations
$stmt = $db->query("
    SELECT r.*, e.event_name, e.amount_per_member, p.payment_status, p.amount_paid
    FROM registrations r
    INNER JOIN events e ON r.event_id = e.event_id
    LEFT JOIN payments p ON r.registration_id = p.registration_id
    ORDER BY r.registration_date DESC
");
$registrations = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registration - <?php echo APP_NAME; ?></title>
    <style>
        /* Existing styles... */
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f7fafc; color: #2d3748; }
        .topbar { background: white; padding: 16px 32px; box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05); display: flex; justify-content: space-between; align-items: center; }
        .back-btn { padding: 10px 20px; background: #4299e1; color: white; text-decoration: none; border-radius: 6px; }
        .content { max-width: 1400px; margin: 32px auto; padding: 0 20px; }
        .alert { padding: 16px 20px; border-radius: 8px; margin-bottom: 24px; }
        .alert-success { background: #c6f6d5; color: #22543d; border-left: 4px solid #38a169; }
        .alert-error { background: #fed7d7; color: #c53030; border-left: 4px solid #e53e3e; }
        .card { background: white; padding: 28px; border-radius: 12px; box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08); margin-bottom: 24px; }
        .form-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 20px; }
        .form-group { margin-bottom: 20px; }
        label { display: block; font-weight: 500; margin-bottom: 8px; font-size: 14px; }
        input, select { width: 100%; padding: 12px 16px; border: 2px solid #e2e8f0; border-radius: 8px; }
        .btn { padding: 10px 16px; border: none; border-radius: 6px; font-weight: 600; cursor: pointer; }
        .btn-primary { background: #667eea; color: white; }
        .btn-edit { background: #ed8936; color: white; font-size: 12px; }
        .btn-delete { background: #e53e3e; color: white; font-size: 12px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 14px; border-bottom: 1px solid #e2e8f0; text-align: left; font-size: 13px; }
        .badge { padding: 4px 12px; border-radius: 12px; font-size: 11px; }
        .badge.paid { background: #c6f6d5; color: #22543d; }
        .actions { display: flex; gap: 5px; }
    </style>
</head>
<body>
    <div class="topbar">
        <h1>Participant Registration</h1>
        <a href="dashboard.php" class="back-btn">← Back to Dashboard</a>
    </div>
    
    <div class="content">
        <?php if ($message): ?> <div class="alert alert-success"><?php echo $message; ?></div> <?php endif; ?>
        <?php if ($error): ?> <div class="alert alert-error"><?php echo $error; ?></div> <?php endif; ?>
        
        <div class="card">
            <h2 id="form-title">Register New Participant</h2>
            <form method="POST" action="" id="registrationForm">
                <input type="hidden" name="action" id="formAction" value="register">
                <input type="hidden" name="registration_id" id="reg_id">
                
                <div class="form-grid">
                    <div class="form-group" id="eventSelectGroup">
                        <label>Select Event *</label>
                        <select name="event_id" id="event_id">
                            <?php foreach ($events as $event): ?>
                                <option value="<?php echo $event['event_id']; ?>"><?php echo htmlspecialchars($event['event_name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Brother's Name *</label>
                        <input type="text" name="brothers_name" id="brothers_name" required>
                    </div>
                    <div class="form-group">
                        <label>Total Members *</label>
                        <input type="number" name="total_members" id="total_members" required>
                    </div>
                    <div class="form-group">
                        <label>Place From *</label>
                        <input type="text" name="place_from" id="place_from" required>
                    </div>
                    <div class="form-group">
                        <label>Phone Number *</label>
                        <input type="tel" name="phone_number" id="phone_number" required>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary" id="submitBtn">Register Participant</button>
                <button type="button" class="btn" id="cancelBtn" style="display:none; background:#a0aec0; color:white;" onclick="resetForm()">Cancel</button>
            </form>
        </div>

        <div class="card">
            <h2>All Registrations</h2>
            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>Event</th>
                            <th>Brother's Name</th>
                            <th>Members</th>
                            <th>Place</th>
                            <th>Phone</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($registrations as $reg): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($reg['event_name']); ?></td>
                            <td><?php echo htmlspecialchars($reg['brothers_name']); ?></td>
                            <td><?php echo $reg['total_members']; ?></td>
                            <td><?php echo htmlspecialchars($reg['place_from']); ?></td>
                            <td><?php echo htmlspecialchars($reg['phone_number']); ?></td>
                            <td><span class="badge <?php echo $reg['payment_status'] ?? 'unpaid'; ?>"><?php echo ucfirst($reg['payment_status'] ?? 'unpaid'); ?></span></td>
                            <td class="actions">
                                <button class="btn btn-edit" onclick="editRegistration(<?php echo htmlspecialchars(json_encode($reg)); ?>)">Edit</button>
                                
                                <form method="POST" style="display:inline;" onsubmit="return confirm('Delete this member?')">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="registration_id" value="<?php echo $reg['registration_id']; ?>">
                                    <button type="submit" class="btn btn-delete">Delete</button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script>
        function editRegistration(data) {
            document.getElementById('form-title').innerText = "Edit Participant Details";
            document.getElementById('formAction').value = "update";
            document.getElementById('reg_id').value = data.registration_id;
            
            document.getElementById('brothers_name').value = data.brothers_name;
            document.getElementById('total_members').value = data.total_members;
            document.getElementById('place_from').value = data.place_from;
            document.getElementById('phone_number').value = data.phone_number;
            
            document.getElementById('eventSelectGroup').style.opacity = "0.5";
            document.getElementById('event_id').disabled = true;
            
            document.getElementById('submitBtn').innerText = "Update Details";
            document.getElementById('cancelBtn').style.display = "inline-block";
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }

        function resetForm() {
            document.getElementById('registrationForm').reset();
            document.getElementById('form-title').innerText = "Register New Participant";
            document.getElementById('formAction').value = "register";
            document.getElementById('event_id').disabled = false;
            document.getElementById('eventSelectGroup').style.opacity = "1";
            document.getElementById('submitBtn').innerText = "Register Participant";
            document.getElementById('cancelBtn').style.display = "none";
        }
    </script>
</body>
</html>