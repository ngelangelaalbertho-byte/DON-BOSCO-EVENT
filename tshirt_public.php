<?php
require_once 'config.php';
// No authentication required for this module

$db = Database::getInstance()->getConnection();
$message = '';
$error = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'submit_order') {
    $event_id = intval($_POST['event_id']);
    $participant_name = sanitize($_POST['participant_name']);
    $category = $_POST['category'];
    $size = sanitize($_POST['size']);
    $color = sanitize($_POST['color']);
    $quantity = intval($_POST['quantity']);
    
    // Validate participant name exists in registrations
    $stmt = $db->prepare("SELECT COUNT(*) as count FROM registrations WHERE event_id = ? AND brothers_name = ?");
    $stmt->execute([$event_id, $participant_name]);
    $exists = $stmt->fetch()['count'] > 0;
    
    if (!$exists) {
        $error = 'Participant name not found in registrations for this event. Please check the name and try again.';
    } else {
        try {
            $stmt = $db->prepare("INSERT INTO tshirt_orders (event_id, participant_name, category, size, color, quantity) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$event_id, $participant_name, $category, $size, $color, $quantity]);
            
            $message = 'T-shirt order submitted successfully! Your order will be processed for distribution.';
        } catch(PDOException $e) {
            $error = 'Failed to submit order: ' . $e->getMessage();
        }
    }
}

// Get active events
$stmt = $db->query("SELECT event_id, event_name FROM events WHERE is_active = 1 ORDER BY event_date DESC");
$events = $stmt->fetchAll();

// T-shirt sizes and colors by category
$tshirt_options = [
    'youth' => [
        'sizes' => ['XS', 'S', 'M', 'L', 'XL', 'XXL'],
        'colors' => ['White', 'Black', 'Navy Blue', 'Red', 'Green', 'Gray']
    ],
    'children' => [
        'sizes' => ['2-4 Years', '4-6 Years', '6-8 Years', '8-10 Years', '10-12 Years'],
        'colors' => ['White', 'Pink', 'Light Blue', 'Yellow', 'Orange', 'Purple']
    ]
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>T-Shirt Order Form - <?php echo APP_NAME; ?></title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }
        
        .container {
            max-width: 700px;
            margin: 40px auto;
            background: white;
            border-radius: 16px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            overflow: hidden;
            animation: fadeIn 0.5s ease;
        }
        
        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .header {
            background: linear-gradient(135deg, #2d3748 0%, #1a202c 100%);
            color: white;
            padding: 32px;
            text-align: center;
        }
        
        .header h1 {
            font-size: 28px;
            margin-bottom: 8px;
        }
        
        .header p {
            color: #cbd5e0;
            font-size: 14px;
        }
        
        .content {
            padding: 32px;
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
        
        .form-group {
            margin-bottom: 24px;
        }
        
        label {
            display: block;
            font-weight: 600;
            margin-bottom: 8px;
            color: #2d3748;
            font-size: 14px;
        }
        
        input[type="text"],
        input[type="number"],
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
        
        .category-selector {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
            margin-top: 8px;
        }
        
        .category-option {
            padding: 20px;
            border: 2px solid #e2e8f0;
            border-radius: 12px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .category-option:hover {
            border-color: #667eea;
            background: #f7fafc;
        }
        
        .category-option.selected {
            border-color: #667eea;
            background: linear-gradient(135deg, rgba(102, 126, 234, 0.1) 0%, rgba(118, 75, 162, 0.1) 100%);
        }
        
        .category-option input[type="radio"] {
            display: none;
        }
        
        .category-icon {
            font-size: 48px;
            margin-bottom: 8px;
        }
        
        .category-label {
            font-weight: 600;
            color: #2d3748;
        }
        
        .btn {
            width: 100%;
            padding: 14px;
            border: none;
            border-radius: 8px;
            font-size: 16px;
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
            box-shadow: 0 8px 20px rgba(102, 126, 234, 0.4);
        }
        
        .btn-primary:disabled {
            background: #cbd5e0;
            cursor: not-allowed;
            transform: none;
        }
        
        .info-box {
            background: #ebf8ff;
            border-left: 4px solid #4299e1;
            padding: 16px;
            border-radius: 8px;
            margin-bottom: 24px;
            font-size: 14px;
            color: #2c5282;
        }
        
        .footer {
            text-align: center;
            padding: 20px;
            border-top: 1px solid #e2e8f0;
            margin-top: 20px;
        }
        
        .footer a {
            color: #667eea;
            text-decoration: none;
            font-weight: 500;
        }
        
        .footer a:hover {
            text-decoration: underline;
        }
        
        #sizeOptions, #colorOptions {
            display: none;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>T-Shirt Order Form</h1>
            <p>Submit your T-shirt preferences</p>
        </div>
        
        <div class="content">
            <?php if ($message): ?>
                <div class="alert alert-success"><?php echo $message; ?></div>
            <?php endif; ?>
            
            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <div class="info-box">
                <strong>Important:</strong> Your name must match the registration records. Please enter your name exactly as it was registered.
            </div>
            
            <form method="POST" action="" id="orderForm">
                <input type="hidden" name="action" value="submit_order">
                
                <div class="form-group">
                    <label for="event_id">Select Event *</label>
                    <select id="event_id" name="event_id" required>
                        <option value="">-- Choose Event --</option>
                        <?php foreach ($events as $event): ?>
                            <option value="<?php echo $event['event_id']; ?>">
                                <?php echo htmlspecialchars($event['event_name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="participant_name">Your Name (As Registered) *</label>
                    <input type="text" id="participant_name" name="participant_name" required placeholder="Enter your full name">
                </div>
                
                <div class="form-group">
                    <label>Select Category *</label>
                    <div class="category-selector">
                        <div class="category-option" onclick="selectCategory('youth')">
                            <div class="category-icon">👔</div>
                            <div class="category-label">Youth</div>
                            <input type="radio" name="category" value="youth" id="cat_youth">
                        </div>
                        <div class="category-option" onclick="selectCategory('children')">
                            <div class="category-icon">👶</div>
                            <div class="category-label">Children</div>
                            <input type="radio" name="category" value="children" id="cat_children">
                        </div>
                    </div>
                </div>
                
                <div class="form-group" id="sizeOptions">
                    <label for="size">Select Size *</label>
                    <select id="size" name="size">
                        <option value="">-- Select Size --</option>
                    </select>
                </div>
                
                <div class="form-group" id="colorOptions">
                    <label for="color">Select Color *</label>
                    <select id="color" name="color">
                        <option value="">-- Select Color --</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="quantity">Quantity *</label>
                    <input type="number" id="quantity" name="quantity" min="1" value="1" required>
                </div>
                
                <button type="submit" class="btn btn-primary" id="submitBtn" disabled>Submit Order</button>
            </form>
            
            <div class="footer">
                <p>Already have an account? <a href="login.php">Login here</a></p>
            </div>
        </div>
    </div>
    
    <script>
        const tshirtOptions = <?php echo json_encode($tshirt_options); ?>;
        let selectedCategory = '';
        
        function selectCategory(category) {
            // Remove previous selection
            document.querySelectorAll('.category-option').forEach(opt => {
                opt.classList.remove('selected');
            });
            
            // Mark new selection
            event.target.closest('.category-option').classList.add('selected');
            document.getElementById('cat_' + category).checked = true;
            selectedCategory = category;
            
            // Update size and color options
            updateOptions(category);
            
            // Show size and color fields
            document.getElementById('sizeOptions').style.display = 'block';
            document.getElementById('colorOptions').style.display = 'block';
            
            validateForm();
        }
        
        function updateOptions(category) {
            const sizeSelect = document.getElementById('size');
            const colorSelect = document.getElementById('color');
            
            // Clear existing options
            sizeSelect.innerHTML = '<option value="">-- Select Size --</option>';
            colorSelect.innerHTML = '<option value="">-- Select Color --</option>';
            
            // Add sizes
            tshirtOptions[category].sizes.forEach(size => {
                const option = document.createElement('option');
                option.value = size;
                option.textContent = size;
                sizeSelect.appendChild(option);
            });
            
            // Add colors
            tshirtOptions[category].colors.forEach(color => {
                const option = document.createElement('option');
                option.value = color;
                option.textContent = color;
                colorSelect.appendChild(option);
            });
        }
        
        function validateForm() {
            const eventId = document.getElementById('event_id').value;
            const participantName = document.getElementById('participant_name').value;
            const size = document.getElementById('size').value;
            const color = document.getElementById('color').value;
            const submitBtn = document.getElementById('submitBtn');
            
            const isValid = eventId && participantName && selectedCategory && size && color;
            submitBtn.disabled = !isValid;
        }
        
        // Add event listeners
        document.getElementById('event_id').addEventListener('change', validateForm);
        document.getElementById('participant_name').addEventListener('input', validateForm);
        document.getElementById('size').addEventListener('change', validateForm);
        document.getElementById('color').addEventListener('change', validateForm);
    </script>
</body>
</html>