<?php
/**
 * Fix Admin Password Script
 * Run this once to reset admin password to: admin123
 * Then delete this file for security
 */

// Database connection
$host = 'localhost';
$user = 'root';
$pass = '';
$dbname = 'conference_management';

try {
    $conn = new PDO("mysql:host=$host;dbname=$dbname", $user, $pass);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Generate new password hash for 'admin123'
    $new_password = 'HAIL MARY';
    $password_hash = password_hash($new_password, PASSWORD_DEFAULT);
    
    // Update admin password
    $stmt = $conn->prepare("UPDATE users SET password_hash = ? WHERE username = 'admin'");
    $stmt->execute([$password_hash]);
    
    echo "<h1>✅ Success!</h1>";
    echo "<p>Admin password has been reset to: <strong>HAIL MARY</strong></p>";
    echo "<p>Username: <strong>admin</strong></p>";
    echo "<p>Password: <strong>HAIL MARY</strong></p>";
    echo "<hr>";
    echo "<p><a href='login.php'>Go to Login Page</a></p>";
    echo "<hr>";
    echo "<p style='color: red;'><strong>IMPORTANT:</strong> Delete this file (fix_admin_password.php) after logging in!</p>";
    
} catch(PDOException $e) {
    echo "<h1>❌ Error!</h1>";
    echo "<p style='color: red;'>Error: " . $e->getMessage() . "</p>";
    echo "<hr>";
    echo "<h3>Possible Issues:</h3>";
    echo "<ul>";
    echo "<li>Database 'conference_management' doesn't exist - Import database.sql first</li>";
    echo "<li>Table 'users' doesn't exist - Import database.sql first</li>";
    echo "<li>Database connection credentials are wrong - Check config.php</li>";
    echo "</ul>";
    echo "<hr>";
    echo "<h3>Steps to Fix:</h3>";
    echo "<ol>";
    echo "<li>Open phpMyAdmin</li>";
    echo "<li>Import database.sql file</li>";
    echo "<li>Refresh this page</li>";
    echo "</ol>";
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Fix Admin Password</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 800px;
            margin: 50px auto;
            padding: 20px;
            background: #f0f0f0;
        }
        h1 { color: #333; }
        p { font-size: 16px; line-height: 1.6; }
        a {
            display: inline-block;
            padding: 10px 20px;
            background: #667eea;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            margin-top: 10px;
        }
        a:hover { background: #5568d3; }
    </style>
</head>
<body>
</body>
</html>