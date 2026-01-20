<?php
require_once 'config.php';

if (isLoggedIn()) {
    logActivity('Logout', 'Authentication', 'User logged out');
    
    // Destroy session
    session_unset();
    session_destroy();
}

redirect('login.php');
?>