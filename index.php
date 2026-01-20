<?php
/**
 * Conference Management System - Entry Point
 * Redirects to appropriate page based on user status
 */

session_start();

// Check if user is already logged in
if (isset($_SESSION['user_id']) && isset($_SESSION['role'])) {
    // User is logged in, redirect to dashboard
    header('Location: dashboard.php');
    exit();
} else {
    // User is not logged in, redirect to login page
    header('Location: login.php');
    exit();
}
?>